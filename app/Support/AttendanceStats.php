<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Lecture;

/**
 * حسابات الحضور والغياب.
 *
 * قاعدة نسبة الحضور: (حاضر + متأخر) ÷ (عدد الجلسات − المعذور) × 100
 * — المتأخر يُحتسب حضوراً، والغائب لا يُحتسب، والمعذور يُستثنى من المقام.
 * الجلسة هي محاضرة مُسجَّل لها حضور، أو تاريخ مُسجَّل بدونه محاضرة.
 */
class AttendanceStats
{
    public static function sessionKey(?int $lectureId, string $date): string
    {
        return $lectureId ? 'L'.$lectureId : 'D'.$date;
    }

    /**
     * كل بيانات الحضور لشعبة: الجلسات + إحصائية كل طالب مسجل + متوسط الشعبة.
     * استعلامان فقط (صفوف الحضور + التسجيلات) مهما كان عدد الطلاب.
     */
    public static function sectionData(int $sectionId): array
    {
        $rows = Attendance::where('section_id', $sectionId)->get();
        $enrolledIds = Enrollment::where('course_section_id', $sectionId)
            ->where('status', 'active')->pluck('student_id')->all();
        $lectureTitles = Lecture::whereIn('id', $rows->whereNotNull('lecture_id')->pluck('lecture_id')->unique())
            ->pluck('title', 'id')->all();

        return self::compute($rows, $enrolledIds, $lectureTitles);
    }

    /**
     * ملخص سريع لعدة شعب (جلسات + متوسط) باستعلامين فقط.
     * @return array [section_id => ['sessions' => int, 'average' => ?float]]
     */
    public static function statsForSections(array $sectionIds): array
    {
        if (! $sectionIds) {
            return [];
        }
        $rows = Attendance::whereIn('section_id', $sectionIds)->get()->groupBy('section_id');
        $enrollments = Enrollment::whereIn('course_section_id', $sectionIds)
            ->where('status', 'active')->get()->groupBy('course_section_id');
        $lectureTitles = Lecture::whereIn('id', $rows->flatten()->whereNotNull('lecture_id')->pluck('lecture_id')->unique())
            ->pluck('title', 'id')->all();

        $out = [];
        foreach ($sectionIds as $sid) {
            $data = self::compute($rows->get($sid, collect()), $enrollments->get($sid, collect())->pluck('student_id')->all(), $lectureTitles);
            $out[$sid] = ['sessions' => $data['sessionsCount'], 'average' => $data['average']];
        }
        return $out;
    }

    /** إحصائية طالب واحد في شعبة. */
    public static function studentStats(int $sectionId, int $studentId): array
    {
        $data = self::sectionData($sectionId);
        return $data['students'][$studentId] ?? self::emptyStats($data['sessionsCount']);
    }

    /** متوسط نسبة الحضور في الشعبة (متوسط نسب الطلاب الذين لهم مقام > 0). */
    public static function sectionAverage(int $sectionId): ?float
    {
        return self::sectionData($sectionId)['average'];
    }

    private static function compute($rows, array $enrolledIds, array $lectureTitles): array
    {
        // الجلسات: مفتاح فريد لكل محاضرة أو تاريخ
        $sessions = [];
        foreach ($rows as $row) {
            $date = $row->date instanceof \DateTimeInterface ? $row->date->format('Y-m-d') : (string) $row->date;
            $key = self::sessionKey($row->lecture_id, $date);
            if (! isset($sessions[$key])) {
                $sessions[$key] = [
                    'key' => $key,
                    'lecture_id' => $row->lecture_id,
                    'date' => $date,
                    'label' => $row->lecture_id ? ($lectureTitles[$row->lecture_id] ?? 'محاضرة') : 'جلسة '.$date,
                ];
            }
        }
        usort($sessions, fn ($a, $b) => strcmp($a['date'], $b['date']) ?: strcmp($a['key'], $b['key']));
        $sessionsCount = count($sessions);

        // عدد كل حالة لكل طالب — مع إزالة التكرار الدفاعية: صف واحد لكل (طالب، جلسة)،
        // فحتى لو تكرر صف في قاعدة البيانات (حفظ مكرر قديم) لا تتجاوز النسبة 100% أبداً.
        $counts = [];
        $seen = [];
        foreach ($rows as $row) {
            $date = $row->date instanceof \DateTimeInterface ? $row->date->format('Y-m-d') : (string) $row->date;
            $dedupeKey = $row->student_id.'|'.self::sessionKey($row->lecture_id, $date);
            if (isset($seen[$dedupeKey])) {
                continue;
            }
            $seen[$dedupeKey] = true;
            $counts[$row->student_id][$row->status] = ($counts[$row->student_id][$row->status] ?? 0) + 1;
        }

        $students = [];
        $sum = 0;
        $withDenominator = 0;
        foreach ($enrolledIds as $sid) {
            $c = $counts[$sid] ?? [];
            $st = self::buildStats($sessionsCount, $c);
            $students[$sid] = $st;
            if ($st['percentage'] !== null) {
                $sum += $st['percentage'];
                $withDenominator++;
            }
        }

        return [
            'sessions' => $sessions,
            'sessionsCount' => $sessionsCount,
            'students' => $students,
            'average' => $withDenominator > 0 ? round($sum / $withDenominator, 1) : null,
        ];
    }

    private static function buildStats(int $sessionsCount, array $counts): array
    {
        $present = $counts['present'] ?? 0;
        $late = $counts['late'] ?? 0;
        $absent = $counts['absent'] ?? 0;
        $excused = $counts['excused'] ?? 0;
        $denominator = $sessionsCount - $excused;
        $attended = $present + $late;
        return [
            'sessions' => $sessionsCount,
            'present' => $present,
            'late' => $late,
            'absent' => $absent,
            'excused' => $excused,
            'attended' => $attended,
            'denominator' => $denominator,
            // حزام أمان أخير: النسبة لا تتجاوز 100% مهما كانت البيانات
            'percentage' => $denominator > 0 ? min(100.0, round($attended / $denominator * 100, 1)) : null,
        ];
    }

    private static function emptyStats(int $sessionsCount): array
    {
        return self::buildStats($sessionsCount, []);
    }
}
