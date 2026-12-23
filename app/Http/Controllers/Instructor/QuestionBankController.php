<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\QuestionBankItem;
use App\Support\SupervisorScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuestionBankController extends Controller
{
    // مساقات الدكتور (التي يدرّس فيها شعبة واحدة على الأقل)
    protected function taughtCourses()
    {
        $user = auth()->user();
        if ($user->hasRole('admin')) {
            return Course::orderBy('name')->get();
        }
        $courseIds = CourseSection::where('instructor_id', $user->id)->pluck('course_id')->unique();
        return Course::whereIn('id', $courseIds)->orderBy('name')->get();
    }

    protected function supervisedCourses()
    {
        $collegeId = SupervisorScope::collegeId(auth()->user());
        if (! $collegeId) {
            return Course::whereRaw('1 = 0')->get();
        }
        return Course::whereHas('department', fn ($q) => $q->where('college_id', $collegeId))->orderBy('name')->get();
    }

    protected function canManageCourse(Course $course): bool
    {
        $user = auth()->user();
        if ($user->hasRole('admin')) {
            return true;
        }
        return $user->hasRole('instructor')
            && CourseSection::where('course_id', $course->id)->where('instructor_id', $user->id)->exists();
    }

    protected function canViewCourse(Course $course): bool
    {
        if ($this->canManageCourse($course)) {
            return true;
        }
        $user = auth()->user();
        if ($user->hasRole('supervisor')) {
            $course->loadMissing('department');
            return $course->department && (int) $course->department->college_id === SupervisorScope::collegeId($user);
        }
        return false;
    }

    protected function authorizeCourse(Course $course, bool $manage = true): void
    {
        abort_unless($manage ? $this->canManageCourse($course) : $this->canViewCourse($course), 403);
    }

    /** قائمة مساقات الدكتور للدخول إلى بنوك أسئلتها */
    public function courses()
    {
        $courses = $this->taughtCourses()->loadCount('sections');
        foreach ($courses as $course) {
            $course->bank_count = QuestionBankItem::where('course_id', $course->id)->count();
        }
        return view('question-bank.courses', ['courses' => $courses, 'readOnly' => false]);
    }

    /** قائمة مساقات الكلية للمشرف (قراءة فقط) */
    public function supervisorCourses()
    {
        $courses = $this->supervisedCourses();
        foreach ($courses as $course) {
            $course->bank_count = QuestionBankItem::where('course_id', $course->id)->count();
        }
        return view('question-bank.courses', ['courses' => $courses, 'readOnly' => true]);
    }

    public function index(Request $request, Course $course)
    {
        return $this->bankIndex($request, $course, false);
    }

    public function supervisorIndex(Request $request, Course $course)
    {
        return $this->bankIndex($request, $course, true);
    }

    protected function bankIndex(Request $request, Course $course, bool $readOnly)
    {
        $this->authorizeCourse($course, ! $readOnly);
        $query = QuestionBankItem::where('course_id', $course->id)->withCount('exams')->with('instructor');
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->difficulty);
        }
        if ($request->filled('q')) {
            $q = '%' . $request->q . '%';
            $query->where(fn ($w) => $w->whereLike('question_text', $q)->orWhereLike('tags', $q));
        }
        $items = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $counts = QuestionBankItem::where('course_id', $course->id)
            ->selectRaw('type, COUNT(*) as c')->groupBy('type')->pluck('c', 'type');
        // عناصر لها محاولات مسلَّمة (حذفها ممنوع)
        $itemsWithAttempts = DB::table('exam_question_bank')
            ->join('exam_attempts', 'exam_attempts.exam_id', '=', 'exam_question_bank.exam_id')
            ->distinct()->pluck('exam_question_bank.question_bank_item_id')->all();
        return view('question-bank.index', [
            'course' => $course, 'items' => $items, 'counts' => $counts,
            'itemsWithAttempts' => $itemsWithAttempts, 'readOnly' => $readOnly,
            'filters' => $request->only(['type', 'difficulty', 'q']),
        ]);
    }

    public function create(Course $course)
    {
        $this->authorizeCourse($course, true);
        return view('question-bank.form', ['course' => $course, 'item' => new QuestionBankItem, 'usedInPublished' => false, 'usedCount' => 0]);
    }

    public function store(Request $request, Course $course)
    {
        $this->authorizeCourse($course, true);
        $data = $this->validateBankData($request);
        $item = QuestionBankItem::create($data + ['course_id' => $course->id, 'instructor_id' => auth()->id()]);
        return redirect()->route('instructor.question-bank.index', $course)->with('success', 'تمت إضافة السؤال إلى البنك.');
    }

    public function edit(Course $course, QuestionBankItem $item)
    {
        $this->authorizeCourse($course, true);
        abort_if($item->course_id !== $course->id, 404);
        return view('question-bank.form', [
            'course' => $course, 'item' => $item,
            'usedInPublished' => $item->usedInPublishedExam(),
            'usedCount' => $item->usedInExamsCount(),
        ]);
    }

    public function update(Request $request, Course $course, QuestionBankItem $item)
    {
        $this->authorizeCourse($course, true);
        abort_if($item->course_id !== $course->id, 404);
        $data = $this->validateBankData($request);
        $item->update($data);
        return redirect()->route('instructor.question-bank.index', $course)->with('success', 'تم تحديث السؤال في البنك (ينعكس على كل اختبار يستخدمه).');
    }

    public function destroy(Course $course, QuestionBankItem $item)
    {
        $this->authorizeCourse($course, true);
        abort_if($item->course_id !== $course->id, 404);
        if ($item->hasAttempts()) {
            return back()->withErrors(['bank' => 'لا يمكن حذف هذا السؤال لأنه مستخدم في اختبار له محاولات مسلَّمة من الطلاب.']);
        }
        $item->delete(); // روابط الاختبارات تُحذف بالـ cascade
        return back()->with('success', 'تم حذف السؤال من البنك.');
    }

    // تحقق مشترك لبيانات عنصر البنك (يُستخدم عند الإنشاء والتعديل)
    protected function validateBankData(Request $request): array
    {
        $base = $request->validate([
            'question_text' => 'required|string',
            'type' => 'required|in:multiple_choice,true_false,essay,short_answer,matching,numerical',
            'marks' => 'required|numeric|min:0.5',
            'difficulty' => 'required|in:easy,medium,hard',
            'tags' => 'nullable|string|max:255',
        ]);
        $type = $base['type'];
        $options = null;
        $correct = null;
        if ($type === 'multiple_choice') {
            $d = $request->validate([
                'options' => 'required|array|min:2|max:6',
                'options.*' => 'nullable|string|max:500',
                'correct_index' => 'required|integer|min:0',
            ]);
            $raw = $d['options'];
            $correctText = trim((string) ($raw[$d['correct_index']] ?? ''));
            if ($correctText === '') {
                throw ValidationException::withMessages(['correct_index' => 'الخيار المحدد كصحيح فارغ — اكتب نصه أولاً.']);
            }
            $texts = [];
            foreach ($raw as $t) {
                $t = trim((string) $t);
                if ($t !== '') {
                    $texts[] = $t;
                }
            }
            if (count($texts) < 2) {
                throw ValidationException::withMessages(['options' => 'أدخل خيارين على الأقل.']);
            }
            $options = [];
            foreach ($texts as $t) {
                $options[] = ['text' => $t, 'correct' => $t === $correctText];
            }
        } elseif ($type === 'true_false') {
            $d = $request->validate(['correct_answer' => 'required|in:صح,خطأ']);
            $options = ['صح', 'خطأ'];
            $correct = $d['correct_answer'];
        } elseif ($type === 'short_answer') {
            $d = $request->validate([
                'accepted' => 'required|array|min:1|max:6',
                'accepted.*' => 'nullable|string|max:200',
            ]);
            $accepted = [];
            foreach ($d['accepted'] as $t) {
                $t = trim((string) $t);
                if ($t !== '') {
                    $accepted[] = $t;
                }
            }
            if (empty($accepted)) {
                throw ValidationException::withMessages(['accepted' => 'أدخل إجابة مقبولة واحدة على الأقل.']);
            }
            $correct = $accepted;
        } elseif ($type === 'matching') {
            $d = $request->validate([
                'pairs' => 'required|array|min:2|max:6',
                'pairs.*.left' => 'nullable|string|max:200',
                'pairs.*.right' => 'nullable|string|max:200',
            ]);
            $pairs = [];
            foreach ($d['pairs'] as $p) {
                $l = trim((string) ($p['left'] ?? ''));
                $r = trim((string) ($p['right'] ?? ''));
                if ($l === '' && $r === '') {
                    continue; // زوج فارغ بالكامل يُتجاهل
                }
                if ($l === '' || $r === '') {
                    throw ValidationException::withMessages(['pairs' => 'أكمل طرفي كل زوج مطابقة، أو اترك الزوج فارغاً بالكامل.']);
                }
                $pairs[] = ['left' => $l, 'right' => $r];
            }
            if (count($pairs) < 2) {
                throw ValidationException::withMessages(['pairs' => 'أدخل زوجي مطابقة على الأقل.']);
            }
            $options = ['pairs' => $pairs];
        } elseif ($type === 'numerical') {
            $d = $request->validate(['num_value' => 'required|numeric', 'num_tolerance' => 'required|numeric|min:0']);
            $correct = ['value' => (float) $d['num_value'], 'tolerance' => (float) $d['num_tolerance']];
        }
        return array_merge($base, ['options' => $options, 'correct_answer' => $correct]);
    }
}
