<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\College;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\User;
use App\Support\CalendarFeed;
use App\Support\AttendanceStats;
use App\Support\Gradebook;
use App\Support\Transcript;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'usersCount' => User::count(),
            'collegesCount' => College::count(),
            'coursesCount' => Course::count(),
            'sectionsCount' => CourseSection::count(),
            'enrollmentsCount' => Enrollment::count(),
            'logs' => ActivityLog::with('user')->latest()->take(10)->get(),
            'upcoming' => CalendarFeed::upcomingFor(auth()->user(), 14, 5),
            'platformSubscriptionLabel' => \App\Models\Setting::platformSubscriptionStatusLabel(),
            'platformSubscriptionEndsAt' => \App\Models\Setting::platformSubscriptionEndsAt(),
        ]);
    }

    /** استعلام المستخدمين مع الفلاتر (يُستخدم في العرض والتصدير معاً). */
    protected function filteredUsersQuery(Request $request)
    {
        return User::with('roles')
            ->when($request->q, fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('name', '%'.$request->q.'%')
                ->orWhereLike('email', '%'.$request->q.'%')
                ->orWhereLike('university_id', '%'.$request->q.'%')))
            ->when($request->role, fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('slug', $request->role)))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderBy('name');
    }

    public function users(Request $request)
    {
        $users = $this->filteredUsersQuery($request)->paginate(15)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    /**
     * التطبيق العملي 6: تصدير المستخدمين المفلترين فقط إلى CSV
     * (نفس فلاتر الشاشة: بحث/دور/حالة) بكود Native بلا حزم خارجية.
     */
    public function exportUsers(Request $request)
    {
        $users = $this->filteredUsersQuery($request)->get();

        return response()->streamDownload(function () use ($users) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM لقراءة العربية في Excel
            fputcsv($out, ['الاسم', 'البريد الإلكتروني', 'الرقم الجامعي', 'الدور', 'الحالة']);
            foreach ($users as $u) {
                fputcsv($out, [$u->name, $u->email, $u->university_id, $u->roles->pluck('slug')->implode(','), $u->status]);
            }
            fclose($out);
        }, 'users-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function createUser()
    {
        return view('admin.users.create', ['roles' => Role::all(), 'colleges' => College::all()]);
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150', 'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8', 'university_id' => 'nullable|string|max:50|unique:users,university_id',
            'college_id' => 'nullable|exists:colleges,id', 'department_id' => 'nullable|exists:departments,id',
            'role' => 'required|exists:roles,slug', 'status' => 'required|in:active,suspended',
        ]);
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']),
            'university_id' => $data['university_id'] ?? null, 'college_id' => $data['college_id'] ?? null,
            'department_id' => $data['department_id'] ?? null, 'status' => $data['status'],
        ]);
        $user->roles()->attach(Role::where('slug', $data['role'])->first());
        ActivityLog::record(auth()->user(), 'user.create', $user, 'إنشاء مستخدم: '.$user->name);
        return redirect()->route('admin.users')->with('success', 'تم إنشاء المستخدم بنجاح.');
    }

    public function editUser(User $user)
    {
        // حساب مالك المنصة لا يعدّله إلا مالك المنصة نفسه — وإلا استطاع مدير
        // العميل تغيير بريد المالك وكلمة مروره والاستيلاء على الحساب.
        if ($user->is_platform_owner && ! auth()->user()->isPlatformOwner()) {
            abort(403, 'لا يمكنك تعديل حساب مالك المنصة.');
        }
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::all(),
            'colleges' => College::all(),
            'departments' => Department::with('college')->orderBy('name')->get(),
            'currentRole' => $user->roles->first()?->slug,
        ]);
    }

    public function updateUser(Request $request, User $user)
    {
        if ($user->is_platform_owner && ! auth()->user()->isPlatformOwner()) {
            return back()->withErrors(['user' => 'لا يمكنك تعديل حساب مالك المنصة.']);
        }
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'university_id' => 'nullable|string|max:50|unique:users,university_id,'.$user->id,
            'college_id' => 'nullable|exists:colleges,id',
            'department_id' => 'nullable|exists:departments,id',
            'role' => 'required|exists:roles,slug',
            'status' => 'required|in:active,suspended',
        ]);

        $me = auth()->user();
        $isSelf = $user->id === $me->id;
        $currentRole = $user->roles->first()?->slug;

        if ($isSelf && $data['role'] !== $currentRole) {
            return back()->withInput()->withErrors(['role' => 'لا يمكنك تغيير دور حسابك الخاص.']);
        }
        if ($isSelf && $data['status'] === 'suspended' && $user->status === 'active') {
            return back()->withInput()->withErrors(['status' => 'لا يمكنك إيقاف حسابك الخاص.']);
        }
        $isLastActiveAdmin = $user->hasRole('admin') && $user->status === 'active'
            && User::where('status', 'active')->whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->count() <= 1;
        if ($isLastActiveAdmin && $data['role'] !== 'admin') {
            return back()->withInput()->withErrors(['role' => 'لا يمكن سحب دور مدير النظام من آخر مدير نشط في المنصة. أضف مديراً آخر أولاً.']);
        }
        if ($isLastActiveAdmin && $data['status'] === 'suspended') {
            return back()->withInput()->withErrors(['status' => 'لا يمكن إيقاف آخر مدير نشط في المنصة. أضف مديراً آخر أولاً.']);
        }

        $user->update([
            'name' => $data['name'], 'email' => $data['email'],
            'password' => filled($data['password'] ?? null) ? Hash::make($data['password']) : $user->password,
            'university_id' => $data['university_id'] ?? null,
            'college_id' => $data['college_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'status' => $data['status'],
        ]);
        $user->roles()->sync([Role::where('slug', $data['role'])->first()->id]);
        ActivityLog::record(auth()->user(), 'user.update', $user, 'تعديل مستخدم: '.$user->name);
        return redirect()->route('admin.users')->with('success', 'تم تحديث بيانات المستخدم بنجاح.');
    }

    public function toggleUser(User $user)
    {
        if ($user->is_platform_owner && ! auth()->user()->isPlatformOwner()) {
            return back()->withErrors(['status' => 'لا يمكنك إيقاف حساب مالك المنصة.']);
        }
        if ($user->id === auth()->id() && $user->status === 'active') {
            return back()->withErrors(['status' => 'لا يمكنك إيقاف حسابك الخاص.']);
        }
        if ($user->status === 'active' && $user->hasRole('admin')
            && User::where('status', 'active')->whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->count() <= 1) {
            return back()->withErrors(['status' => 'لا يمكن إيقاف آخر مدير نشط في المنصة. أضف مديراً آخر أولاً.']);
        }
        $user->update(['status' => $user->status === 'active' ? 'suspended' : 'active']);
        return back()->with('success', 'تم تحديث حالة الحساب.');
    }

    public function reports()
    {
        $sections = CourseSection::with(['course', 'semester', 'instructor'])->withCount('enrollments')->paginate(15);
        $attendanceStats = AttendanceStats::statsForSections($sections->pluck('id')->all());
        return view('admin.reports', [
            'byCollege' => College::withCount('departments')->get(),
            'sections' => $sections,
            'attendanceStats' => $attendanceStats,
            'gpaOverview' => Gradebook::collegeOverview(),
            'transcriptOverview' => Transcript::overview(),
        ]);
    }
}
