<?php

namespace App\Support;

use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\User;

/**
 * كشف العلامات (السجل الأكاديمي): تجميع المجاميع الموزونة من سجل الدرجات
 * حسب الفصل الدراسي، وحساب معدل الفصل والمعدل التراكمي.
 *
 * قواعد الحساب (نفس سلم سجل الدرجات، لا إعادة حساب مختلفة):
 * - المجموع الموزون والتقدير ونقاط GPA لكل شعبة تُؤخذ من App\Support\Gradebook.
 * - معدل الفصل = Σ(نقاط GPA × الساعات المعتمدة) ÷ Σ(الساعات) للشعب المُصحَّحة فقط.
 * - المعدل التراكمي = نفس المعادلة على كل الشعب المُصحَّحة في كل الفصول.
 * - الشعب بلا درجات مصححة بعد تُعرض في قائمة «قيد الدراسة» ولا تدخل في أي معدل
 *   (لا تُصفَّر)، والساعات المكتسبة تُحسب للشعب المُصحَّحة فقط.
 */
class Transcript
{
    /** كشف علامات طالب كاملاً: فصول + معدل تراكمي. */
    public static function forStudent(User $student): array
    {
        $student->loadMissing(['college', 'department']);

        $enrollments = Enrollment::where('student_id', $student->id)
            ->where('status', 'active')
            ->with(['section.course', 'section.semester.academicYear'])
            ->get();

        $bySemester = [];
        foreach ($enrollments as $enr) {
            $section = $enr->section;
            if (! $section || ! $section->course) {
                continue;
            }
            $semester = $section->semester;
            $semKey = $semester ? $semester->id : 0;
            if (! isset($bySemester[$semKey])) {
                $bySemester[$semKey] = [
                    'semester' => $semester,
                    'year' => $semester?->academicYear,
                    'rows' => [],
                    'inProgress' => [],
                ];
            }
            $gb = Gradebook::studentSectionData($section->id, $student->id);
            $row = $gb['row'] ?? null;
            $hours = (int) ($section->course->credit_hours ?? 0);
            $item = [
                'section' => $section,
                'course' => $section->course,
                'hours' => $hours,
                'weighted' => $row['weighted'] ?? null,
                'letter' => $row['letter'] ?? null,
                'gpa' => $row['gpa'] ?? null,
                'complete' => (bool) ($row['complete'] ?? false),
                'pending' => (int) ($row['pending'] ?? 0),
            ];
            if ($item['weighted'] !== null && $item['gpa'] !== null) {
                $bySemester[$semKey]['rows'][] = $item;
            } else {
                $bySemester[$semKey]['inProgress'][] = $item;
            }
        }

        $semesters = array_values($bySemester);
        usort($semesters, function ($a, $b) {
            $aDate = $a['semester']?->start_date ?? $a['year']?->start_date;
            $bDate = $b['semester']?->start_date ?? $b['year']?->start_date;
            return strcmp((string) $aDate, (string) $bDate);
        });

        $totalPoints = 0.0;
        $totalHours = 0;
        $gradedCount = 0;
        $inProgressCount = 0;
        foreach ($semesters as &$sem) {
            $points = 0.0;
            $hours = 0;
            foreach ($sem['rows'] as $r) {
                $points += $r['gpa'] * $r['hours'];
                $hours += $r['hours'];
                $gradedCount++;
            }
            $sem['gpa'] = $hours > 0 ? round($points / $hours, 2) : null;
            $sem['credits'] = $hours;
            $totalPoints += $points;
            $totalHours += $hours;
            $inProgressCount += count($sem['inProgress']);
        }
        unset($sem);

        return [
            'student' => $student,
            'semesters' => $semesters,
            'cumulativeGpa' => $totalHours > 0 ? round($totalPoints / $totalHours, 2) : null,
            'totalCredits' => $totalHours,
            'gradedCount' => $gradedCount,
            'inProgressCount' => $inProgressCount,
            'issuedAt' => now(),
        ];
    }

    /** نظرة عامة لكل الطلاب: الساعات المكتسبة + المعدل التراكمي (لصفحة تقارير الأدمن). */
    public static function overview(): array
    {
        $perStudent = [];
        $sections = CourseSection::with(['course'])->get();
        foreach ($sections as $section) {
            if (! $section->course) {
                continue;
            }
            $hours = (int) ($section->course->credit_hours ?? 0);
            foreach (Gradebook::sectionData($section->id)['students'] as $row) {
                if ($row['weighted'] === null || $row['gpa'] === null) {
                    continue;
                }
                $id = $row['user']->id;
                if (! isset($perStudent[$id])) {
                    $perStudent[$id] = ['user' => $row['user'], 'credits' => 0, 'points' => 0.0, 'gradedSections' => 0];
                }
                $perStudent[$id]['credits'] += $hours;
                $perStudent[$id]['points'] += $row['gpa'] * $hours;
                $perStudent[$id]['gradedSections']++;
            }
        }
        $out = [];
        foreach ($perStudent as $entry) {
            $out[] = [
                'user' => $entry['user'],
                'credits' => $entry['credits'],
                'gpa' => $entry['credits'] > 0 ? round($entry['points'] / $entry['credits'], 2) : null,
                'gradedSections' => $entry['gradedSections'],
            ];
        }
        usort($out, fn ($a, $b) => ($b['gpa'] ?? -1) <=> ($a['gpa'] ?? -1));
        return $out;
    }
}
