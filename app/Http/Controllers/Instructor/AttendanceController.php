<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CourseSection;
use App\Support\AttendanceStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    // صفحة تسجيل الحضور لشعبة: اختيار محاضرة (أو تاريخ) + حالة كل طالب
    public function show(Request $request, CourseSection $section)
    {
        $this->authorize('manage', $section);
        $section->load([
            'course', 'semester',
            'lectures' => fn ($q) => $q->where('status', 'published')->orderByRaw('week_number IS NULL')->orderBy('week_number')->orderBy('order'),
            'enrollments.student',
        ]);
        $lectures = $section->lectures;
        $lecture = null;
        if ($request->query('lecture_id')) {
            $lecture = $lectures->firstWhere('id', (int) $request->query('lecture_id'));
        }

        if ($lecture) {
            $existing = Attendance::where('lecture_id', $lecture->id)->pluck('status', 'student_id');
            $first = Attendance::where('lecture_id', $lecture->id)->first();
            $date = $request->query('date')
                ?? ($first?->date?->format('Y-m-d') ?? $lecture->published_at?->format('Y-m-d') ?? today()->format('Y-m-d'));
        } else {
            $date = $request->query('date', today()->format('Y-m-d'));
            $existing = Attendance::where('section_id', $section->id)->whereNull('lecture_id')
                ->whereDate('date', $date)->pluck('status', 'student_id');
        }

        $stats = AttendanceStats::sectionData($section->id);

        // سجل الجلسات السابقة مع عدد كل حالة
        $allRows = Attendance::where('section_id', $section->id)->get();
        $history = [];
        foreach ($allRows as $row) {
            $d = $row->date->format('Y-m-d');
            $key = AttendanceStats::sessionKey($row->lecture_id, $d);
            $history[$key]['key'] = $key;
            $history[$key]['lecture_id'] = $row->lecture_id;
            $history[$key]['date'] = $d;
            $history[$key]['counts'][$row->status] = ($history[$key]['counts'][$row->status] ?? 0) + 1;
        }
        $labels = collect($stats['sessions'])->keyBy('key');
        $sessionHistory = collect($history)->map(function ($h) use ($labels) {
            $h['label'] = $labels[$h['key']]['label'] ?? ('جلسة '.$h['date']);
            return $h;
        })->sortByDesc('date')->values()->all();

        return view('instructor.attendance', compact('section', 'lectures', 'lecture', 'date', 'existing', 'stats', 'sessionHistory'));
    }

    // حفظ حضور جلسة (محاضرة أو تاريخ): إنشاء أو تحديث لكل طالب
    public function store(Request $request, CourseSection $section)
    {
        $this->authorize('manage', $section);
        $data = $request->validate([
            'lecture_id' => 'nullable|exists:lectures,id',
            'date' => 'required|date',
            'status' => 'required|array',
            'status.*' => 'required|in:present,absent,late,excused',
        ]);

        $lecture = null;
        if (! empty($data['lecture_id'])) {
            $lecture = $section->lectures()->where('status', 'published')->findOrFail($data['lecture_id']);
        }

        $enrolledIds = $section->enrollments()->where('status', 'active')->pluck('student_id')->all();
        foreach (array_keys($data['status']) as $studentId) {
            abort_unless(in_array((int) $studentId, $enrolledIds, true), 403, 'طالب غير مسجل في الشعبة.');
        }

        DB::transaction(function () use ($section, $lecture, $data) {
            foreach ($data['status'] as $studentId => $status) {
                if ($lecture) {
                    Attendance::updateOrCreate(
                        ['lecture_id' => $lecture->id, 'student_id' => (int) $studentId],
                        ['section_id' => $section->id, 'status' => $status, 'marked_by' => auth()->id(), 'date' => $data['date']]
                    );
                } else {
                    // فرع التاريخ فقط (بلا محاضرة): البحث بـ whereDate لأن قيم التاريخ
                    // تُخزَّن بصيغة «Y-m-d H:i:s» (مثلاً 2026-12-07 00:00:00) فلا تطابقها
                    // مقارنة المساواة مع «2026-12-07» على SQLite/MySQL، فكان الحفظ
                    // يكرر الصفوف بدل تحديثها. البحث أولاً ثم تحديث أو إنشاء.
                    $existing = Attendance::where('section_id', $section->id)
                        ->where('student_id', (int) $studentId)
                        ->whereNull('lecture_id')
                        ->whereDate('date', $data['date'])
                        ->first();
                    if ($existing) {
                        $existing->update(['status' => $status, 'marked_by' => auth()->id()]);
                    } else {
                        Attendance::create([
                            'section_id' => $section->id, 'student_id' => (int) $studentId,
                            'date' => $data['date'], 'lecture_id' => null,
                            'status' => $status, 'marked_by' => auth()->id(),
                        ]);
                    }
                }
            }
        });

        return redirect()->route('instructor.attendance.show', $section)->with('success', 'تم حفظ الحضور بنجاح.');
    }
}
