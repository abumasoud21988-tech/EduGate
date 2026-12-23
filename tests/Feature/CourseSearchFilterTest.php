<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * التطبيق العملي 8 — بحث وفلترة ديناميكية للمساقات:
 * بحث متعدد الحقول، فلترة قسم/حالة/ساعات/تاريخ، ترتيب،
 * Pagination تحفظ الفلاتر، وبحث لحظي AJAX يرجع الجدول فقط.
 */
class CourseSearchFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $deptA;

    private int $deptB;

    protected function setUp(): void
    {
        parent::setUp();
        $role = Role::create(['name' => 'admin', 'slug' => 'admin']);
        $this->admin = User::create(['name' => 'مدير', 'email' => 'admin@test.edu', 'password' => 'password123', 'status' => 'active']);
        $this->admin->roles()->attach($role);

        $collegeId = DB::table('colleges')->insertGetId(['name' => 'هندسة', 'code' => 'ENG', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $this->deptA = DB::table('departments')->insertGetId(['college_id' => $collegeId, 'name' => 'حاسوب', 'code' => 'CS', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $this->deptB = DB::table('departments')->insertGetId(['college_id' => $collegeId, 'name' => 'كهرباء', 'code' => 'EE', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        Course::create(['course_code' => 'CS101', 'name' => 'مقدمة برمجة', 'description' => 'أساسيات الخوارزميات', 'credit_hours' => 3, 'department_id' => $this->deptA, 'status' => 'active']);
        Course::create(['course_code' => 'CS201', 'name' => 'قواعد بيانات', 'description' => 'SQL وتصميم', 'credit_hours' => 4, 'department_id' => $this->deptA, 'status' => 'inactive']);
        Course::create(['course_code' => 'EE101', 'name' => 'دوائر كهربائية', 'description' => 'برمجة المتحكمات', 'credit_hours' => 2, 'department_id' => $this->deptB, 'status' => 'active']);
    }

    public function test_search_matches_name_code_and_description(): void
    {
        // «برمجة» في اسم الأول ووصف الثالث، وليست في الثاني
        $names = Course::filter(['q' => 'برمجة'])->pluck('course_code')->all();
        $this->assertEqualsCanonicalizing(['CS101', 'EE101'], $names);

        $this->assertSame(['CS201'], Course::filter(['q' => 'CS201'])->pluck('course_code')->all());
        // % ليست Wildcard من المستخدم
        $this->assertSame(0, Course::filter(['q' => '%'])->count());
    }

    public function test_combined_filters_department_status_and_hours_range(): void
    {
        $result = Course::filter([
            'department_id' => $this->deptA, 'status' => 'active',
            'hours_from' => 3, 'hours_to' => 3,
        ])->pluck('course_code')->all();
        $this->assertSame(['CS101'], $result);

        $this->assertSame(2, Course::filter(['hours_from' => 3])->count());
        $this->assertSame(0, Course::filter(['date_from' => now()->addDay()->toDateString()])->count());
        $this->assertSame(3, Course::filter(['date_from' => now()->subDay()->toDateString(), 'date_to' => now()->toDateString()])->count());
    }

    public function test_sorting_options(): void
    {
        $this->assertSame('EE101', Course::filter(['sort' => 'latest'])->first()->course_code);
        $this->assertSame('CS101', Course::filter(['sort' => 'oldest'])->first()->course_code);
        $this->assertSame('CS101', Course::filter(['sort' => 'code'])->first()->course_code);
        // قيمة ترتيب غير مسموحة تسقط للأحدث ولا تصل SQL كاسم عمود
        $this->assertSame('EE101', Course::filter(['sort' => 'name; DROP'])->first()->course_code);
    }

    public function test_index_page_and_ajax_partial_with_filters_preserved_in_pagination(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            Course::create(['course_code' => 'CS3'.str_pad($i, 2, '0', STR_PAD_LEFT), 'name' => 'مساق برمجة '.$i, 'credit_hours' => 3, 'department_id' => $this->deptA, 'status' => 'active']);
        }

        $response = $this->actingAs($this->admin)
            ->get(route('admin.courses.index', ['q' => 'برمجة', 'status' => 'active']))
            ->assertOk()->assertSee('مساق برمجة')->assertDontSee('قواعد بيانات');
        // روابط الصفحات تحفظ الفلاتر (withQueryString)
        $response->assertSee('q=', false)->assertSee('status=active', false)->assertSee('page=2', false);

        // بحث لحظي AJAX: جدول النتائج فقط بلا هيكل الصفحة
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get(route('admin.courses.index', ['q' => 'دوائر']))
            ->assertOk()->assertSee('دوائر كهربائية')->assertDontSee('مقدمة برمجة');
    }
}
