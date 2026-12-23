<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\RequestLoggerMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // التطبيق العملي 5: قنوات البث الخاصة (routes/channels.php).
        // تسجيلها لا يشغّل أي خادم WebSocket ولا يكسر الموقع عند غياب
        // Reverb — البث نفسه لا يعمل إلا بتهيئة BROADCAST_CONNECTION=reverb.
        channels: __DIR__.'/../routes/channels.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render ينهي اتصال HTTPS على وكيل (proxy) أمام الحاوية — نثق به حتى تُبنى الروابط بـ https
        $middleware->trustProxies(at: '*');
        $middleware->alias(['role' => CheckRole::class, 'subscription' => CheckSubscription::class]);
        // تكليف الـ Logging (المرحلة الثالثة): تسجيل كل طلب يدخل التطبيق
        $middleware->append(RequestLoggerMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
