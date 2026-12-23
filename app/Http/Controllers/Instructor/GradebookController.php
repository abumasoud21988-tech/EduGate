<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\CourseSection;
use App\Models\GradeCategory;
use App\Support\Gradebook;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GradebookController extends Controller
{
    public function index(CourseSection $section)
    {
        $this->authorize('manage', $section);
        $data = Gradebook::sectionData($section->id);
        return view('gradebook.index', array_merge($data, ['readOnly' => false]));
    }

    public function storeCategory(Request $request, CourseSection $section)
    {
        $this->authorize('manage', $section);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'weight_percent' => 'required|numeric|min:0|max:100',
        ]);
        $section->gradeCategories()->create($data);
        return back()->with('success', 'تمت إضافة التصنيف.');
    }

    public function updateCategory(Request $request, CourseSection $section, GradeCategory $category)
    {
        $this->authorize('manage', $section);
        abort_if($category->section_id !== $section->id, 404);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'weight_percent' => 'required|numeric|min:0|max:100',
        ]);
        $category->update($data);
        return back()->with('success', 'تم تحديث التصنيف.');
    }

    public function destroyCategory(CourseSection $section, GradeCategory $category)
    {
        $this->authorize('manage', $section);
        abort_if($category->section_id !== $section->id, 404);
        $category->delete(); // الواجبات والاختبارات المرتبطة تعود «بدون تصنيف»
        return back()->with('success', 'تم حذف التصنيف.');
    }

    /** تصدير سجل الدرجات CSV متوافق مع Excel (BOM عربي). */
    public function export(CourseSection $section): StreamedResponse
    {
        $this->authorize('manage', $section);
        $data = Gradebook::sectionData($section->id);
        $fileName = 'gradebook-section-'.$section->id.'-'.now()->format('Y-m-d').'.csv';
        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM لقراءة العربية في Excel
            $header = ['الطالب', 'الرقم الجامعي'];
            foreach ($data['categories'] as $cat) {
                $header[] = $cat->name.' ('.$cat->weight_percent.'%)';
            }
            $header[] = 'المجموع الموزون';
            $header[] = 'التقدير';
            $header[] = 'المعدل (GPA)';
            $header[] = 'قيد التصحيح';
            fputcsv($out, $header);
            foreach ($data['students'] as $row) {
                $line = [$row['user']->name, $row['user']->university_id];
                foreach ($data['categories'] as $cat) {
                    $line[] = $row['categories'][$cat->id] !== null ? $row['categories'][$cat->id].'%' : '—';
                }
                $line[] = $row['weighted'] !== null ? $row['weighted'].'%' : '—';
                $line[] = $row['letter'] ?? '—';
                $line[] = $row['gpa'] !== null ? number_format($row['gpa'], 2) : '—';
                $line[] = $row['pending'];
                fputcsv($out, $line);
            }
            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
