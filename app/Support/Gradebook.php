<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\College;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\GradeCategory;

/**
 * سجل الدرجات: متوسطات التصنيفات + المجموع الموزون + التقدير والمعدل (GPA).
 *
 * قواعد الحساب:
 * - متوسط التصنيف = مجموع العلامات المصححة ÷ مجموع الدرجات القصوى × 100.
 * - تُحتسب فقط العناصر المصححة؛ غير المصححة تُستثنى وتُعدّ «قيد التصحيح».
 * - العناصر بلا تصنيف تُعرض منفصلة ولا تدخل في المجموع الموزون.
 * - المجموع الموزون = Σ(متوسط التصنيف × وزنه) ÷ Σ(أوزان التصنيفات التي لها درجات)
 *   أي أن التصنيفات التي لم تُصحَّح بعد لا تُصفّر الطالب، بل يُعاد توزيع وزنها،
 *   ويُوسَم المجموع بأنه «حتى الآن» لحين اكتمال كل التصنيفات.
 * - لا يُحسب المجموع الموزون إطلاقاً إن لم يكن مجموع أوزان التصنيفات = 100.
 */
class Gradebook
{
    /** سلم التقديرات على مقياس 4.0: [الحد الأدنى %, التقدير, نقاط GPA] */
    public const SCALE = [
        [90, 'A', 4.0],
        [85, 'B+', 3.5],
        [80, 'B', 3.0],
        [75, 'C+', 2.5],
        [70, 'C', 2.0],
        [65, 'D+', 1.5],
        [60, 'D', 1.0],
        [0, 'F', 0.0],
    ];

    public static function letterAndGpa(?float $percent): array
    {
        if ($percent === null) {
            return ['letter' => null, 'gpa' => null];
        }
        foreach (self::SCALE as [$min, $letter, $gpa]) {
            if ($percent >= $min) {
                return ['letter' => $letter, 'gpa' => $gpa];
            }
        }
        return ['letter' => 'F', 'gpa' => 0.0];
    }

    /** كل بيانات سجل درجات شعبة: التصنيفات + صف لكل طالب مسجل + متوسط الشعبة. */
    public static function sectionData(int $sectionId): array
    {
        $section = CourseSection::with(['course', 'semester', 'instructor'])->findOrFail($sectionId);
        $categories = GradeCategory::where('section_id', $sectionId)->orderBy('name')->get();
        $weightsSum = (float) $categories->sum('weight_percent');
        $weightsValid = abs($weightsSum - 100.0) < 0.01;

        $assignments = Assignment::where('course_section_id', $sectionId)->get();
        $exams = Exam::where('course_section_id', $sectionId)->get();

        // العناصر المصححة فقط (حالة graded وعلامة غير فارغة)
        $subs = AssignmentSubmission::whereIn('assignment_id', $assignments->pluck('id'))
            ->where('status', 'graded')->whereNotNull('score')->get()->groupBy('student_id');
        $attempts = ExamAttempt::whereIn('exam_id', $exams->pluck('id'))
            ->where('status', 'graded')->whereNotNull('score')->get()->groupBy('student_id');
        // قيد التصحيح: مُسلَّم ولم يُصحَّح بعد
        $pendingSubs = AssignmentSubmission::whereIn('assignment_id', $assignments->pluck('id'))
            ->where('status', 'submitted')->get()->groupBy('student_id');
        $pendingAttempts = ExamAttempt::whereIn('exam_id', $exams->pluck('id'))
            ->where('status', 'submitted')->get()->groupBy('student_id');

        $assignmentById = $assignments->keyBy('id');
        $examById = $exams->keyBy('id');

        $students = Enrollment::where('course_section_id', $sectionId)->where('status', 'active')
            ->with('student')->get()->map(fn ($e) => $e->student)->filter()->sortBy('name')->values();

        $rows = [];
        foreach ($students as $student) {
            $rows[] = self::buildStudentRow(
                $student, $categories, $assignmentById, $examById,
                $subs->get($student->id, collect()), $attempts->get($student->id, collect()),
                ($pendingSubs->get($student->id, collect())->count() + $pendingAttempts->get($student->id, collect())->count()),
                $weightsValid
            );
        }

        $withTotal = array_filter($rows, fn ($r) => $r['weighted'] !== null);
        $average = $withTotal ? round(array_sum(array_column($withTotal, 'weighted')) / count($withTotal), 1) : null;
        usort($withTotal, fn ($a, $b) => $b['weighted'] <=> $a['weighted']);

        return [
            'section' => $section,
            'categories' => $categories,
            'weightsSum' => $weightsSum,
            'weightsValid' => $weightsValid,
            'students' => $rows,
            'average' => $average,
            'top' => $withTotal[0] ?? null,
            'lowest' => $withTotal ? end($withTotal) : null,
            'gradedCount' => count($withTotal),
        ];
    }

    /** صف طالب واحد في شعبة (يُستخدم في عرض الطالب). */
    public static function studentSectionData(int $sectionId, int $studentId): ?array
    {
        $data = self::sectionData($sectionId);
        foreach ($data['students'] as $row) {
            if ($row['user']->id === $studentId) {
                return array_merge($data, ['row' => $row]);
            }
        }
        return null;
    }

