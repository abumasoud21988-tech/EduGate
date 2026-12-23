<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * المرحلة الثالثة من تكليف الـ Logging: تتبّع تلقائي لكل طلب عبر Middleware.
 *
 * يسجّل سطر INFO لكل طلب يدخل التطبيق: نوع الطلب، المسار، وقت التنفيذ
 * بالملي ثانية، حالة الرد، ورقم المستخدم إن كان مسجّلاً دخوله.
 *
 * ملاحظة أمنية: يُسجَّل مسار الرابط فقط (Path) دون سلسلة الاستعلام (Query
 * String) ودون جسم الطلب أبداً، لأن روابط حساسة مثل رابط إعادة تعيين كلمة
 * المرور تحمل توكن في الرابط ويجب ألا يتسرّب إلى ملفات الـ Logs.
 */
class RequestLoggerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);
        $userIdBefore = $request->user()?->id;

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            $this->logRequest($request, $startedAt, null, $userIdBefore);
            throw $e;
        }

        $this->logRequest($request, $startedAt, $response->getStatusCode(), $userIdBefore);

        return $response;
    }

    private function logRequest(Request $request, int $startedAt, ?int $status, ?int $userIdBefore): void
    {
        Log::info('HTTP request', [
            'method' => $request->method(),
            'path' => $request->getPathInfo(),
            'status' => $status,
            'execution_time_ms' => round((hrtime(true) - $startedAt) / 1_000_000, 2),
            'user_id' => $request->user()?->id ?? $userIdBefore,
            'ip' => $request->ip(),
        ]);
    }
}
