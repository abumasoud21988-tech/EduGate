<?php

namespace App\Http\Controllers;

use App\Models\CourseSection;
use App\Models\TimetableSlot;
use App\Support\SupervisorScope;
use App\Support\Timetable;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    // الجدول الأسبوعي — شبكة موحدة حسب دور المستخدم
    public function index(Request $request)
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            $sectionsQuery = CourseSection::query();
            $scopeLabel = 'كل الشعب';
        } elseif ($user->hasRole('supervisor')) {
            $sectionsQuery = SupervisorScope::sectionsQuery($user);
            $scopeLabel = 'شعب كليتك';
        } elseif ($user->hasRole('instructor')) {
            $sectionsQuery = $user->taughtSections();
            $scopeLabel = 'شعبي الدراسية';
        } else {
            $sectionsQuery = $user->enrolledSections()->wherePivot('status', 'active');
            $scopeLabel = 'شعبي المسجلة';
        }

        $sections = $sectionsQuery->with('course', 'semester')->orderBy('id')->get();

        $selectedSection = null;
        if ($request->query('section')) {
            $selectedSection = $sections->firstWhere('id', (int) $request->query('section'));
            abort_unless($selectedSection, 403, 'الشعبة خارج نطاقك.');
        }

        $sectionIds = $selectedSection ? [$selectedSection->id] : $sections->pluck('id')->all();
        $slots = TimetableSlot::with('section.course', 'instructor')
            ->whereIn('section_id', $sectionIds)
            ->orderBy('day_of_week')->orderBy('start_time')->get();

        $grid = Timetable::buildGrid($slots);

        return view('timetable.index', compact('sections', 'selectedSection', 'slots', 'grid', 'scopeLabel'));
    }
}
