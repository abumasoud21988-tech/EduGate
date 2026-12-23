<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionBankItem extends Model
{
    public const TYPES = [
        'multiple_choice' => 'اختيار من متعدد',
        'true_false' => 'صح / خطأ',
        'essay' => 'مقالي',
        'short_answer' => 'إجابة قصيرة',
        'matching' => 'مطابقة',
        'numerical' => 'عددي',
    ];

    public const DIFFICULTIES = [
        'easy' => 'سهل',
        'medium' => 'متوسط',
        'hard' => 'صعب',
    ];

    protected $fillable = ['course_id', 'instructor_id', 'type', 'question_text', 'options', 'correct_answer', 'marks', 'difficulty', 'tags'];

    protected function casts(): array
    {
        return ['options' => 'array', 'correct_answer' => 'array', 'marks' => 'float'];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function exams()
    {
        return $this->belongsToMany(Exam::class, 'exam_question_bank', 'question_bank_item_id', 'exam_id')
            ->withPivot('order', 'marks_override')->withTimestamps();
    }

    public function answers()
    {
        return $this->hasMany(StudentAnswer::class, 'question_bank_item_id');
    }

    /** عدد الاختبارات التي تستخدم هذا السؤال */
    public function usedInExamsCount(): int
    {
        return $this->exams()->count();
    }

    /** هل يستخدمه اختبار منشور؟ (التعديل حينها يؤثر على اختبارات ظاهرة للطلاب) */
    public function usedInPublishedExam(): bool
    {
        return $this->exams()->where('status', 'published')->exists();
    }

    /** هل له محاولات مسلَّمة؟ (الحذف حينها ممنوع) */
    public function hasAttempts(): bool
    {
        return $this->exams()->whereHas('attempts')->exists();
    }

    /**
     * تحويل عنصر البنك إلى "سؤال فعّال" بنفس شكل السؤال المضمّن،
     * ليستخدمه التصحيح وعرض الاختبار دون تكرار المنطق.
     * ملاحظة: هذا يحتوي بيانات التصحيح — للسيرفر فقط، ولا يُرسل للطالب أبداً.
     */
    public function toEffectiveQuestion(float $marks, int $order): array
    {
        $q = [
            'key' => 'bank:' . $this->id,
            'source' => 'bank',
            'source_id' => $this->id,
            'question_text' => $this->question_text,
            'question_type' => $this->type,
            'marks' => $marks,
            'order' => $order,
            'options' => [],
            'correct_answer' => $this->correct_answer,
            'matching_pairs' => null,
        ];
        if ($this->type === 'multiple_choice') {
            foreach ((array) $this->options as $i => $opt) {
                $q['options'][] = ['id' => $i, 'option_text' => $opt['text'] ?? '', 'is_correct' => ! empty($opt['correct'])];
            }
        } elseif ($this->type === 'true_false') {
            foreach (['صح', 'خطأ'] as $i => $text) {
                $q['options'][] = ['id' => $i, 'option_text' => $text, 'is_correct' => ($this->correct_answer === $text)];
            }
        } elseif ($this->type === 'matching') {
            $q['matching_pairs'] = $this->options['pairs'] ?? [];
        }
        return $q;
    }
}
