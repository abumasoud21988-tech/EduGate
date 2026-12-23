<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ImpersonationController extends Controller
{
    /** التسمية العربية لدور المستخدم (نفس التسميات المستخدمة في التخطيط العام). */
    public static function roleLabel(User $user): string
    {
        return $user->hasRole('admin') ? 'مدير النظام'
            : ($user->hasRole('supervisor') ? 'المشرف الأكاديمي'
            : ($user->hasRole('instructor') ? 'الدكتور' : 'الطالب'));
    }

    /** صفحة معاينة واجهات الأدوار — مدير النظام فقط. */
    public function index()
    {
        // لا يمكن فتح صفحة المعاينة أثناء معاينة نشطة (أصلاً لا يصل إليها إلا الأدمن).
        if (session()->has('impersonator_id')) {
            return redirect()->route('dashboard')->with('info', 'أنت تتصفح الآن بواجهة مستخدم آخر. عُد إلى حساب الأدمن أولاً.');
        }

        $groups = [];
        foreach (['student' => 'omar@edugate.edu', 'supervisor' => 'supervisor@edugate.edu', 'instructor' => 'm.khalidi@edugate.edu'] as $slug => $demoEmail) {
            $groups[$slug] = User::whereHas('roles', fn ($q) => $q->where('slug', $slug))
                ->whereDoesntHave('roles', fn ($q) => $q->where('slug', 'admin'))
                ->orderByRaw("CASE WHEN email = ? THEN 0 ELSE 1 END", [$demoEmail])
                ->orderBy('name')
                ->get();
        }

        return view('admin.preview', [
            'students' => $groups['student'],
            'supervisors' => $groups['supervisor'],
            'instructors' => $groups['instructor'],
        ]);
    }

    /** بدء المعاينة: يتحول حساب الأدمن مؤقتاً إلى حساب المستخدم المستهدف. */
    public function start(User $user)
    {
        if (session()->has('impersonator_id')) {
            return back()->withErrors(['impersonate' => 'معاينة نشطة بالفعل. عُد إلى حساب الأدمن أولاً قبل بدء معاينة جديدة.']);
        }

        // لا يمكن معاينة حساب مدير نظام آخر.
        if ($user->hasRole('admin')) {
            return back()->withErrors(['impersonate' => 'لا يمكن معاينة حساب مدير نظام.']);
        }

        if (! $user->isActive()) {
            return back()->withErrors(['impersonate' => 'لا يمكن معاينة هذا الحساب لأنه موقوف.']);
        }

        $admin = auth()->user();
        Log::info('Impersonation started', ['admin_id' => $admin->id, 'target_id' => $user->id, 'target_role' => $user->roles->first()?->slug]);

        session()->put('impersonator_id', $admin->id);
        session()->put('impersonator_name', $admin->name);
        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'أنت الآن تتصفح كـ '.$user->name.' ('.self::roleLabel($user).'). المعاينة للفحص فقط.');
    }

    /** إنهاء المعاينة والعودة إلى حساب الأدمن الأصلي. */
    public function stop()
    {
        if (! session()->has('impersonator_id')) {
            return redirect()->route('dashboard');
        }

        $admin = User::find(session('impersonator_id'));
        session()->forget(['impersonator_id', 'impersonator_name']);

        if ($admin && $admin->isActive() && $admin->hasRole('admin')) {
            Auth::login($admin);
            return redirect()->route('admin.dashboard')->with('success', 'تمت العودة إلى حساب الأدمن.');
        }

        Auth::logout();
        return redirect()->route('login')->with('info', 'انتهت المعاينة. سجّل الدخول مجدداً.');
    }
}
