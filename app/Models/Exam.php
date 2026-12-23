<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\StatusLabels;

class Exam extends Model
{
    // التطبيق العملي 1: حذف مؤقت + أرشيف قابل للاستعادة
    use SoftDeletes;

    protected $fillable = ['course_section_id', 'grade_category_id', 'title', 'instructions', 'start_at', 'end_at', 'duration_minutes', 'shuffle_questions', 'total_marks', 'status', 'week_number'];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime', 'shuffle_questions' => 'boolean'];
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'course_section_id');
    }

    public function category()
    {
        return $this->belongsTo(GradeCategory::class, 'grade_category_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    /** أسئلة البنك المرتبطة بالاختبار (بدون نسخ) */
    public function bankItems()
    {
        return $this->belongsToMany(QuestionBankItem::class, 'exam_question_bank', 'exam_id', 'question_bank_item_id')
            ->withPivot('order', 'marks_override')->withTimestamps();
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isAvailable(): bool
    {
        $now = now();
        return $this->status === 'published' && $now->between($this->start_at, $this->end_at);
    }

    /** هل للطالب محاولة مسلَّمة/مصححة في هذا الاختبار (محاولة واحدة لكل طالب)؟ */
    public function hasAttemptBy(?int $userId): bool
    {
        if (! $userId) {
            return false;
        }
        // إن حُمّل العدد مسبقاً (withCount) استخدمه دون استعلام إضافي
        if (array_key_exists('has_attempt', $this->attributes)) {
            return (bool) $this->attributes['has_attempt'];
        }
        return $this->attempts()->where('student_id', $userId)->whereIn('status', ['submitted', 'graded'])->exists();
    }

    /**
     * كل أسئلة الاختبار (مضمّنة + من البنك) بشكل موحّد ومرتبة حسب order.
     * يحتوي بيانات التصحيح (is_correct / correct_answer) — للسيرفر فقط.
     */
    public function effectiveQuestions(): array
    {
        $items = [];
        foreach ($this->questions()->with('options')->orderBy('order')->get() as $q) {
            $items[] = [
                'key' => (string) $q->id,
                'source' => 'inline',
                'source_id' => $q->id,
                'question_text' => $q->question_text,
                'question_type' => $q->question_type,
                'marks' => (float) $q->marks,
                'order' => (int) $q->order,
                'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'option_text' => $o->option_text, 'is_correct' => (bool) $o->is_correct])->values()->all(),
                'correct_answer' => null,
                'matching_pairs' => null,
            ];
        }
        foreach ($this->bankItems()->orderByPivot('order')->get() as $item) {
            $items[] = $item->toEffectiveQuestion(
                (float) ($item->pivot->marks_override ?? $item->marks),
                (int) $item->pivot->order
            );
        }
        usort($items, fn ($a, $b) => $a['order'] <=> $b['order']);
        return $items;
    }

    /** ترتيب الأسئلة كما يراها الطالب في محاولة معينة (خلط ثابت ببذرة المحاولة إن كان مفعّلاً) */
    public function orderedQuestionsForAttempt(?ExamAttempt $attempt): array
    {
        $items = $this->effectiveQuestions();
        if ($this->shuffle_questions && $attempt && $attempt->question_order_seed) {
            $seed = (string) $attempt->question_order_seed;
            usort($items, fn ($a, $b) => strcmp(md5($seed . ':' . $a['key']), md5($seed . ':' . $b['key'])));
        }
        return $items;
    }

    /** رقم الترتيب التالي لسؤال جديد (مضمّن أو من البنك) في هذا الاختبار */
    public function nextQuestionOrder(): int
    {
        $maxInline = (int) $this->questions()->max('order');
        $maxBank = (int) $this->bankItems()->max('exam_question_bank.order');
        return max($maxInline, $maxBank) + 1;
    }

    /** نسخة آمنة للطالب: أسئلة وخيارات دون is_correct إطلاقاً */
    public function safeQuestionsForStudent(?ExamAttempt $attempt = null): array
    {
        $items = $this->orderedQuestionsForAttempt($attempt);
        $salt = $attempt ? (string) $attempt->id : '0';
        return array_map(function ($q) use ($salt) {
            $safe = [
                'id' => $q['key'],
                'question_text' => $q['question_text'],
                'question_type' => $q['question_type'],
                'marks' => $q['marks'],
                'options' => [],
            ];
            if (in_array($q['question_type'], ['multiple_choice', 'true_false'])) {
                $safe['options'] = array_map(fn ($o) => ['id' => $o['id'], 'option_text' => $o['option_text']], $q['options']);
            } elseif ($q['question_type'] === 'matching') {
                $pairs = $q['matching_pairs'] ?? [];
                $safe['matching_left'] = array_column($pairs, 'left');
                // العمود الأيمن يُخلط ترتيبه دائماً (ببذرة ثابتة للمحاولة) حتى لا يكشف التطابق
                $right = array_column($pairs, 'right');
                usort($right, fn ($a, $b) => strcmp(md5($salt . ':' . $q['key'] . ':' . $a), md5($salt . ':' . $q['key'] . ':' . $b)));
                $safe['matching_right'] = $right;
            }
            return $safe;
        }, $items);
    }

    /** التسمية العربية لحالة هذا السجل (لعرضها في الواجهة بدل القيمة الإنجليزية). */
    public function getStatusLabelAttribute(): string
    {
        return StatusLabels::label('content', $this->status);
    }
}
