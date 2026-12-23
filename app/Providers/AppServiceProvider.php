<?php

namespace App\Providers;

use App\Models\CourseSection;
use App\Models\Exam;
use App\Models\Lecture;
use App\Models\Semester;
use App\Policies\CourseSectionPolicy;
use App\Policies\ExamPolicy;
use App\Policies\LecturePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // الأوقات النسبية (diffForHumans) بالعربية في كل مكان (المنتدى، الرسائل…)
        Carbon::setLocale('ar');

        Gate::policy(CourseSection::class, CourseSectionPolicy::class);
        Gate::policy(Exam::class, ExamPolicy::class);
        Gate::policy(Lecture::class, LecturePolicy::class);

        Gate::define('view-section', fn ($user, CourseSection $s) => (new CourseSectionPolicy)->view($user, $s));

        // الفصل الدراسي النشط يظهر شارةً في لوحات التحكم الأربع
        View::composer(['admin.dashboard', 'supervisor.dashboard', 'instructor.dashboard', 'student.dashboard'], function ($view) {
            $view->with('activeSemester', Semester::active());
        });
    }
}
