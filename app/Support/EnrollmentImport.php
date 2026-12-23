<?php

namespace App\Support;

use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * تصنيف صفوف الاستيراد وتنفيذها.
 * حالات الصف: new (طالب جديد يُنشأ ويُسجَّل)، existing (موجود يُسجَّل فقط)،
 * already_enrolled (مسجل مسبقاً)، duplicate (مكرر في الملف)، invalid (غير صالح مع السبب).
 */
class EnrollmentImport
{
    public const MAX_FILE_KB = 5120;
    public const DEFAULT_PASSWORD = 'password123';

    public static array $aliases = [
        'name' => ['name', 'fullname', 'studentname', 'student', 'الاسم', 'الاسمالكامل', 'اسمالطالب', 'اسم', 'الطالب'],
        'email' => ['email', 'e-mail', 'mail', 'emailaddress', 'البريد', 'البريدالإلكتروني', 'البريدالالكتروني', 'ايميل'],
        'university_id' => ['universityid', 'universitynumber', 'studentid', 'studentnumber', 'id', 'uid', 'الرقمالجامعي', 'الرقم', 'رقمالطالب', 'رقم'],
        'password' => ['password', 'pass', 'pwd', 'كلمةالمرور', 'كلمةالسر'],
    ];

    public static function normalizeHeader(?string $h): string
    {
        $h = trim((string) $h);
        $h = mb_strtolower($h);
        $h = (string) preg_replace('/[\s_\-]+/u', '', $h);
        return $h;
    }

