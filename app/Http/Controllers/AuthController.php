<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Notifications\LoginAlertNotification;
use App\Support\SafeNotify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // تكليف الـ Logging (المرحلة الأولى): تسجيل مباشر لعملية تسجيل الدخول
        // داخل try/catch — نجاح INFO، فشل كلمة المرور WARNING (المرحلة
        // الثانية)، وأي استثناء ERROR ثم إعادة رميه كما هو.
        // تنبيه أمني: لا تُسجَّل كلمة المرور المدخلة في الـ Logs أبداً.
        try {
            // حماية من التخمين: 5 محاولات فاشلة كحد أقصى لكل بريد + عنوان IP، ثم إيقاف 60 ثانية
            $throttleKey = Str::lower($data['email']) . '|' . $request->ip();
            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                $seconds = RateLimiter::availableIn($throttleKey);
                $wait = $seconds >= 60 ? ceil($seconds / 60) . ' دقيقة' : $seconds . ' ثانية';
                return back()->withErrors(['email' => "محاولات فاشلة كثيرة. تم إيقاف تسجيل الدخول مؤقتًا، حاول مرة أخرى بعد {$wait}."])->onlyInput('email');
            }

            if (! Auth::attempt($data, $request->boolean('remember'))) {
                RateLimiter::hit($throttleKey, 60);
                // المرحلة الثانية: تتبّع محاولات الاختراق — WARNING بالإيميل
                // المستهدف وعنوان IP فقط، دون كلمة المرور المدخلة إطلاقاً
                Log::warning('Failed login attempt (wrong password)', [
                    'email' => $data['email'],
                    'ip' => $request->ip(),
                ]);
                return back()->withErrors(['email' => 'بيانات الدخول غير صحيحة.'])->onlyInput('email');
            }
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $user = Auth::user();
            if (! $user->isActive()) {
                Auth::logout();
                return back()->withErrors(['email' => 'هذا الحساب موقوف. تواصل مع إدارة المنصة.']);
            }
            ActivityLog::record($user, 'login', null, 'تسجيل دخول');
            // المرحلة الأولى: تسجيل نجاح تسجيل الدخول بمستوى INFO
            Log::info('User logged in successfully', [
                'user_id' => $user->id,
                'email' => $user->email,
                'ip' => $request->ip(),
            ]);
            // التطبيق 4: إيميل تنبيه أمان عند تسجيل الدخول (Mail Channel).
            // فشل البريد لا يمنع الدخول أبداً — يُسجَّل في الـ Logs فقط.
            SafeNotify::send($user, new LoginAlertNotification($request->ip() ?? ''));
            return redirect()->intended(route('dashboard'));
        } catch (Throwable $e) {
            // المرحلة الأولى: تسجيل الخطأ بمستوى ERROR مع رسالته ورقم
            // المستخدم إن كان معروفاً، ثم إعادة رمي الاستثناء دون تغيير
            Log::error('Login failed with exception', [
                'error' => $e->getMessage(),
                'exception' => get_class($e),
                'user_id' => Auth::id(),
                'email' => $data['email'],
                'ip' => $request->ip(),
            ]);
            throw $e;
        }
    }

    public function logout(Request $request)
    {
        ActivityLog::record($request->user(), 'logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
