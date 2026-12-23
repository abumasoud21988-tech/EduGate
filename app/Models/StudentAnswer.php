<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentAnswer extends Model
{
    protected $fillable = ['attempt_id', 'question_id', 'question_bank_item_id', 'selected_option_id', 'answer_text', 'awarded_marks'];

    public function attempt()
    {
        return $this->belongsTo(ExamAttempt::class, 'attempt_id');
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function bankItem()
    {
        return $this->belongsTo(QuestionBankItem::class, 'question_bank_item_id');
    }

    public function selectedOption()
    {
        return $this->belongsTo(QuestionOption::class, 'selected_option_id');
    }

    /** مفتاح السؤال الموحّد كما في Exam::effectiveQuestions (q:id أو bank:id) */
    public function questionKey(): string
    {
        return $this->question_bank_item_id ? 'bank:' . $this->question_bank_item_id : (string) $this->question_id;
    }

    /** بيانات السؤال للعرض (نص/نوع/علامة) سواء كان مضمّناً أو من البنك */
    public function resolvedQuestion(): array
    {
        if ($this->question) {
            return ['text' => $this->question->question_text, 'type' => $this->question->question_type, 'marks' => (float) $this->question->marks];
        }
        if ($this->bankItem) {
            return ['text' => $this->bankItem->question_text, 'type' => $this->bankItem->type, 'marks' => (float) $this->bankItem->marks];
        }
        return ['text' => '—', 'type' => '', 'marks' => 0];
    }

    /** نص الإجابة للعرض: خيار محدد، أو نص مكتوب، أو أزواج مطابقة */
    public function displayAnswer(): string
    {
        if ($this->selectedOption) {
            return $this->selectedOption->option_text;
        }
        if ($this->bankItem && $this->bankItem->type === 'matching') {
            $pairs = json_decode((string) $this->answer_text, true);
            if (is_array($pairs)) {
                $lefts = array_column($this->bankItem->options['pairs'] ?? [], 'left');
                $lines = [];
                foreach ($pairs as $i => $right) {
                    $lines[] = ($lefts[$i] ?? ('#' . ($i + 1))) . ' ← ' . $right;
                }
                return implode(' | ', $lines);
            }
        }
        return $this->answer_text ?? '—';
    }
}
