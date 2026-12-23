<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CourseSection;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Notifications\UserNotification;
use App\Support\SafeNotify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ExamController extends Controller
{
    public function index(CourseSection $section)
    {
        $this->authorize('view', $section);
        return view('exams.index', ['section' => $section, 'exams' => $section->exams()->withCount('questions')->paginate(15)]);
    }

    public function create(CourseSection $section)
    {
        $this->authorize('manage', $section);
        return view('exams.form', ['section' => $section, 'exam' => new Exam, 'categories' => $section->gradeCategories()->get()]);
    }

    public function store(Request $request, CourseSection $section)
    {
        $this->authorize('manage', $section);
        $data = $request->validate([
            'title' => 'required|string|max:200', 'instructions' => 'nullable|string',
            'start_at' => 'required|date', 'end_at' => 'required|date|after:start_at',
            'duration_minutes' => 'required|integer|min:5|max:600', 'total_marks' => 'required|numeric|min:1',
            'status' => 'required|in:draft,published,closed', 'week_number' => 'nullable|integer|min:1|max:16',
            'grade_category_id' => ['nullable', Rule::exists('grade_categories', 'id')->where('section_id', $section->id)],
        ]);
        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $exam = $section->exams()->create($data);
        ActivityLog::record(auth()->user(), 'exam.create', $exam, 'إنشاء اختبار: '.$exam->title);
        if ($exam->status === 'published') {
            SafeNotify::sectionStudents($section, new UserNotification(
                'اختبار جديد',
                'نُشر اختبار «'.$exam->title.'» في '.$section->displayName().' ويبدأ '.$exam->start_at?->format('Y-m-d H:i').'.'
            ));
        }
        return redirect()->route('instructor.exams.questions', [$section, $exam])->with('success', 'تم إنشاء الاختبار. أضف الأسئلة الآن.');
    }

    public function edit(CourseSection $section, Exam $exam)
    {
        $this->authorize('manage', $section);
        abort_if($exam->course_section_id !== $section->id, 404);
        return view('exams.form', ['section' => $section, 'exam' => $exam, 'categories' => $section->gradeCategories()->get()]);
    }

    public function update(Request $request, CourseSection $section, Exam $exam)
    {
        $this->authorize('manage', $section);
        abort_if($exam->course_section_id !== $section->id, 404);
        $data = $request->validate([
            'title' => 'required|string|max:200', 'instructions' => 'nullable|string',
            'start_at' => 'required|date', 'end_at' => 'required|date|after:start_at',
            'duration_minutes' => 'required|integer|min:5|max:600', 'total_marks' => 'required|numeric|min:1',
            'status' => 'required|in:draft,published,closed', 'week_number' => 'nullable|integer|min:1|max:16',
            'grade_category_id' => ['nullable', Rule::exists('grade_categories', 'id')->where('section_id', $section->id)],
        ]);
        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $exam->update($data);
        return redirect()->route('instructor.exams.index', $section)->with('success', 'تم تحديث الاختبار.');
    }

    public function destroy(CourseSection $section, Exam $exam)
    {
        $this->authorize('manage', $section);
        abort_if($exam->course_section_id !== $section->id, 404);
        // التطبيق 1: حذف مؤقت — يختفي عن الطلاب ويبقى في الأرشيف بأسئلته
        // ومحاولاته؛ الحذف النهائي وحده يمسحه (cascade للأسئلة والمحاولات).
        $exam->delete();
        ActivityLog::record(auth()->user(), 'exam.delete', $exam, 'حذف مؤقت لاختبار: '.$exam->title);
        return back()->with('success', 'تم نقل الاختبار إلى الأرشيف. يمكن استعادته من صفحة الأرشيف.');
    }

    /** أرشيف اختبارات الشعبة المحذوفة مؤقتاً (onlyTrashed). */
    public function archive(CourseSection $section)
    {
        $this->authorize('manage', $section);
        $items = $section->exams()->onlyTrashed()->latest('deleted_at')->get()
            ->map(fn (Exam $e) => [
                'title' => $e->title,
                'meta' => $section->displayName(),
                'deleted_at' => $e->deleted_at?->format('Y-m-d H:i'),
                'restore_url' => route('instructor.exams.restore', [$section, $e->id]),
                'force_url' => route('instructor.exams.force-delete', [$section, $e->id]),
            ]);

        return view('archive.index', [
            'title' => 'أرشيف الاختبارات',
            'items' => $items,
            'backUrl' => route('instructor.exams.index', $section),
        ]);
    }

    public function restore(CourseSection $section, int $examId)
    {
        $this->authorize('manage', $section);
        $exam = $section->exams()->onlyTrashed()->findOrFail($examId);
        $exam->restore();
        ActivityLog::record(auth()->user(), 'exam.restore', $exam, 'استعادة اختبار من الأرشيف: '.$exam->title);

        return redirect()->route('instructor.exams.archive', $section)->with('success', 'تمت استعادة الاختبار.');
    }

    public function forceDelete(CourseSection $section, int $examId)
    {
        $this->authorize('manage', $section);
        $exam = $section->exams()->onlyTrashed()->findOrFail($examId);
        if ($exam->attempts()->count() > 0) {
            return back()->withErrors(['exam' => 'لا يمكن الحذف النهائي للاختبار «'.$exam->title.'» لوجود محاولات طلاب مرتبطة به.']);
        }
        $title = $exam->title;
        $exam->forceDelete(); // الأسئلة والخيارات تُحذف بالـ cascade
        ActivityLog::record(auth()->user(), 'exam.force_delete', null, 'حذف نهائي لاختبار من الأرشيف: '.$title);

        return redirect()->route('instructor.exams.archive', $section)->with('success', 'تم حذف الاختبار نهائياً.');
    }

    public function questions(CourseSection $section, Exam $exam)
    {
        $this->authorize('manage', $exam);
        $exam->load('questions.options');
        $effective = $exam->effectiveQuestions();
        $linkedBankIds = $exam->bankItems()->pluck('question_bank_items.id')->all();
        $bankItems = \App\Models\QuestionBankItem::where('course_id', $section->course_id)
            ->whereNotIn('id', $linkedBankIds)->withCount('exams')->orderBy('id', 'desc')->get();
        return view('exams.questions', compact('section', 'exam', 'effective', 'bankItems'));
    }

    // إضافة أسئلة من بنك أسئلة المساق إلى الاختبار (ربط بدون نسخ)
    public function attachBankItems(Request $request, CourseSection $section, Exam $exam)
    {
        $this->authorize('manage', $exam);
        abort_if($exam->course_section_id !== $section->id, 404);
        $data = $request->validate([
            'bank_items' => 'required|array|min:1',
            'bank_items.*' => 'integer',
            'marks' => 'nullable|array',
            'marks.*' => 'nullable|numeric|min:0.5',
        ]);
        $items = \App\Models\QuestionBankItem::where('course_id', $section->course_id)
            ->whereIn('id', $data['bank_items'])->get();
        $order = $exam->nextQuestionOrder();
        foreach ($items as $item) {
            $exam->bankItems()->syncWithoutDetaching([
                $item->id => ['order' => $order++, 'marks_override' => $data['marks'][$item->id] ?? null],
            ]);
        }
        return back()->with('success', 'تمت إضافة ' . $items->count() . ' سؤال من بنك الأسئلة إلى الاختبار.');
    }

    // إزالة سؤال بنك من الاختبار (يبقى السؤال نفسه في البنك)
    public function detachBankItem(CourseSection $section, Exam $exam, \App\Models\QuestionBankItem $item)
    {
        $this->authorize('manage', $exam);
        abort_if($exam->course_section_id !== $section->id, 404);
        $exam->bankItems()->detach($item->id);
        return back()->with('success', 'تمت إزالة السؤال من الاختبار (بقي في البنك).');
    }

    // تحقق مشترك لبيانات السؤال (يُستخدم عند الإنشاء والتعديل)
    protected function validateQuestionData(Request $request): array
    {
        return $request->validate([
            'question_text' => 'required|string', 'question_type' => 'required|in:multiple_choice,true_false,essay',
            'marks' => 'required|numeric|min:0.5', 'options' => 'nullable|array', 'options.*' => 'nullable|string',
            'correct_index' => 'nullable|integer',
        ]);
    }

    public function storeQuestion(Request $request, CourseSection $section, Exam $exam)
    {
        $this->authorize('manage', $exam);
        $data = $this->validateQuestionData($request);
        DB::transaction(function () use ($data, $exam) {
            $q = $exam->questions()->create([
                'question_text' => $data['question_text'], 'question_type' => $data['question_type'],
                'marks' => $data['marks'], 'order' => $exam->questions()->count() + 1,
            ]);
            if (in_array($data['question_type'], ['multiple_choice', 'true_false']) && ! empty($data['options'])) {
                foreach ($data['options'] as $i => $text) {
                    if ($text === null || trim($text) === '') {
                        continue;
                    }
                    QuestionOption::create(['question_id' => $q->id, 'option_text' => $text, 'is_correct' => ($data['correct_index'] ?? -1) == $i]);
                }
            }
        });
        return back()->with('success', 'تمت إضافة السؤال.');
    }

    public function editQuestion(CourseSection $section, Exam $exam, Question $question)
    {
        $this->authorize('manage', $exam);
        abort_if($question->exam_id !== $exam->id, 404);
        $exam->load('questions.options');
        $effective = $exam->effectiveQuestions();
        $linkedBankIds = $exam->bankItems()->pluck('question_bank_items.id')->all();
        $bankItems = \App\Models\QuestionBankItem::where('course_id', $section->course_id)
            ->whereNotIn('id', $linkedBankIds)->withCount('exams')->orderBy('id', 'desc')->get();
        return view('exams.questions', ['section' => $section, 'exam' => $exam, 'editing' => $question, 'effective' => $effective, 'bankItems' => $bankItems]);
    }

    public function updateQuestion(Request $request, CourseSection $section, Exam $exam, Question $question)
    {
        $this->authorize('manage', $exam);
        abort_if($question->exam_id !== $exam->id, 404);
        $data = $this->validateQuestionData($request);
        DB::transaction(function () use ($data, $question) {
            $question->update([
                'question_text' => $data['question_text'], 'question_type' => $data['question_type'],
                'marks' => $data['marks'],
            ]);
            $question->options()->delete();
            if (in_array($data['question_type'], ['multiple_choice', 'true_false']) && ! empty($data['options'])) {
                foreach ($data['options'] as $i => $text) {
                    if ($text === null || trim($text) === '') {
                        continue;
                    }
                    QuestionOption::create(['question_id' => $question->id, 'option_text' => $text, 'is_correct' => ($data['correct_index'] ?? -1) == $i]);
                }
            }
        });
        return redirect()->route('instructor.exams.questions', [$section, $exam])->with('success', 'تم تحديث السؤال.');
    }

    public function destroyQuestion(CourseSection $section, Exam $exam, Question $question)
    {
        $this->authorize('manage', $exam);
        abort_if($question->exam_id !== $exam->id, 404);
        $question->delete(); // الخيارات والإجابات المرتبطة تُحذف بالـ cascade
        return back()->with('success', 'تم حذف السؤال.');
    }

    public function attempts(CourseSection $section, Exam $exam)
    {
        $this->authorize('manage', $exam);
        $exam->load('attempts.student');
        return view('exams.attempts', compact('section', 'exam'));
    }

    // صفحة المحاولة الفردية: عرض إجابات الطالب وتصحيح الأسئلة المقالية
    public function showAttempt(ExamAttempt $attempt)
    {
        $this->authorize('manage', $attempt->exam);
        $attempt->load(['exam.section.course', 'student', 'answers.question.options', 'answers.bankItem', 'answers.selectedOption']);
        return view('exams.attempt', compact('attempt'));
    }

    // تصحيح الأسئلة المقالية يدوياً داخل محاولة
    public function gradeEssay(Request $request, ExamAttempt $attempt)
    {
        $this->authorize('manage', $attempt->exam);
        $data = $request->validate(['answers' => 'required|array', 'answers.*' => 'nullable|numeric|min:0']);
        DB::transaction(function () use ($data, $attempt) {
            foreach ($data['answers'] as $answerId => $marks) {
                $attempt->answers()->where('id', $answerId)->update(['awarded_marks' => $marks]);
            }
            $total = $attempt->answers()->sum('awarded_marks');
            $attempt->update(['score' => $total, 'status' => 'graded']);
        });
        // التطبيق 4: إشعار الطالب بصدور علامة الاختبار
        if ($attempt->student) {
            SafeNotify::send($attempt->student, new UserNotification(
                'صدرت علامة اختبار',
                'علامتك في اختبار «'.$attempt->exam?->title.'»: '.$attempt->fresh()->score.'.'
            ));
        }
        return back()->with('success', 'تم حفظ التصحيح.');
    }
}
