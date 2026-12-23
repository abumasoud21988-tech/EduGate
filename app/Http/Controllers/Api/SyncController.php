<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Lecture;
use App\Models\LectureFile;
use App\Models\LectureProgress;
use App\Models\OfflineIdempotencyKey;
use App\Models\OfflineUpload;
use App\Models\QuestionOption;
use App\Models\StudentAnswer;
use App\Models\User;
use App\Services\QuestionGrader;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SyncController extends Controller
{
    // POST /api/login — بريد + كلمة مرور، يرجع توكن Sanctum (30 يوماً، لكل جهاز)
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'بيانات الدخول غير صحيحة.'], 401);
        }
        if (! $user->isActive()) {
            return response()->json(['message' => 'هذا الحساب موقوف. تواصل مع إدارة المنصة.'], 403);
        }
        if (\App\Models\Setting::platformSubscriptionExpired() && ! $user->isPlatformOwner()) {
            return response()->json(['message' => 'انتهى اشتراك المنصة، تواصل مع مالك المنصة لتجديده.'], 403);
        }
        if ($user->college && $user->college->isSubscriptionExpired()) {
            return response()->json(['message' => 'انتهى اشتراك الكلية، تواصل مع الإدارة لتجديده.'], 403);
        }
        $token = $user->createToken('edugate-offline')->plainTextToken;
        ActivityLog::record($user, 'login', null, 'تسجيل دخول عبر API (أوفلاين)');
        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('slug')->values(),
            ],
        ]);
    }

    // GET /api/sync/download — بيانات المستخدم للمزامنة الأوفلاين (حسب صلاحياته فقط)
    public function download(Request $request)
    {
        $user = $request->user();
        $isStudent = $user->hasRole('student');
        $with = ['course', 'lectures.files', 'assignments', 'exams.questions.options'];
        if ($isStudent) {
            // تسليم الطالب ومحاولته فقط (للعرض أوفلاين ومنع التكرار)
            $with['assignments.submissions'] = fn ($q) => $q->where('student_id', $user->id);
            $with['exams.attempts'] = fn ($q) => $q->where('student_id', $user->id);
        }
        if ($isStudent) {
            $sections = $user->enrolledSections()->with($with)->get();
            $publishedOnly = true;
        } elseif ($user->hasRole('instructor')) {
            $sections = $user->taughtSections()->with($with)->get();
            $publishedOnly = false;
        } else {
            // مدير ومشرف: كل الشعب
            $sections = CourseSection::with($with)->get();
            $publishedOnly = false;
        }

        $lectureIds = [];
        $data = $sections->map(function (CourseSection $section) use ($publishedOnly, &$lectureIds, $user, $isStudent) {
            $lectures = $section->lectures;
            if ($publishedOnly) {
                $lectures = $lectures->filter(fn (Lecture $l) => $l->isPublished())->values();
            }
            $lectureIds = array_merge($lectureIds, $lectures->pluck('id')->all());
            return [
                'id' => $section->id,
                'name' => $section->displayName(),
                'course' => $section->course?->name,
                'lectures' => $lectures->map(fn (Lecture $l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'description' => $l->description,
                    'status' => $l->status,
                    'published_at' => $l->published_at?->toIso8601String(),
                    'duration_seconds' => $l->duration_seconds,
                    'week_number' => $l->week_number,
                    'video_url' => $l->video_path ? asset('storage/'.$l->video_path) : null,
                    'files' => $l->files->map(fn ($f) => [
                        'id' => $f->id,
                        'file_name' => $f->file_name,
                        'file_size' => $f->file_size,
                        'download_url' => route('instructor.lectures.files.download', [$l, $f]),
                    ])->values(),
                ])->values(),
                'assignments' => $section->assignments->map(function ($a) use ($isStudent) {
                    $my = $isStudent ? $a->submissions->first() : null;
                    return [
                        'id' => $a->id,
                        'title' => $a->title,
                        'description' => $a->description,
                        'start_at' => $a->start_at?->toIso8601String(),
                        'due_at' => $a->due_at?->toIso8601String(),
                        'max_score' => $a->max_score,
                        'status' => $a->status,
                        'week_number' => $a->week_number,
                        'my_submission' => $my ? [
                            'submitted_at' => $my->submitted_at?->toIso8601String(),
                            'score' => $my->score,
                            'status' => $my->status,
                        ] : null,
                    ];
                })->values(),
                'exams' => $section->exams->map(function (Exam $e) use ($isStudent) {
                    $base = [
                        'id' => $e->id,
                        'title' => $e->title,
                        'instructions' => $e->instructions,
                        'start_at' => $e->start_at?->toIso8601String(),
                        'end_at' => $e->end_at?->toIso8601String(),
                        'duration_minutes' => $e->duration_minutes,
                        'total_marks' => $e->total_marks,
                        'status' => $e->status,
                        'week_number' => $e->week_number,
                    ];
                    if ($isStudent) {
                        $attempt = $e->attempts->first();
                        $base['my_attempt'] = $attempt ? [
                            'status' => $attempt->status,
                            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                            'score' => $attempt->score,
                        ] : null;
                        // الأسئلة الآمنة فقط للاختبار المتاح حالياً — دون is_correct إطلاقاً
                        $base['questions'] = $e->isAvailable() ? $e->safeQuestionsForStudent() : [];
                    }
                    return $base;
                })->values(),
            ];
        })->values();

        $progress = LectureProgress::where('student_id', $user->id)
            ->whereIn('lecture_id', array_unique($lectureIds))
            ->get(['lecture_id', 'last_position_seconds', 'progress_percent', 'completed_at']);

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'sections' => $data,
            'progress' => $progress,
        ]);
    }

    // POST /api/sync/progress — استقبال تقدم المشاهدة المحفوظ أوفلاين (upsert + منع تكرار)
    public function progress(Request $request)
    {
        $data = $request->validate([
            'items' => 'required|array|max:200',
            'items.*.lecture_id' => 'required|integer|exists:lectures,id',
            'items.*.last_position_seconds' => 'required|integer|min:0',
            'items.*.progress_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.completed_at' => 'nullable|date',
        ]);
        $user = $request->user();
        $saved = 0;
        $skipped = 0;
        foreach ($data['items'] as $item) {
            $lecture = Lecture::find($item['lecture_id']);
            if (! $lecture || ! $user->can('view', $lecture)) {
                $skipped++;
                continue;
            }
            $percent = isset($item['progress_percent']) ? min(100, max(0, (float) $item['progress_percent'])) : 0;
            LectureProgress::updateOrCreate(
                ['lecture_id' => $lecture->id, 'student_id' => $user->id],
                [
                    'last_position_seconds' => $item['last_position_seconds'],
                    'progress_percent' => $percent,
                    'completed_at' => $percent >= 90 ? ($item['completed_at'] ?? now()) : null,
                ]
            );
            $saved++;
        }
        return response()->json(['ok' => true, 'saved' => $saved, 'skipped' => $skipped]);
    }

    // POST /api/sync/submissions — استقبال تسليم واجب محفوظ أوفلاين (تسليم واحد)
    // نفس قواعد مسار الويب في EduGate: التسجيل في الشعبة، رفض بعد الموعد،
    // ورفض تحديث تسليم مصحّح (status = graded).
    public function submissions(Request $request)
    {
        $user = $request->user();
        if (! $user->hasRole('student')) {
            return response()->json(['message' => 'تسليم الواجبات للطلاب فقط.'], 403);
        }
        $data = $request->validate([
            'assignment_id' => 'required|integer|exists:assignments,id',
            'file' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,zip|max:51200',
            'answer_text' => 'nullable|string',
        ]);
        $assignment = Assignment::find($data['assignment_id']);
        abort_unless($user->isEnrolledIn($assignment->section), 403, 'لست مسجلاً في هذه الشعبة.');
        abort_if($user->isBlockedIn($assignment->section), 403, Enrollment::BLOCKED_MESSAGE);
        if (now()->greaterThan($assignment->due_at)) {
            return response()->json(['message' => 'انتهى موعد تسليم هذا الواجب.'], 422);
        }
        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)->first();
        if ($existing && $existing->status === 'graded') {
            return response()->json(['message' => 'تم تصحيح هذا الواجب ولا يمكن تحديث تسليمه.'], 422);
        }
        if (! $request->hasFile('file') && empty($data['answer_text'])) {
            return response()->json(['message' => 'أرفق ملفاً أو اكتب إجابة نصية.'], 422);
        }
        $submission = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $user->id],
            [
                // نفس سلوك الويب: بلا ملف جديد يُمسح مسار الملف القديم
                'file_path' => $request->hasFile('file') ? $request->file('file')->store('submissions', 'public') : null,
                'answer_text' => $data['answer_text'] ?? null,
                'submitted_at' => now(), 'status' => 'submitted',
            ]
        );
        return response()->json([
            'ok' => true,
            'submission' => [
                'id' => $submission->id,
                'assignment_id' => $submission->assignment_id,
                'submitted_at' => $submission->submitted_at?->toIso8601String(),
                'status' => $submission->status,
            ],
        ]);
    }

    // POST /api/sync/attempts — استقبال محاولة اختبار محلولة أوفلاين
    // السيرفر يتحقق من كل شيء: التسجيل، النشر، نافذة الاختبار، والمدة
    // (من بدء المحاولة حتى وصولها للسيرفر + 5 دقائق سماحية). التصحيح يتم
    // على السيرفر فقط عبر QuestionGrader (كل الأنواع الستة)؛ لا يُقبل أي
    // تصحيح من الجهاز. مفاتيح الإجابات هي نفس مفاتيح
    // Exam::safeQuestionsForStudent (رقم للسؤال المضمّن، bank:ID لسؤال البنك).
    public function attempts(Request $request)
    {
        $user = $request->user();
        if (! $user->hasRole('student')) {
            return response()->json(['message' => 'أداء الاختبارات للطلاب فقط.'], 403);
        }
        $data = $request->validate([
            'exam_id' => 'required|integer|exists:exams,id',
            'started_at' => 'required|date',
            'submitted_at' => 'required|date',
            'answers' => 'required|array',
            'answers.*.option_id' => 'nullable',
            'answers.*.text' => 'nullable|string',
            'answers.*.pairs' => 'nullable|array',
            'answers.*.pairs.*' => 'nullable|string',
        ]);
        $exam = Exam::find($data['exam_id']);
        abort_unless($user->isEnrolledIn($exam->section), 403, 'لست مسجلاً في هذه الشعبة.');
        abort_if($user->isBlockedIn($exam->section), 403, Enrollment::BLOCKED_MESSAGE);
        if ($exam->status !== 'published') {
            return response()->json(['message' => 'هذا الاختبار غير منشور.'], 422);
        }
        $receivedAt = now();
        $deviceStarted = Carbon::parse($data['started_at']);
        $deviceSubmitted = Carbon::parse($data['submitted_at']);

        // إن بدأ الطالب المحاولة من الويب قبل انقطاع النت، وقت البدء المسجل على السيرفر هو المرجع
        $inProgress = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)->where('status', 'in_progress')->first();
        $effectiveStart = $inProgress ? $inProgress->started_at : $deviceStarted;

        if ($effectiveStart->greaterThan($receivedAt)) {
            return response()->json(['message' => 'وقت بدء المحاولة غير صحيح.'], 422);
        }
        if ($effectiveStart->lessThan($exam->start_at)) {
            return response()->json(['message' => 'بدأت المحاولة قبل وقت بداية الاختبار.'], 422);
        }
        if ($receivedAt->greaterThan($exam->end_at)) {
            return response()->json(['message' => 'انتهى وقت الاختبار قبل وصول المحاولة إلى السيرفر.'], 422);
        }
        $usedMinutes = $effectiveStart->diffInMinutes($receivedAt);
        if ($usedMinutes > $exam->duration_minutes + 5) {
            return response()->json(['message' => 'تجاوزت المدة المسموحة للاختبار.'], 422);
        }
        $alreadySubmitted = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)->whereIn('status', ['submitted', 'graded'])->exists();
        if ($alreadySubmitted) {
            return response()->json(['message' => 'لديك محاولة مسلَّمة لهذا الاختبار بالفعل.', 'code' => 'duplicate_attempt'], 422);
        }

        $score = 0;
        $hasEssay = false;
        try {
            $attempt = $inProgress ?? ExamAttempt::create([
                'exam_id' => $exam->id,
                'student_id' => $user->id,
                'started_at' => $effectiveStart,
                'status' => 'in_progress',
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // سباق: محاولة أُنشئت بالتوازي (القيد الفريد exam_id + student_id)
            return response()->json(['message' => 'لديك محاولة لهذا الاختبار بالفعل.', 'code' => 'duplicate_attempt'], 422);
        }
        // بذرة ثابتة لترتيب الأسئلة إن كان الخلط مفعّلاً (نفس سلوك الويب)
        if ($exam->shuffle_questions && ! $attempt->question_order_seed) {
            $attempt->update(['question_order_seed' => random_int(1, 2147483647)]);
        }
        DB::transaction(function () use ($data, $exam, $attempt, &$score, &$hasEssay) {
            foreach ($exam->effectiveQuestions() as $question) {
                $input = $data['answers'][$question['key']] ?? [];
                $awarded = QuestionGrader::grade($question, $input);
                if ($question['question_type'] === 'essay') {
                    $hasEssay = true;
                } elseif ($awarded !== null) {
                    $score += $awarded;
                }
                // نفس منطق حفظ الإجابة في مسار الويب (ExamAttemptController@submit)
                $answerText = $input['text'] ?? null;
                if ($question['source'] === 'bank' && in_array($question['question_type'], ['multiple_choice', 'true_false']) && isset($input['option_id']) && $input['option_id'] !== '') {
                    $opt = collect($question['options'])->firstWhere('id', (int) $input['option_id']);
                    $answerText = $opt['option_text'] ?? null;
                } elseif ($question['question_type'] === 'matching' && ! empty($input['pairs'])) {
                    $answerText = json_encode($input['pairs'], JSON_UNESCAPED_UNICODE);
                }
                $lookup = ['attempt_id' => $attempt->id];
                $values = ['selected_option_id' => null, 'answer_text' => $answerText, 'awarded_marks' => $awarded];
                if ($question['source'] === 'bank') {
                    $lookup['question_bank_item_id'] = $question['source_id'];
                    $values['question_id'] = null;
                } else {
                    $lookup['question_id'] = $question['source_id'];
                    $values['question_bank_item_id'] = null;
                    if (! empty($input['option_id'])) {
                        $values['selected_option_id'] = $input['option_id'];
                    }
                }
                StudentAnswer::updateOrCreate($lookup, $values);
            }
        });
        // وقت التسليم من الجهاز (يُقصى لوقت الاستلام إن كان متقدماً عليه)
        $submittedAt = $deviceSubmitted->greaterThan($receivedAt) ? $receivedAt : $deviceSubmitted;
        $attempt->update([
            'started_at' => $effectiveStart,
            'submitted_at' => $submittedAt,
            'received_at' => $receivedAt,
            'score' => $hasEssay ? null : $score,
            'status' => $hasEssay ? 'submitted' : 'graded',
        ]);

        return response()->json([
            'ok' => true,
            'attempt' => [
                'id' => $attempt->id,
                'exam_id' => $attempt->exam_id,
                'status' => $attempt->status,
                'score' => $attempt->score,
                'received_at' => $attempt->received_at?->toIso8601String(),
            ],
        ]);
    }

    // GET /offline-token (ويب، جلسة مسجلة) — إصدار توكن Sanctum لصفحة الويب حتى تتمكن من تفريغ طابور المزامنة
    // توكن مميز لكل جهاز (?device=...): جهازان يتناوبان على إبطال توكن الآخر إن كان التوكن واحداً.
    // يُنظَّف المنتهي فقط.
    public function offlineToken(Request $request)
    {
        $user = $request->user();
        $device = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->query('device', 'web'));
        $device = substr($device !== '' ? $device : 'web', 0, 40);
        $name = 'edugate-offline-'.$device;
        $user->tokens()->whereNotNull('expires_at')->where('expires_at', '<', now())->delete();
        $user->tokens()->where('name', $name)->delete();
        $token = $user->createToken($name)->plainTextToken;
        return response()->json(['token' => $token, 'user_id' => $user->id]);
    }

    // =====================================================================
    // إنشاءات الدكتور أوفلاين
    // v1 CREATE-ONLY: لا توجد نقاط نهاية للتعديل أو الحذف أوفلاين؛
    // السيرفر يفوز دائماً في التعديلات، فتتم من الويب أونلاين فقط.
    // =====================================================================

    // الامتدادات المسموحة لرفوعات الأوفلاين (نفس قوائم الويب مجتمعة)
    protected const OFFLINE_EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'mp4', 'webm', 'mov'];

    protected function sanitizeFileName(string $name): string
    {
        $name = basename($name);
        $name = preg_replace('/[^A-Za-z0-9._\-]+/', '_', $name) ?? 'file';
        $name = trim($name, '._');
        return $name !== '' ? $name : 'file';
    }

    protected function findDuplicate(User $user, string $key): ?OfflineIdempotencyKey
    {
        return OfflineIdempotencyKey::where('user_id', $user->id)
            ->where('idempotency_key', $key)->first();
    }

    protected function recordIdempotency(User $user, string $key, string $type, int $resourceId): void
    {
        OfflineIdempotencyKey::firstOrCreate(
            ['user_id' => $user->id, 'idempotency_key' => $key],
            ['resource_type' => $type, 'resource_id' => $resourceId]
        );
    }

    protected function duplicateResponse(string $type, int $id): \Illuminate\Http\JsonResponse
    {
        return response()->json(['ok' => true, 'duplicate' => true, 'created' => ['type' => $type, 'id' => $id]]);
    }

    // نقل ملف رفع أوفلاين مكتمل إلى مكانه النهائي في قرص public، وحذف سجله.
    // يرجع ['path' => ..., 'original_name' => ..., 'size' => ...]، أو null إن لم يُعطَ uuid.
    protected function consumeUpload(User $user, ?string $uuid, string $destDir): ?array
    {
        if (! $uuid) {
            return null;
        }
        $upload = OfflineUpload::where('uuid', $uuid)->where('user_id', $user->id)->where('status', 'completed')->first();
        abort_unless($upload, 422, 'ملف الرفع غير موجود أو غير مكتمل.');
        $dest = $destDir.'/'.Str::uuid().'_'.$this->sanitizeFileName($upload->original_name);
        Storage::disk('public')->move($upload->stored_path, $dest);
        $info = ['path' => $dest, 'original_name' => $upload->original_name, 'size' => (int) $upload->size];
        $upload->delete();
        return $info;
    }

    // POST /api/sync/lecturer/lectures
    public function lecturerLecture(Request $request)
    {
        $user = $request->user();
        if (! $user->hasRole('instructor')) {
            return response()->json(['message' => 'إنشاء المحاضرات للدكاترة فقط.'], 403);
        }
        $data = $request->validate([
            'idempotency_key' => 'required|uuid',
            'section_id' => 'required|integer|exists:course_sections,id',
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'order' => 'nullable|integer|min:1',
            'status' => 'required|in:draft,published,hidden',
            'week_number' => 'nullable|integer|min:1|max:16',
            'published_at' => 'nullable|date',
            'video_upload_uuid' => 'nullable|uuid',
            'file_upload_uuids' => 'nullable|array',
            'file_upload_uuids.*' => 'uuid',
        ]);
        if ($dup = $this->findDuplicate($user, $data['idempotency_key'])) {
            return $this->duplicateResponse($dup->resource_type, (int) $dup->resource_id);
        }
        $section = CourseSection::find($data['section_id']);
        abort_unless($user->isInstructorOf($section), 403, 'لست دكتور هذه الشعبة.');
        $video = $this->consumeUpload($user, $data['video_upload_uuid'] ?? null, 'lectures/videos');
        $fileUuids = $data['file_upload_uuids'] ?? [];
        $consumedFiles = [];
        foreach ($fileUuids as $uuid) {
            $consumedFiles[] = $this->consumeUpload($user, $uuid, 'lectures/files');
        }
        $lecture = null;
        DB::transaction(function () use ($data, $section, $video, $consumedFiles, &$lecture) {
            $lecture = $section->lectures()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'order' => $data['order'] ?? 1,
                'published_at' => $data['published_at'] ?? now(),
                'status' => $data['status'],
                'week_number' => $data['week_number'] ?? null,
                'video_path' => $video['path'] ?? null,
            ]);
            foreach ($consumedFiles as $info) {
                if (! $info) {
                    continue;
                }
                LectureFile::create([
                    'lecture_id' => $lecture->id,
                    'file_name' => $info['original_name'],
                    'file_path' => $info['path'],
                    'file_type' => strtolower(pathinfo($info['path'], PATHINFO_EXTENSION)),
                    'file_size' => $info['size'],
                ]);
            }
        });
        $this->recordIdempotency($user, $data['idempotency_key'], 'lecture', $lecture->id);
        ActivityLog::record($user, 'lecture.create', $lecture, 'إنشاء محاضرة أوفلاين: '.$lecture->title);
        return response()->json(['ok' => true, 'duplicate' => false, 'created' => ['type' => 'lecture', 'id' => $lecture->id]]);
    }

    // POST /api/sync/lecturer/assignments
    public function lecturerAssignment(Request $request)
    {
        $user = $request->user();
        if (! $user->hasRole('instructor')) {
            return response()->json(['message' => 'إنشاء الواجبات للدكاترة فقط.'], 403);
        }
        $data = $request->validate([
            'idempotency_key' => 'required|uuid',
            'section_id' => 'required|integer|exists:course_sections,id',
            'title' => 'required|string|max:200',
            'description' => 'required|string',
            'start_at' => 'nullable|date',
            'due_at' => 'required|date|after:start_at',
            'max_score' => 'required|numeric|min:1',
            'week_number' => 'nullable|integer|min:1|max:16',
            'grade_category_id' => ['nullable', Rule::exists('grade_categories', 'id')],
            'attachment_upload_uuid' => 'nullable|uuid',
        ]);
        if ($dup = $this->findDuplicate($user, $data['idempotency_key'])) {
            return $this->duplicateResponse($dup->resource_type, (int) $dup->resource_id);
        }
        $section = CourseSection::find($data['section_id']);
        abort_unless($user->isInstructorOf($section), 403, 'لست دكتور هذه الشعبة.');
        // تصنيف الدرجات يجب أن يكون من نفس الشعبة (نفس قاعدة مسار الويب)
        if (! empty($data['grade_category_id'])) {
            $ok = $section->gradeCategories()->where('grade_categories.id', $data['grade_category_id'])->exists();
            abort_unless($ok, 422, 'تصنيف الدرجات غير صالح لهذه الشعبة.');
        }
        $attachment = $this->consumeUpload($user, $data['attachment_upload_uuid'] ?? null, 'assignments');
        $assignment = $section->assignments()->create([
            'title' => $data['title'],
            'description' => $data['description'],
            'start_at' => $data['start_at'] ?? now(),
            'due_at' => $data['due_at'],
            'max_score' => $data['max_score'],
            'week_number' => $data['week_number'] ?? null,
            'grade_category_id' => $data['grade_category_id'] ?? null,
            'attachment_path' => $attachment['path'] ?? null,
        ]);
        $this->recordIdempotency($user, $data['idempotency_key'], 'assignment', $assignment->id);
        ActivityLog::record($user, 'assignment.create', $assignment, 'إنشاء واجب أوفلاين: '.$assignment->title);
        return response()->json(['ok' => true, 'duplicate' => false, 'created' => ['type' => 'assignment', 'id' => $assignment->id]]);
    }

    // POST /api/sync/lecturer/exams — إنشاء الاختبار وأسئلته في معاملة واحدة
    // (أسئلة الاختبار تُنشأ هنا فقط إن أُرسلت؛ نموذج الويب في EduGate يضيف
    // الأسئلة من صفحة منفصلة، ويمكن إضافتها أونلاين لاحقاً.)
    public function lecturerExam(Request $request)
    {
        $user = $request->user();
        if (! $user->hasRole('instructor')) {
            return response()->json(['message' => 'إنشاء الاختبارات للدكاترة فقط.'], 403);
        }
        $data = $request->validate([
            'idempotency_key' => 'required|uuid',
            'section_id' => 'required|integer|exists:course_sections,id',
            'title' => 'required|string|max:200',
            'instructions' => 'nullable|string',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'duration_minutes' => 'required|integer|min:5|max:600',
            'total_marks' => 'required|numeric|min:1',
            'status' => 'required|in:draft,published,closed',
            'week_number' => 'nullable|integer|min:1|max:16',
            'grade_category_id' => ['nullable', Rule::exists('grade_categories', 'id')],
            'shuffle_questions' => 'nullable|boolean',
            'questions' => 'nullable|array',
            'questions.*.question_text' => 'required|string',
            'questions.*.question_type' => 'required|in:multiple_choice,true_false,essay',
            'questions.*.marks' => 'required|numeric|min:0.5',
            'questions.*.options' => 'nullable|array',
            'questions.*.options.*' => 'nullable|string',
            'questions.*.correct_index' => 'nullable|integer',
        ]);
        if ($dup = $this->findDuplicate($user, $data['idempotency_key'])) {
            return $this->duplicateResponse($dup->resource_type, (int) $dup->resource_id);
        }
        $section = CourseSection::find($data['section_id']);
        abort_unless($user->isInstructorOf($section), 403, 'لست دكتور هذه الشعبة.');
        if (! empty($data['grade_category_id'])) {
            $ok = $section->gradeCategories()->where('grade_categories.id', $data['grade_category_id'])->exists();
            abort_unless($ok, 422, 'تصنيف الدرجات غير صالح لهذه الشعبة.');
        }
        $exam = null;
        DB::transaction(function () use ($data, $section, &$exam) {
            $exam = $section->exams()->create([
                'title' => $data['title'],
                'instructions' => $data['instructions'] ?? null,
                'start_at' => $data['start_at'],
                'end_at' => $data['end_at'],
                'duration_minutes' => $data['duration_minutes'],
                'total_marks' => $data['total_marks'],
                'status' => $data['status'],
                'week_number' => $data['week_number'] ?? null,
                'grade_category_id' => $data['grade_category_id'] ?? null,
                'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? false),
            ]);
            $order = 1;
            foreach ($data['questions'] ?? [] as $qData) {
                // نفس قواعد ExamController@storeQuestion
                $q = $exam->questions()->create([
                    'question_text' => $qData['question_text'],
                    'question_type' => $qData['question_type'],
                    'marks' => $qData['marks'],
                    'order' => $order++,
                ]);
                if (in_array($qData['question_type'], ['multiple_choice', 'true_false']) && ! empty($qData['options'])) {
                    foreach ($qData['options'] as $i => $text) {
                        if ($text === null || trim($text) === '') {
                            continue;
                        }
                        QuestionOption::create([
                            'question_id' => $q->id,
                            'option_text' => $text,
                            'is_correct' => ($qData['correct_index'] ?? -1) == $i,
                        ]);
                    }
                }
            }
        });
        $this->recordIdempotency($user, $data['idempotency_key'], 'exam', $exam->id);
        ActivityLog::record($user, 'exam.create', $exam, 'إنشاء اختبار أوفلاين: '.$exam->title);
        return response()->json(['ok' => true, 'duplicate' => false, 'created' => ['type' => 'exam', 'id' => $exam->id]]);
    }

    // =====================================================================
    // الرفع المجمّع / القابل للاستئناف
    // =====================================================================

    // POST /api/sync/upload-direct — ملفات أصغر من 10MB دفعة واحدة
    public function uploadDirect(Request $request)
    {
        $data = $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx,ppt,pptx,zip,mp4,webm,mov|max:512000',
        ]);
        $file = $request->file('file');
        $uuid = (string) Str::uuid();
        $stored = $file->storeAs('offline-uploads', $uuid.'_'.$this->sanitizeFileName($file->getClientOriginalName()), 'public');
        $upload = OfflineUpload::create([
            'user_id' => $request->user()->id,
            'uuid' => $uuid,
            'original_name' => $file->getClientOriginalName(),
            'stored_path' => $stored,
            'size' => $file->getSize(),
            'mime' => $file->getMimeType(),
            'status' => 'completed',
        ]);
        return response()->json(['ok' => true, 'upload_uuid' => $uuid, 'path' => $stored, 'size' => $upload->size]);
    }

    // POST /api/sync/upload-chunk — جزء واحد من ملف كبير (حتى 6MB للجزء)
    public function uploadChunk(Request $request)
    {
        $data = $request->validate([
            'upload_uuid' => 'required|string|max:64',
            'index' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1',
            'file_name' => 'required|string|max:255',
            'chunk' => 'required|file|max:6144',
        ]);
        $uuid = preg_replace('/[^A-Za-z0-9_-]/', '', $data['upload_uuid']);
        $dir = storage_path('app/offline-chunks/'.$uuid);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $request->file('chunk')->move($dir, $data['index'].'.part');
        $received = $this->chunkIndexes($dir);
        $missing = array_values(array_diff(range(0, $data['total_chunks'] - 1), $received));
        return response()->json(['ok' => true, 'received' => $data['index'], 'received_count' => count($received), 'missing' => $missing]);
    }

    // GET /api/sync/upload-status?upload_uuid=...&total_chunks=... — الأجزاء الواصلة لاستئناف الرفع
    public function uploadStatus(Request $request)
    {
        $data = $request->validate([
            'upload_uuid' => 'required|string|max:64',
            'total_chunks' => 'nullable|integer|min:1',
        ]);
        $uuid = preg_replace('/[^A-Za-z0-9_-]/', '', $data['upload_uuid']);
        $dir = storage_path('app/offline-chunks/'.$uuid);
        $received = is_dir($dir) ? $this->chunkIndexes($dir) : [];
        $total = $data['total_chunks'] ?? (count($received) ? max($received) + 1 : 0);
        return response()->json(['exists' => count($received) > 0, 'total_chunks' => (int) $total, 'received_indexes' => $received]);
    }

    // POST /api/sync/upload-complete — تجميع الأجزاء بالترتيب والتحقق من الحجم والامتداد
    public function uploadComplete(Request $request)
    {
        $data = $request->validate([
            'upload_uuid' => 'required|string|max:64',
            'file_name' => 'required|string|max:255',
            'total_chunks' => 'required|integer|min:1',
            'expected_size' => 'nullable|integer|min:0',
        ]);
        $uuid = preg_replace('/[^A-Za-z0-9_-]/', '', $data['upload_uuid']);
        $dir = storage_path('app/offline-chunks/'.$uuid);
        $received = is_dir($dir) ? $this->chunkIndexes($dir) : [];
        $missing = array_values(array_diff(range(0, $data['total_chunks'] - 1), $received));
        if ($missing) {
            return response()->json(['message' => 'أجزاء ناقصة من الملف.', 'missing' => $missing], 422);
        }
        $ext = strtolower(pathinfo($data['file_name'], PATHINFO_EXTENSION));
        if (! in_array($ext, self::OFFLINE_EXTENSIONS, true)) {
            return response()->json(['message' => 'امتداد الملف غير مسموح.'], 422);
        }
        $name = $uuid.'_'.$this->sanitizeFileName($data['file_name']);
        $destDir = storage_path('app/public/offline-uploads');
        if (! is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }
        $dest = $destDir.'/'.$name;
        $out = fopen($dest, 'wb');
        for ($i = 0; $i < $data['total_chunks']; $i++) {
            $part = $dir.'/'.$i.'.part';
            $in = fopen($part, 'rb');
            stream_copy_to_stream($in, $out);
            fclose($in);
        }
        fclose($out);
        $size = filesize($dest);
        if (isset($data['expected_size']) && $size !== (int) $data['expected_size']) {
            unlink($dest);
            return response()->json(['message' => 'حجم الملف المجمّع لا يطابق الحجم المتوقع.'], 422);
        }
        // تنظيف أجزاء الرفع بعد التجميع الناجح
        foreach (glob($dir.'/*.part') ?: [] as $f) {
            unlink($f);
        }
        rmdir($dir);
        $upload = OfflineUpload::create([
            'user_id' => $request->user()->id,
            'uuid' => $uuid,
            'original_name' => $data['file_name'],
            'stored_path' => 'offline-uploads/'.$name,
            'size' => $size,
            'mime' => mime_content_type($dest) ?: null,
            'status' => 'completed',
        ]);
        return response()->json(['ok' => true, 'upload_uuid' => $uuid, 'path' => $upload->stored_path, 'size' => $size]);
    }

    protected function chunkIndexes(string $dir): array
    {
        $indexes = [];
        foreach (glob($dir.'/*.part') ?: [] as $f) {
            $base = basename($f, '.part');
            if (ctype_digit($base)) {
                $indexes[] = (int) $base;
            }
        }
        sort($indexes);
        return $indexes;
    }
}
