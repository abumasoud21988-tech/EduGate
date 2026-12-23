<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\College;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index()
    {
        return view('admin.departments.index', ['departments' => Department::with('college')->paginate(15)]);
    }

    public function create()
    {
        return view('admin.departments.form', ['department' => new Department, 'colleges' => College::all()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['college_id' => 'required|exists:colleges,id', 'name' => 'required|string|max:150', 'code' => 'required|string|max:50|unique:departments,code', 'description' => 'nullable|string', 'status' => 'required|in:active,inactive']);
        Department::create($data);
        return redirect()->route('admin.departments.index')->with('success', 'تمت إضافة القسم.');
    }

    public function edit(Department $department)
    {
        return view('admin.departments.form', ['department' => $department, 'colleges' => College::all()]);
    }

    public function update(Request $request, Department $department)
    {
        $data = $request->validate(['college_id' => 'required|exists:colleges,id', 'name' => 'required|string|max:150', 'code' => 'required|string|max:50|unique:departments,code,'.$department->id, 'description' => 'nullable|string', 'status' => 'required|in:active,inactive']);
        $department->update($data);
        return redirect()->route('admin.departments.index')->with('success', 'تم تحديث القسم.');
    }

    public function destroy(Department $department)
    {
        $programsCount = $department->programs()->count();
        $coursesCount = $department->courses()->count();
        if ($programsCount > 0 || $coursesCount > 0) {
            $parts = [];
            if ($programsCount > 0) {
                $parts[] = $programsCount.' برنامج';
            }
            if ($coursesCount > 0) {
                $parts[] = $coursesCount.' مساق';
            }
            return back()->withErrors(['department' => 'لا يمكن حذف القسم «'.$department->name.'» لوجود '.implode(' و', $parts).' به. احذفها أولاً.']);
        }
        $department->delete();
        return back()->with('success', 'تم حذف القسم.');
    }
}
