<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\CourseSection;
use App\Notifications\SectionAnnouncement;
use App\Support\SafeNotify;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function create(CourseSection $section)
    {
        $this->authorize('manage', $section);
        return view('announcements.create', compact('section'));
    }

    public function store(Request $request, CourseSection $section)
    {
        $this->authorize('manage', $section);
        $data = $request->validate(['title' => 'required|string|max:200', 'body' => 'required|string']);
        // إشعار لكل طالب مسجل في الشعبة (قاعدة بيانات + بث لحظي إن توفر)
        SafeNotify::sectionStudents($section, new SectionAnnouncement($data['title'], $data['body'], $section->id));
        return redirect()->route('sections.show', $section)->with('success', 'تم إرسال الإعلان إلى طلاب الشعبة.');
    }
}
