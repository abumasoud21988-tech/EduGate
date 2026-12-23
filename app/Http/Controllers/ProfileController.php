<?php

namespace App\Http\Controllers;

use App\Notifications\UserNotification;
use App\Support\SafeNotify;
use App\Support\SecureUpload;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * التطبيق العملي 2 — الصورة الشخصية:
 * رفع آمن (jpeg/png حتى 2MB) باسم UUID عبر Storage، حذف القديمة عند
 * الاستبدال، تسجيل فشل التحقق في الـ Logs، وإشعار داخل الموقع عند النجاح.
 */
class ProfileController extends Controller
{
    public function show()
    {
        return view('profile.show', ['user' => auth()->user()]);
    }

    public function updateAvatar(Request $request)
    {
        try {
            $request->validate([
                'avatar' => 'required|file|mimes:jpeg,png|max:2048',
            ]);
        } catch (ValidationException $e) {
            SecureUpload::logFailure($e, 'profile.avatar');
            throw $e;
        }

        $user = auth()->user();
        $user->update([
            'avatar_path' => SecureUpload::replace($user->avatar_path, $request->file('avatar'), 'avatars'),
        ]);

        SafeNotify::send($user, new UserNotification('تم تحديث ملفك الشخصي بنجاح', 'تم تحديث صورتك الشخصية بنجاح.'));

        return back()->with('success', 'تم تحديث الصورة الشخصية.');
    }

    public function deleteAvatar()
    {
        $user = auth()->user();
        SecureUpload::delete($user->avatar_path);
        $user->update(['avatar_path' => null]);

        return back()->with('success', 'تم حذف الصورة الشخصية.');
    }
}
