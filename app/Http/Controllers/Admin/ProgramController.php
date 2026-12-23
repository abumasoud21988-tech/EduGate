<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Program;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    public function index()
    {
        return view('admin.programs.index', ['programs' => Program::with('department')->paginate(15)]);
    }

    public function create()
    {
        return view('admin.programs.form', ['program' => new Program, 'departments' => Department::all()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['department_id' => 'required|exists:departments,id', 'name' => 'required|string|max:150', 'code' => 'required|string|max:50|unique:programs,code', 'description' => 'nullable|string', 'status' => 'required|in:active,inactive']);
        Program::create($data);
        return redirect()->route('admin.programs.index')->with('success', 'تمت إضافة البرنامج.');
    }

    public function edit(Program $program)
    {
        return view('admin.programs.form', ['program' => $program, 'departments' => Department::all()]);
    }

    public function update(Request $request, Program $program)
    {
        $data = $request->validate(['department_id' => 'required|exists:departments,id', 'name' => 'required|string|max:150', 'code' => 'required|string|max:50|unique:programs,code,'.$program->id, 'description' => 'nullable|string', 'status' => 'required|in:active,inactive']);
        $program->update($data);
        return redirect()->route('admin.programs.index')->with('success', 'تم تحديث البرنامج.');
    }

    public function destroy(Program $program)
    {
        $program->delete();
        return back()->with('success', 'تم حذف البرنامج.');
    }
}
