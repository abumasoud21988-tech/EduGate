<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\CourseSection;
use App\Support\CalendarFeed;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    /** صفحة التقويم: شبكة الشهر + تفاصيل يوم + الأحداث القادمة + نماذج الإضافة */
    public function index(Request $request)
    {
        $user = auth()->user();

        $monthParam = $request->query('m');
        $month = $monthParam && preg_match('/^\d{4}-\d{2}$/', $monthParam)
            ? Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth()
            : now()->startOfMonth();

        // شبكة الشهر: تبدأ من السبت السابق لأول الشهر وتنتهي بالجمعة التالية لآخره
        $gridStart = $month->copy()->startOfWeek(Carbon::SATURDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::FRIDAY);
        $weeks = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $week[] = $cursor->copy();
                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        $events = CalendarFeed::forUser($user, $gridStart->copy()->startOfDay(), $gridEnd->copy()->endOfDay());
        $byDay = $events->groupBy(fn ($e) => $e['start']->format('Y-m-d'));

        $dayParam = $request->query('day');
        $selectedDay = null;
        if ($dayParam && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dayParam)) {
            try {
                $selectedDay = Carbon::createFromFormat('Y-m-d', $dayParam);
            } catch (\Exception $e) {
                $selectedDay = null;
            }
        }

        $upcoming = CalendarFeed::upcomingFor($user, 14, 10);

        // شعب الدكتور (لإضافة أحداث شعب) + الشعبة المختارة مسبقاً من صفحة الشعبة
        $mySections = $user->hasRole('instructor')
            ? $user->taughtSections()->with('course')->orderBy('id')->get()
            : collect();
        $preselectedSection = null;
        if ($request->query('section') && $user->hasRole('instructor')) {
            $preselectedSection = $mySections->firstWhere('id', (int) $request->query('section'));
        }

        return view('calendar.index', compact(
            'month', 'weeks', 'byDay', 'selectedDay', 'upcoming', 'mySections', 'preselectedSection'
        ));
    }

    /** إضافة حدث شخصي (أي مستخدم مسجل) */
    public function storePersonal(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|min:3|max:200',
            'description' => 'nullable|string|max:5000',
            'start_at' => 'required|date',
            'end_at' => 'nullable|date|after:start_at',
        ]);
        CalendarEvent::create([
            'user_id' => auth()->id(),
            'section_id' => null,
            'type' => 'personal',
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'] ?? null,
        ]);
        return redirect()->route('calendar.index', ['m' => Carbon::parse($data['start_at'])->format('Y-m')])
            ->with('success', 'تمت إضافة الحدث الشخصي.');
    }

    /** إضافة حدث لشعبة (دكتور الشعبة فقط) */
    public function storeSection(Request $request)
    {
        $data = $request->validate([
            'section_id' => 'required|exists:course_sections,id',
            'type' => 'required|in:announcement,lecture',
            'title' => 'required|string|min:3|max:200',
            'description' => 'nullable|string|max:5000',
            'start_at' => 'required|date',
            'end_at' => 'nullable|date|after:start_at',
        ]);
        $section = CourseSection::findOrFail($data['section_id']);
        $this->authorize('manage', $section);
        CalendarEvent::create([
            'user_id' => auth()->id(),
            'section_id' => $section->id,
            'type' => $data['type'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'] ?? null,
        ]);
        return redirect()->route('calendar.index', ['m' => Carbon::parse($data['start_at'])->format('Y-m')])
            ->with('success', 'تمت إضافة حدث الشعبة.');
    }

    /** صفحة تعديل حدث (شخصي: مالكه فقط — حدث شعبة: دكتور الشعبة فقط) */
    public function edit(CalendarEvent $event)
    {
        $this->authorizeEvent($event);
        return view('calendar.edit', compact('event'));
    }

    public function update(Request $request, CalendarEvent $event)
    {
        $this->authorizeEvent($event);
        $data = $request->validate([
            'title' => 'required|string|min:3|max:200',
            'description' => 'nullable|string|max:5000',
            'start_at' => 'required|date',
            'end_at' => 'nullable|date|after:start_at',
        ]);
        $event->update($data);
        return redirect()->route('calendar.index', ['m' => Carbon::parse($data['start_at'])->format('Y-m')])
            ->with('success', 'تم تعديل الحدث.');
    }

    public function destroy(CalendarEvent $event)
    {
        $this->authorizeEvent($event);
        $event->delete();
        return redirect()->route('calendar.index')->with('success', 'تم حذف الحدث.');
    }

    /** صلاحية التعديل/الحذف: مالك الحدث الشخصي، أو دكتور شعبة حدث الشعبة */
    protected function authorizeEvent(CalendarEvent $event): void
    {
        $user = auth()->user();
        if ($event->isPersonal()) {
            abort_unless($event->user_id === $user->id, 403);
            return;
        }
        $this->authorize('manage', $event->section);
    }
}
