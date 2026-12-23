<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamAttemptController extends Controller
{
    // مهلة سماح بعد انتهاء المدة (ثوانٍ) لتغطية تأخر الشبكة عند التسليم
    private const LATE_GRACE_SECONDS = 120;

    // المحاولة الجارية للطالب؛ تُنشأ عند فتح صفحة الاختبار إن لم توجد (الضغط على "أداء الاختبار" ينشئها أيضاً)
    protected function inProgressAttempt(Exam $exam): ExamAttempt
    {
        try {
            $attempt = ExamAttempt::firstOrCreate(
                ['exam_id' => $exam->id, 'student_id' => auth()->id(), 'status' => 'in_progress'],
                ['started_at' => now()]
            );
        } catch (\Illuminate\Database\QueryException $e) {
            $attempt = ExamAttempt::where('exam_id', $exam->id)->where('student_id', auth()->id())->where('status', 'in_progress')->firstOrFail();
        }
        return $this->ensureOrderSeed($exam, $attempt);
    }

    // بذرة ثابتة لترتيب الأسئلة في المحاولة عند تفعيل الخلط (تحديث الصفحة يحافظ على الترتيب)
    protected function ensureOrderSeed(Exam $exam, ExamAttempt $attempt): ExamAttempt
    {
        if ($exam->shuffle_questions && ! $attempt->question_order_seed) {
            $attempt->update(['question_order_seed' => random_int(1, 2147483647)]);
        }
        return $attempt->refresh();
    }

    // نهاية مدة المحاولة حسب وقت بدئها على السيرفر
    protected function deadlineFor(ExamAttempt $attempt): \Carbon\Carbon
    {
        return $attempt->started_at->copy()->addMinutes($attempt->exam->duration_minutes);
    }

    // إغلاق محاولة منتهية المدة بالإجابات المحفوظة فقط (دون قبول إجابات جديدة متأخرة)
    protected function closeExpired(ExamAttempt $attempt): void
    {
        $hasEssay = collect($attempt->exam->effectiveQuestions())->contains(fn ($q) => $q['question_type'] === 'essay');
        $answersCount = $attempt->answers()->count();
        // محاولة بلا أي إجابة: علامة صفر مصححة، لا «بانتظار التصحيح»
        if ($answersCount === 0) {
            $attempt->update(['submitted_at' => now(), 'score' => 0.0, 'status' => 'graded']);
            return;
        }
        $attempt->update([
            'submitted_at' => now(),
            'score' => $hasEssay ? null : (float) $attempt->answers()->sum('awarded_marks'),
            'status' => $hasEssay ? 'submitted' : 'graded',
        ]);
    }

    // عرض الاختبار للطالب: أسئلة وخيارات فقط، دون is_correct إطلاقاً
    public function show(Exam $exam)
    {
        $this->authorize('take', $exam);
        // من لديه محاولة مسلَّمة يُحوَّل إلى نتيجته (محاولة واحدة لكل طالب واختبار)
        $done = ExamAttempt::where('exam_id', $exam->id)->where('student_id', auth()->id())->whereIn('status', ['submitted', 'graded'])->first();
        if ($done) {
            return redirect()->route('student.exams.result', $done);
        }
        $attempt = $this->inProgressAttempt($exam);
        $deadline = $this->deadlineFor($attempt);
        // محاولة بدأت وانتهت مدتها دون تسليم: تُغلق فوراً ولا يُسمح بفتح الاختبار مجدداً
        if (now()->greaterThan($deadline->copy()->addSeconds(self::LATE_GRACE_SECONDS))) {
            $this->closeExpired($attempt);
            return redirect()->route('student.exams.result', $attempt)->withErrors(['exam' => 'انتهت مدة الاختبار.']);
        }
        return view('exams.take', ['exam' => $exam, 'questions' => $exam->safeQuestionsForStudent($attempt), 'attempt' => $attempt, 'deadline' => $deadline]);
    }

    public function start(Exam $exam)
    {
        $this->authorize('take', $exam);
        $done = ExamAttempt::where('exam_id', $exam->id)->where('student_id', auth()->id())->whereIn('status', ['submitted', 'graded'])->first();
        if ($done) {
            return redirect()->route('student.exams.result', $done);
        }
        try {
            $attempt = ExamAttempt::firstOrCreate(
                ['exam_id' => $exam->id, 'student_id' => auth()->id(), 'status' => 'in_progress'],
                ['started_at' => now()]
            );
        } catch (\Illuminate\Database\QueryException $e) {
            // سباق: محاولة أُنشئت بالتوازي — اجلب الموجودة بدل الفشل
            $attempt = ExamAttempt::where('exam_id', $exam->id)->where('student_id', auth()->id())->where('status', 'in_progress')->firstOrFail();
        }
        $this->ensureOrderSeed($exam, $attempt);
        return redirect()->route('student.exams.take', $exam);
    }

    // تسليم الإجابات: تصحيح تلقائي للأسئلة الموضوعية (مضمّنة أو من البنك)، والمقالي يبقى بلا علامة حتى يصححه الدكتور
    public function submit(Request $request, Exam $exam)
    {
        $this->authorize('take', $exam);
        $attempt = ExamAttempt::where('exam_id', $exam->id)->where('student_id', auth()->id())->where('status', 'in_progress')->first();
        if (! $attempt) {
            // إرسال مكرر بعد تسليم ناجح (مثلاً إعادة إرسال عند عودة النت): يُعامل كنجاح ويُحوَّل للنتيجة
            $done = ExamAttempt::where('exam_id', $exam->id)->where('student_id', auth()->id())->whereIn('status', ['submitted', 'graded'])->first();
            if ($done) {
                return redirect()->route('student.exams.result', $done)->with('success', 'تم تسليم الاختبار سابقاً.');
            }
            abort(404);
        }
        // فرض مدة الاختبار على السيرفر: تسليم بعد انتهاء المدة (مع مهلة سماح قصيرة) يُرفض وتُغلق المحاولة
        $deadline = $this->deadlineFor($attempt);
        if (now()->greaterThan($deadline->copy()->addSeconds(self::LATE_GRACE_SECONDS))) {
            $this->closeExpired($attempt);
            return redirect()->route('student.exams.result', $attempt)->withErrors(['exam' => 'انتهت مدة الاختبار، ولم يُقبل هذا التسليم المتأخر.']);
        }
        $data = $request->validate([
            'answers' => 'required|array',
            'answers.*.option_id' => 'nullable',
            'answers.*.text' => 'nullable|string',
            'answers.*.pairs' => 'nullable|array',
            'answers.*.pairs.*' => 'nullable|string',
        ]);
        $score = 0;
        $hasEssay = false;
        DB::transaction(function () use ($data, $exam, $attempt, &$score, &$hasEssay) {
            foreach ($exam->effectiveQuestions() as $question) {
                $input = $data['answers'][$question['key']] ?? [];
                $awarded = \App\Services\QuestionGrader::grade($question, $input);
                if ($question['question_type'] === 'essay') {
                    $hasEssay = true;
                } elseif ($awarded !== null) {
                    $score += $awarded;
                }
                // نص الإجابة المحفوظ للعرض: خيار محدد (بنك) أو نص مكتوب أو أزواج مطابقة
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
            $attempt->update(['submitted_at' => now(), 'score' => $hasEssay ? null : $score, 'status' => $hasEssay ? 'submitted' : 'graded']);
        });
        return redirect()->route('student.exams.result', $attempt)->with('success', 'تم تسليم الاختبار.');
    }

    public function result(ExamAttempt $attempt)
    {
        abort_unless($attempt->student_id === auth()->id() || auth()->user()->hasAnyRole(['admin', 'instructor']), 403);
        $attempt->load('exam', 'answers.question', 'answers.bankItem', 'answers.selectedOption');
        // «بانتظار التصحيح» تُعرض فقط عند وجود إجابة مقالية فعلية بلا علامة؛
        // أما المحاولة الفارغة أو المصححة فتُعرض علامتها (حتى لو صفراً).
        $awaitsGrading = $attempt->status === 'submitted'
            && $attempt->answers->contains(fn ($a) => $a->resolvedQuestion()['type'] === 'essay' && $a->awarded_marks === null);
        return view('exams.result', compact('attempt', 'awaitsGrading'));
    }
}
