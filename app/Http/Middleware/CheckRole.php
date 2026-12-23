<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isActive()) {
            abort(403, 'الحساب غير مفعّل أو غير مسموح بالدخول.');
        }
        if (! $user->hasAnyRole($roles)) {
            abort(403, 'ليس لديك صلاحية للوصول إلى هذه الصفحة.');
        }
        return $next($request);
    }
}
