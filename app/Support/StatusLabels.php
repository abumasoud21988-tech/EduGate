<?php

namespace App\Support;

/**
 * التسميات العربية لقيم الحالة الإنجليزية المخزنة في قاعدة البيانات،
 * حتى لا تظهر قيم خام مثل published/active/graded في الواجهة العربية.
 * (نفس نمط Attendance::label، لكن مركزي لكل النماذج.)
 */
class StatusLabels
{
    public const MAPS = [
        // محاضرة / اختبار: draft / published / hidden / closed
        'content' => ['draft' => 'مسودة', 'published' => 'منشور', 'hidden' => 'مخفي', 'closed' => 'مغلق'],
        // محاولة اختبار: in_progress / submitted / graded
        'attempt' => ['in_progress' => 'جارٍ', 'submitted' => 'مُسلَّم — بانتظار التصحيح', 'graded' => 'مصحح'],
        // تسليم واجب: submitted / graded
        'submission' => ['submitted' => 'مُسلَّم', 'graded' => 'مصحح'],
        // مستخدم: active / suspended
        'user' => ['active' => 'نشط', 'suspended' => 'موقوف'],
        // كلية / قسم / برنامج: active / inactive
        'active' => ['active' => 'نشط', 'inactive' => 'غير نشط'],
        // شعبة: active / closed
        'section' => ['active' => 'نشط', 'closed' => 'مغلق'],
    ];

    public static function label(string $group, ?string $status): string
    {
        return self::MAPS[$group][$status] ?? (string) $status;
    }
}
