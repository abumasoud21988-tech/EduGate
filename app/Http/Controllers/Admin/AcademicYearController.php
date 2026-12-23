<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\Request;

class AcademicYearController extends Controller
{
    public function index()
    {
        return view('admin.academic-years.index', [
            'years' => AcademicYear::withCount('semesters')->orderByDesc('start_date')->paginate(15),
        ]);
    }

    public function create()
    {
        return view('admin.academic-years.form', ['year' => new AcademicYear]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:academic_years,name',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'status' => 'required|in:active,inactive',
        ]);
        $year = AcademicYear::create($data);
        if ($data['status'] === 'active') {
            $year->activate();
        }
        return redirect()->route('admin.academic-years.index')->with('success', 'تمت إضافة السنة الدراسية.');
    }

    public function edit(AcademicYear $academicYear)
    {
        return view('admin.academic-years.form', ['year' => $academicYear]);
    }

    public function update(Request $request, AcademicYear $academicYear)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:academic_years,name,'.$academicYear->id,
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'status' => 'required|in:active,inactive',
        ]);
        $academicYear->update($data);
        if ($data['status'] === 'active') {
            $academicYear->activate();
        }
        return redirect()->route('admin.academic-years.index')->with('success', 'تم تحديث السنة الدراسية.');
    }

    /** تفعيل سنة (وإلغاء تفعيل باقي السنوات). */
    public function activate(AcademicYear $academicYear)
    {
        $academicYear->activate();
        return back()->with('success', 'تم تفعيل السنة الدراسية «'.$academicYear->name.'».');
    }

    public function destroy(AcademicYear $academicYear)
    {
        if ($academicYear->semesters()->exists()) {
            return back()->withErrors(['year' => 'لا يمكن حذف السنة الدراسية «'.$academicYear->name.'» لأنها تحتوي على فصول دراسية ('.$academicYear->semesters()->count().'). احذف فصولها أولاً.']);
        }
        $academicYear->delete();
        return back()->with('success', 'تم حذف السنة الدراسية.');
    }
}