    /** نظرة عامة لعدة شعب: متوسط كل شعبة + الأعلى والأدنى. */
    public static function sectionsOverview(array $sectionIds): array
    {
        $out = [];
        foreach ($sectionIds as $sid) {
            $data = self::sectionData((int) $sid);
            $out[$sid] = [
                'section' => $data['section'],
                'studentsCount' => count($data['students']),
                'gradedCount' => $data['gradedCount'],
                'average' => $data['average'],
                'top' => $data['top'],
                'lowest' => $data['lowest'],
                'weightsValid' => $data['weightsValid'],
            ];
        }
        return $out;
    }

    /** نظرة عامة للمعدلات حسب الكلية (لصفحة تقارير الأدمن). */
    public static function collegeOverview(): array
    {
        $out = [];
        foreach (College::orderBy('name')->get() as $college) {
            $sectionIds = CourseSection::whereHas('course.department', fn ($q) => $q->where('college_id', $college->id))
                ->pluck('id')->all();
            // تجميع حسب الطالب أولاً: طالب واحد في عدة شعب يُحسب مرة واحدة،
            // ومعدله التراكمي داخل الكلية = Σ(نقاط GPA × الساعات) ÷ Σ(الساعات)،
            // ومتوسط المجموع الموزون = متوسط مجاميع الطالب الموزونة بالساعات.
            $perStudent = [];
            foreach ($sectionIds as $sid) {
                $data = self::sectionData((int) $sid);
                $hours = (int) ($data['section']->course->credit_hours ?? 0);
                foreach ($data['students'] as $row) {
                    if ($row['weighted'] === null) {
                        continue;
                    }
                    $id = $row['user']->id;
                    if (! isset($perStudent[$id])) {
                        $perStudent[$id] = ['points' => 0.0, 'hours' => 0, 'weightedPoints' => 0.0, 'weightedHours' => 0];
                    }
                    $perStudent[$id]['points'] += ($row['gpa'] ?? 0) * $hours;
                    $perStudent[$id]['hours'] += $hours;
                    $perStudent[$id]['weightedPoints'] += $row['weighted'] * $hours;
                    $perStudent[$id]['weightedHours'] += $hours;
                }
            }
            $cumulativeGpas = [];
            $weightedAverages = [];
            foreach ($perStudent as $ps) {
                if ($ps['hours'] > 0) {
                    $cumulativeGpas[] = $ps['points'] / $ps['hours'];
                }
                if ($ps['weightedHours'] > 0) {
                    $weightedAverages[] = $ps['weightedPoints'] / $ps['weightedHours'];
                }
            }
            $out[] = [
                'college' => $college,
                'sectionsCount' => count($sectionIds),
                'studentsWithGrades' => count($perStudent),
                'average' => $weightedAverages ? round(array_sum($weightedAverages) / count($weightedAverages), 1) : null,
                'averageGpa' => $cumulativeGpas ? round(array_sum($cumulativeGpas) / count($cumulativeGpas), 2) : null,
            ];
        }
        return $out;
    }

    private static function buildStudentRow($student, $categories, $assignmentById, $examById, $mySubs, $myAttempts, int $pending, bool $weightsValid): array
    {
        $items = [];
        foreach ($mySubs as $sub) {
            $a = $assignmentById->get($sub->assignment_id);
            if (! $a) {
                continue;
            }
            $items[] = [
                'type' => 'assignment', 'title' => $a->title, 'score' => (float) $sub->score,
                'max' => (float) $a->max_score, 'category_id' => $a->grade_category_id,
                'category_name' => $a->grade_category_id ? ($categories->firstWhere('id', $a->grade_category_id)?->name ?? '—') : null,
                'date' => $sub->submitted_at, 'feedback' => $sub->feedback,
            ];
        }
        foreach ($myAttempts as $att) {
            $e = $examById->get($att->exam_id);
            if (! $e) {
                continue;
            }
            $items[] = [
                'type' => 'exam', 'title' => $e->title, 'score' => (float) $att->score,
                'max' => (float) $e->total_marks, 'category_id' => $e->grade_category_id,
                'category_name' => $e->grade_category_id ? ($categories->firstWhere('id', $e->grade_category_id)?->name ?? '—') : null,
                'date' => $att->submitted_at, 'feedback' => null,
            ];
        }

        $catAvg = [];
        foreach ($categories as $cat) {
            $catItems = array_filter($items, fn ($it) => (int) $it['category_id'] === (int) $cat->id);
            if (! $catItems) {
                $catAvg[$cat->id] = null;
                continue;
            }
            $catAvg[$cat->id] = round(array_sum(array_column($catItems, 'score')) / array_sum(array_column($catItems, 'max')) * 100, 1);
        }
        $uncategorized = array_values(array_filter($items, fn ($it) => $it['category_id'] === null));

        $weighted = null;
        $complete = true;
        if ($weightsValid) {
            $num = 0;
            $den = 0;
            foreach ($categories as $cat) {
                if ($catAvg[$cat->id] === null) {
                    $complete = false;
                    continue;
                }
                $num += $catAvg[$cat->id] * (float) $cat->weight_percent;
                $den += (float) $cat->weight_percent;
            }
            $weighted = $den > 0 ? round($num / $den, 1) : null;
        } else {
            $complete = false;
        }
        $grade = self::letterAndGpa($weighted);

        return [
            'user' => $student,
            'categories' => $catAvg,
            'items' => $items,
            'uncategorized' => $uncategorized,
            'pending' => $pending,
            'weighted' => $weighted,
            'complete' => $complete && $weighted !== null,
            'letter' => $grade['letter'],
            'gpa' => $grade['gpa'],
        ];
    }
}
