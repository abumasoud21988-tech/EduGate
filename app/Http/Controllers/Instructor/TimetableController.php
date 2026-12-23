<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\CourseSection;
use App\Models\TimetableSlot;
use App\Support\Timetable;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    // إدارة جدول شعبة: قائمة الحصص + نموذج إضافة
    public function show(CourseSection $section)
    {
        $this->authorize('manage', $section);
        $section->load('course', 'semester', 'instructor');
        $slots = Timetable::sectionSlots($section);
        $grid = Timetable::buildGrid($slots);

        return view('timetable.manage', compact('section', 'slots', 'grid'));
    }

    public function store(Request $request, CourseSection $section)
    {
        $this->authorize('manage', $section);
        $data = $this->validateSlot($request, $section);

        $conflict = Timetable::sectionOverlap($section->id, $data['day_of_week'], $data['start_time'], $data['end_time']);
        if ($conflict) {
            return back()->withInput()->withErrors([
                'start_time' => 'تتعارض هذه الحصة مع حصة موجودة في نفس الشعبة بنفس اليوم (' . $conflict->dayName() . ' ' . $conflict->timeRange() . ').',
            ]);
        }

        $slot = TimetableSlot::create($data + [
            'section_id' => $section->id,
            'instructor_id' => $section->instructor_id,
        ]);

        return redirect()->route('instructor.timetable.show', $section)
            ->with('success', 'تمت إضافة الحصة إلى الجدول.')
            ->with('timetable_warning', $this->conflictWarning($slot));
    }

    public function edit(CourseSection $section, TimetableSlot $slot)
    {
        $this->authorize('manage', $section);
        abort_unless($slot->section_id === $section->id, 404);
        $section->load('course', 'semester', 'instructor');
        $slots = Timetable::sectionSlots($section);
        $grid = Timetable::buildGrid($slots);

        return view('timetable.manage', compact('section', 'slots', 'grid', 'slot'));
    }

    public function update(Request $request, CourseSection $section, TimetableSlot $slot)
    {
        $this->authorize('manage', $section);
        abort_unless($slot->section_id === $section->id, 404);
        $data = $this->validateSlot($request, $section);

        $conflict = Timetable::sectionOverlap($section->id, $data['day_of_week'], $data['start_time'], $data['end_time'], $slot->id);
        if ($conflict) {
            return back()->withInput()->withErrors([
                'start_time' => 'تتعارض هذه الحصة مع حصة موجودة في نفس الشعبة بنفس اليوم (' . $conflict->dayName() . ' ' . $conflict->timeRange() . ').',
            ]);
        }

        $slot->update($data + ['instructor_id' => $section->instructor_id]);

        return redirect()->route('instructor.timetable.show', $section)
            ->with('success', 'تم تحديث الحصة بنجاح.')
            ->with('timetable_warning', $this->conflictWarning($slot));
    }

    public function destroy(CourseSection $section, TimetableSlot $slot)
    {
        $this->authorize('manage', $section);
        abort_unless($slot->section_id === $section->id, 404);
        $slot->delete();

        return redirect()->route('instructor.timetable.show', $section)->with('success', 'تم حذف الحصة من الجدول.');
    }

    private function validateSlot(Request $request, CourseSection $section): array
    {
        return $request->validate([
            'day_of_week' => 'required|integer|min:0|max:6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:100',
            'title' => 'nullable|string|max:200',
        ], [
            'end_time.after' => 'وقت النهاية يجب أن يكون بعد وقت البداية.',
        ]);
    }

    // تحذير (لا منع) عند تعارض الحصة مع حصة أخرى لنفس الدكتور في شعبة مختلفة
    private function conflictWarning(TimetableSlot $slot): ?string
    {
        if (! $slot->instructor_id) {
            return null;
        }
        $conflicts = Timetable::instructorConflicts(
            $slot->instructor_id, $slot->day_of_week, $slot->start_time, $slot->end_time, $slot->id, $slot->section_id
        );
        if ($conflicts->isEmpty()) {
            return null;
        }
        $parts = $conflicts->map(fn ($c) => ($c->section?->course?->name ?? 'شعبة') . ' (' . $c->dayName() . ' ' . $c->timeRange() . ')')->all();
        return 'تنبيه: لديك حصة متداخلة في شعبة أخرى بنفس اليوم والوقت: ' . implode('، ', $parts) . '.';
    }
}
