<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\FeeCharge;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SemesterController extends Controller
{
    public function index(Request $request)
    {
        $years = AcademicYear::orderByDesc('start_date')->get();
        $query = Semester::with(['academicYear'])->withCount('courseSections')->orderBy('start_date');
        if ($request->filled('year')) {
            $query->where('academic_year_id', $request->integer('year'));
        }
        return view('admin.semesters.index', [
            'semesters' => $query->paginate(15)->withQueryString(),
            'years' => $years,
            'selectedYear' => $request->integer('year') ?: null,
        ]);
    }

    public function create()
    {
        return view('admin.semesters.form', [
            'semester' => new Semester,
            'years' => AcademicYear::orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => ['required', 'string', 'max:100', Rule::unique('semesters')->where('academic_year_id', $request->input('academic_year_id'))],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'status' => 'required|in:planned,active,closed',
        ]);
        $semester = Semester::create($data);
        if ($data['status'] === 'active') {
            $semester->activate();
        }
        return redirect()->route('admin.semesters.index')->with('success', 'تمت إضافة الفصل الدراسي.');
    }

    public function edit(Semester $semester)
    {
        return view('admin.semesters.form', [
            'semester' => $semester,
            'years' => AcademicYear::orderByDesc('start_date')->get(),
        ]);
    }

    public function update(Request $request, Semester $semester)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => ['required', 'string', 'max:100', Rule::unique('semesters')->where('academic_year_id', $request->input('academic_year_id'))->ignore($semester->id)],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'status' => 'required|in:planned,active,closed',
        ]);
        $semester->update($data);
        if ($data['status'] === 'active') {
            $semester->activate();
        }
        return redirect()->route('admin.semesters.index')->with('success', 'تم تحديث الفصل الدراسي.');
    }

    /** تفعيل فصل (وإغلاق باقي الفصول النشطة وتفعيل سنته). */
    public function activate(Semester $semester)
    {
        $semester->activate();
        return back()->with('success', 'تم تفعيل الفصل الدراسي «'.$semester->name.'».');
    }

    public function destroy(Semester $semester)
    {
        $sectionsCount = $semester->courseSections()->count();
        if ($sectionsCount > 0) {
            return back()->withErrors(['semester' => 'لا يمكن حذف الفصل الدراسي «'.$semester->name.'» لأنه مرتبط بـ '.$sectionsCount.' شعبة دراسية. انقل الشعب إلى فصل آخر أولاً.']);
        }
        $chargesCount = FeeCharge::where('semester_id', $semester->id)->count();
        if ($chargesCount > 0) {
            return back()->withErrors(['semester' => 'لا يمكن حذف الفصل الدراسي «'.$semester->name.'» لأنه مرتبط بـ '.$chargesCount.' رسماً دراسياً.']);
        }
        $semester->delete();
        return back()->with('success', 'تم حذف الفصل الدراسي.');
    }
}
