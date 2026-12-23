<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * اشتراك المنصة كاملة — صفحة مالك المنصة فقط.
 *
 * تاريخ انتهاء اشتراك المنصة يحجب المنصة كلها عن الجميع (بمن فيهم مدير النظام
 * الخاص بالعميل) عند انتهائه، ولا يبقى قادراً على الدخول وتجديده إلا مالك المنصة.
 */
class SubscriptionController extends Controller
{
    public function show()
    {
        $this->authorizeOwner();

        return view('admin.subscription', [
            'endsAt' => Setting::platformSubscriptionEndsAt(),
            'status' => Setting::platformSubscriptionStatus(),
            'statusLabel' => Setting::platformSubscriptionStatusLabel(),
        ]);
    }

    public function update(Request $request)
    {
        $this->authorizeOwner();

        $data = $request->validate(['subscription_ends_at' => 'nullable|date']);
        Setting::set(Setting::PLATFORM_SUBSCRIPTION_KEY, $data['subscription_ends_at'] ?: null);

        return redirect()->route('admin.subscription')->with('success', 'تم تحديث تاريخ انتهاء اشتراك المنصة.');
    }

    /** الصلاحية تُفرض هنا في المتحكم، لا بمجرد إخفاء الرابط. */
    private function authorizeOwner(): void
    {
        if (! auth()->user()?->isPlatformOwner()) {
            abort(403, 'هذه الصفحة متاحة لمالك المنصة فقط.');
        }
    }
}
