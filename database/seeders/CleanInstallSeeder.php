<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Role;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * نسخة نظيفة للعميل: بذرة تثبيت جديد بدون أي بيانات تجريبية.
 *
 * تُنشئ فقط الحد الأدنى لبدء العمل:
 * - الأدوار الأربعة (أدمن، مشرف أكاديمي، دكتور، طالب)
 * - السنة الدراسية النشطة 2026 / 2027 + الفصل الدراسي الأول نشطاً
 * - حساب أدمن واحد للعميل: admin@client.edu / password123 (يجب تغيير كلمة المرور فوراً)
 * - حساب مالك المنصة (عمر): omaratbash@gmail.com / password123 — الحساب الوحيد
 *   الذي لا يُحجب بانتهاء اشتراك المنصة، والوحيد الذي يحدد تاريخ انتهائه.
 *   اشتراك المنصة بلا انتهاء افتراضياً (لا يوجد صف في جدول settings).
 *
 * لا تُنشئ كليات ولا أقسام ولا مساقات ولا شعب ولا مستخدمين آخرين
 * ولا تسجيلات ولا محاضرات ولا واجبات ولا امتحانات ولا رسوم.
 *
 * الاستخدام: php artisan migrate --seed --seeder=CleanInstallSeeder
 */
class CleanInstallSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [];
        foreach ([
            'admin' => 'مدير النظام', 'supervisor' => 'المشرف الأكاديمي',
            'instructor' => 'الدكتور', 'student' => 'الطالب',
        ] as $slug => $name) {
            $roles[$slug] = Role::create(['name' => $name, 'slug' => $slug]);
        }

        $year = AcademicYear::create([
            'name' => '2026 / 2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'status' => 'active',
        ]);
        Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'الفصل الدراسي الأول',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'status' => 'active',
        ]);
        Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'الفصل الدراسي الثاني',
            'start_date' => '2027-02-01',
            'end_date' => '2027-06-30',
            'status' => 'planned',
        ]);

        $admin = User::create([
            'name' => 'مدير النظام',
            'email' => 'admin@client.edu',
            'password' => Hash::make('password123'),
            'university_id' => 'ADM001',
            'college_id' => null,
            'department_id' => null,
            'status' => 'active',
        ]);
        $admin->roles()->attach($roles['admin']);

        // حساب مالك المنصة (عمر) — يبقى على كل نسخة عميل، ولا يُعطى للعميل.
        $owner = User::create([
            'name' => 'مالك المنصة',
            'email' => 'omaratbash@gmail.com',
            'password' => Hash::make('password123'),
            'university_id' => 'OWNER001',
            'college_id' => null,
            'department_id' => null,
            'status' => 'active',
            'is_platform_owner' => true,
        ]);
        $owner->roles()->attach($roles['admin']);
    }
}
