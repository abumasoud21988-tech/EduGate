<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lecture;
use App\Models\LectureProgress;
use Illuminate\Http\Request;

class LectureProgressController extends Controller
{
    // حفظ موضع المشاهدة (last_position_seconds) ونسبة التقدم
    public function update(Request $request, Lecture $lecture)
    {
        $this->authorize('view', $lecture);
        $data = $request->validate([
            'last_position_seconds' => 'required|integer|min:0',
            'duration_seconds' => 'nullable|integer|min:0',
        ]);
        $percent = 0;
        if (! empty($data['duration_seconds']) && $data['duration_seconds'] > 0) {
            $percent = min(100, round($data['last_position_seconds'] / $data['duration_seconds'] * 100, 2));
        }
        $progress = LectureProgress::updateOrCreate(
            ['lecture_id' => $lecture->id, 'student_id' => auth()->id()],
            [
                'last_position_seconds' => $data['last_position_seconds'],
                'progress_percent' => $percent,
                'completed_at' => $percent >= 90 ? now() : null,
            ]
        );
        return response()->json(['ok' => true, 'progress_percent' => $progress->progress_percent]);
    }
}
