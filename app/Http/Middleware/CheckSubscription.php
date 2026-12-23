<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // مالك المنصة لا يُحجب أبداً — هو من يدير التجديدات.
        if ($user->isPlatformOwner()) {
            return $next($request);
        }

        // هذه الروتات يجب أن تبقى متاحة حتى للمستخدم المنتهي اشتراكه،
        // وإلا وقعنا في حلقة إعادة توجيه أو حبسنا الأدمن داخل المعاينة.
        if ($request->routeIs('logout', 'subscription.expired', 'admin.impersonate.stop')) {
            return $next($request);
        }

        // 1) انتهاء اشتراك المنصة كاملة — يحجب الجميع ما عدا مالك المنصة
        // (بمن فيهم مدير النظام الخاص بالعميل، لأنه على نسخة العميل هو الأدمن).
        if (Setting::platformSubscriptionExpired()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'انتهى اشتراك المنصة، تواصل مع مالك المنصة لتجديده.'], 403);
            }

            return redirect()->route('subscription.expired');
        }

        // 2) انتهاء اشتراك الكلية — مدير النظام معفي كما كان.
        if ($user->hasRole('admin')) {
            return $next($request);
        }

        $college = $user->college;

        if ($college && $college->isSubscriptionExpired()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'انتهى اشتراك الكلية، تواصل مع الإدارة لتجديده.'], 403);
            }

            return redirect()->route('subscription.expired');
        }

        return $next($request);
    }
}
