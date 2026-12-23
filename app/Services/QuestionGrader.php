<?php

namespace App\Services;

/**
 * تصحيح موحّد للأسئلة الموضوعية (مضمّنة في الاختبار أو من بنك الأسئلة).
 * يعمل على "السؤال الفعّال" (مصفوفة من Exam::effectiveQuestions) وإدخال الطالب.
 * يعيد العلامة الممنوحة، أو null للسؤال المقالي (يصححه الدكتور يدوياً).
 */
class QuestionGrader
{
    /** تطبيع نص للمقارنة: إزالة فراغات زائدة + تحويل لأحرف صغيرة (عربي/لاتيني) */
    public static function normalize(?string $value): string
    {
        $value = (string) $value;
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        return mb_strtolower($value, 'UTF-8');
    }

    public static function grade(array $question, array $input): ?float
    {
        $marks = (float) $question['marks'];

        switch ($question['question_type']) {
            case 'essay':
                return null;

            case 'multiple_choice':
            case 'true_false':
                // option_id قد يكون '0' — empty('0') تساوي true في PHP لذا لا نستخدم empty هنا
                if (! isset($input['option_id']) || $input['option_id'] === '' || $input['option_id'] === null) {
                    return 0.0;
                }
                $option = collect($question['options'] ?? [])->firstWhere('id', (int) $input['option_id']);
                return ($option && ! empty($option['is_correct'])) ? $marks : 0.0;

            case 'short_answer':
                $given = self::normalize($input['text'] ?? '');
                if ($given === '') {
                    return 0.0;
                }
                foreach ((array) ($question['correct_answer'] ?? []) as $accepted) {
                    if (self::normalize((string) $accepted) === $given) {
                        return $marks;
                    }
                }
                return 0.0;

            case 'numerical':
                $given = trim((string) ($input['text'] ?? ''));
                if ($given === '' || ! is_numeric($given)) {
                    return 0.0;
                }
                $expected = (float) ($question['correct_answer']['value'] ?? 0);
                $tolerance = (float) ($question['correct_answer']['tolerance'] ?? 0);
                return abs((float) $given - $expected) <= $tolerance ? $marks : 0.0;

            case 'matching':
                $pairs = $question['matching_pairs'] ?? [];
                if (empty($pairs)) {
                    return 0.0;
                }
                $given = $input['pairs'] ?? [];
                $correct = 0;
                foreach ($pairs as $i => $pair) {
                    if (isset($given[$i]) && trim((string) $given[$i]) === trim((string) $pair['right'])) {
                        $correct++;
                    }
                }
                return round($marks * $correct / count($pairs), 2);
        }

        return 0.0;
    }
}