    /** كشف تعيين الأعمدة من الترويسات (عربي أو إنجليزي، بلا حساسية لحالة الأحرف). */
    public static function detectMapping(array $headers): array
    {
        $mapping = ['name' => null, 'email' => null, 'university_id' => null, 'password' => null];
        foreach ($headers as $i => $h) {
            $n = self::normalizeHeader($h);
            if ($n === '') {
                continue;
            }
            foreach (self::$aliases as $field => $list) {
                if ($mapping[$field] === null && in_array($n, $list, true)) {
                    $mapping[$field] = $i;
                }
            }
        }
        return $mapping;
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'new' => 'جديد',
            'existing' => 'موجود — يُسجَّل فقط',
            'already_enrolled' => 'مسجل مسبقاً',
            'duplicate' => 'مكرر في الملف',
            'invalid' => 'غير صالح',
            'skipped' => 'تم تخطيه',
            default => $status,
        };
    }

    /**
     * تصنيف كل الصفوف دفعة واحدة (مع خرائط بحث محمّلة مرة واحدة).
     * يعيد مصفوفة عناصرها: ['name','email','university_id','password','status','reason','user_id']
     */
    public static function classifyRows(array $rows, array $mapping, CourseSection $section): array
    {
        $usersByEmail = User::all(['id', 'email', 'university_id', 'status'])
            ->keyBy(fn ($u) => mb_strtolower(trim($u->email)));
        $usersByUid = User::whereNotNull('university_id')->get(['id', 'email', 'university_id'])
            ->keyBy(fn ($u) => trim((string) $u->university_id));
        $enrolledIds = $section->enrollments()->where('status', 'active')->pluck('student_id')->flip();

        $seenEmails = [];
        $seenUids = [];
        $out = [];
        foreach ($rows as $row) {
            $name = trim((string) self::cell($row, $mapping['name'] ?? null));
            $email = mb_strtolower(trim((string) self::cell($row, $mapping['email'] ?? null)));
            $uid = trim((string) self::cell($row, $mapping['university_id'] ?? null));
            $password = (string) self::cell($row, $mapping['password'] ?? null);
            $item = ['name' => $name, 'email' => $email, 'university_id' => $uid, 'password' => $password, 'status' => 'invalid', 'reason' => '', 'user_id' => null];

            if ($name === '') {
                $item['reason'] = 'الاسم مفقود';
            } elseif ($email === '') {
                $item['reason'] = 'البريد مفقود';
            } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $item['reason'] = 'البريد غير صالح';
            } elseif ($password !== '' && mb_strlen($password) < 8) {
                $item['reason'] = 'كلمة المرور أقل من 8 أحرف';
            } elseif (isset($seenEmails[$email])) {
                $item['status'] = 'duplicate';
                $item['reason'] = 'البريد مكرر في الملف';
            } else {
                $existing = $usersByEmail[$email] ?? null;
                if ($existing) {
                    if (! $existing->hasRole('student')) {
                        $item['reason'] = 'البريد يخص مستخدماً ليس طالباً';
                    } elseif ($existing->status !== 'active') {
                        $item['reason'] = 'حساب الطالب موقوف';
                    } elseif ($uid !== '' && $existing->university_id && $existing->university_id !== $uid) {
                        $item['reason'] = 'الرقم الجامعي لا يطابق الحساب الموجود';
                    } elseif (isset($enrolledIds[$existing->id])) {
                        $item['status'] = 'already_enrolled';
                        $item['reason'] = 'مسجل في الشعبة مسبقاً';
                        $item['user_id'] = $existing->id;
                    } else {
                        $item['status'] = 'existing';
                        $item['user_id'] = $existing->id;
                    }
                } elseif ($uid !== '' && isset($usersByUid[$uid])) {
                    // تعارض مع حساب آخر في قاعدة البيانات — أولى بالذكر من تكراره في الملف
                    $item['reason'] = 'الرقم الجامعي مستخدم لحساب آخر';
                } elseif ($uid !== '' && isset($seenUids[$uid]) && $seenUids[$uid] !== $email) {
                    $item['reason'] = 'الرقم الجامعي مكرر في الملف';
                } else {
                    $item['status'] = 'new';
                }
            }

            $seenEmails[$email] = true;
            if ($uid !== '') {
                $seenUids[$uid] = $email;
            }
            $out[] = $item;
        }
        return $out;
    }

    protected static function cell(array $row, ?int $index): mixed
    {
        if ($index === null) {
            return '';
        }
        return $row[$index] ?? '';
    }

    /**
     * تنفيذ الاستيراد: معاملة مستقلة لكل صف (فشل صف لا يلغي باقي الملف).
     * يعيد ['created','enrolled','already_enrolled','skipped','results']
     * حيث results هي الصفوف المصنفة بعد التنفيذ مع الحالة النهائية.
     */
    public static function importRows(array $classified, CourseSection $section): array
    {
        $section->loadMissing('course.department');
        $department = $section->course?->department;
        $collegeId = $department?->college_id;
        $departmentId = $department?->id;

        $remaining = max(0, (int) $section->capacity - (int) $section->enrollments()->where('status', 'active')->count());
        $studentRole = Role::where('slug', 'student')->first();

        $summary = ['created' => 0, 'enrolled' => 0, 'already_enrolled' => 0, 'skipped' => 0, 'results' => []];
        foreach ($classified as $item) {
            $final = $item;
            if (in_array($item['status'], ['invalid', 'duplicate'], true)) {
                $final['status'] = 'skipped';
                $summary['skipped']++;
                $summary['results'][] = $final;
                continue;
            }
            if ($item['status'] === 'already_enrolled') {
                $summary['already_enrolled']++;
                $summary['results'][] = $final;
                continue;
            }
            if ($remaining <= 0) {
                $final['status'] = 'skipped';
                $final['reason'] = 'الشعبة ممتلئة (وصلت إلى سعتها)';
                $summary['skipped']++;
                $summary['results'][] = $final;
                continue;
            }
            DB::transaction(function () use ($item, $section, $studentRole, $collegeId, $departmentId, &$final, &$summary, &$remaining) {
                if ($item['status'] === 'new') {
                    $user = User::create([
                        'name' => $item['name'],
                        'email' => $item['email'],
                        'password' => Hash::make($item['password'] !== '' ? $item['password'] : self::DEFAULT_PASSWORD),
                        'university_id' => $item['university_id'] !== '' ? $item['university_id'] : null,
                        'college_id' => $collegeId,
                        'department_id' => $departmentId,
                        'status' => 'active',
                    ]);
                    if ($studentRole) {
                        $user->roles()->attach($studentRole);
                    }
                    $final['user_id'] = $user->id;
                    $summary['created']++;
                } else {
                    $user = User::findOrFail($item['user_id']);
                    // إن كان الرقم الجامعي فارغاً في الحساب والملف يزوده (وغير مستخدم) — حدّثه
                    if (! $user->university_id && $item['university_id'] !== ''
                        && ! User::where('university_id', $item['university_id'])->exists()) {
                        $user->update(['university_id' => $item['university_id']]);
                    }
                    $summary['enrolled']++;
                }
                Enrollment::firstOrCreate(
                    ['course_section_id' => $section->id, 'student_id' => $final['user_id']],
                    ['status' => 'active', 'enrolled_at' => now()]
                );
                $remaining--;
            });
            $summary['results'][] = $final;
        }
        return $summary;
    }
}
