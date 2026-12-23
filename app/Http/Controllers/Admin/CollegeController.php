<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\College;
use Illuminate\Http\Request;

class CollegeController extends Controller
{
    public function index()
    {
        return view('admin.colleges.index', ['colleges' => College::withCount('departments')->paginate(15)]);
    }

    public function create()
    {
        return view('admin.colleges.form', ['college' => new College]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'code' => 'required|string|max:50|unique:colleges,code', 'description' => 'nullable|string', 'status' => 'required|in:active,inactive', 'subscription_ends_at' => 'nullable|date', 'price_per_hour' => 'nullable|numeric|min:0|max:99999.99']);
        $data['subscription_ends_at'] = $data['subscription_ends_at'] ?: null;
        $data['price_per_hour'] = $data['price_per_hour'] ?? null;
        College::create($data);
        return redirect()->route('admin.colleges.index')->with('success', 'تمت إضافة الكلية.');
    }

    public function edit(College $college)
    {
        return view('admin.colleges.form', compact('college'));
    }

    public function update(Request $request, College $college)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'code' => 'required|string|max:50|unique:colleges,code,'.$college->id, 'description' => 'nullable|string', 'status' => 'required|in:active,inactive', 'subscription_ends_at' => 'nullable|date', 'price_per_hour' => 'nullable|numeric|min:0|max:99999.99']);
        $data['subscription_ends_at'] = $data['subscription_ends_at'] ?: null;
        $data['price_per_hour'] = $data['price_per_hour'] ?? null;
        $college->update($data);
        return redirect()->route('admin.colleges.index')->with('success', 'تم تحديث الكلية.');
    }

    public function destroy(College $college)
    {
        $deptCount = $college->departments()->count();
        if ($deptCount > 0) {
            return back()->withErrors(['college' => 'لا يمكن حذف الكلية «'.$college->name.'» لوجود '.$deptCount.' قسم بها. احذف أقسامها أولاً.']);
        }
        $college->delete();
        return back()->with('success', 'تم حذف الكلية.');
    }
}
