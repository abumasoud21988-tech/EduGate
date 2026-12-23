<?php

use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

// مصادقة API للمزامنة الأوفلاين (Sanctum — توكن Bearer)
Route::post('/login', [SyncController::class, 'login']);

Route::middleware(['auth:sanctum', 'subscription'])->group(function () {
    Route::get('/sync/download', [SyncController::class, 'download']);
    Route::post('/sync/progress', [SyncController::class, 'progress']);
    Route::post('/sync/submissions', [SyncController::class, 'submissions']);
    Route::post('/sync/attempts', [SyncController::class, 'attempts']);

    // رفع الملفات للمزامنة الأوفلاين (مباشر للملفات الصغيرة، ومجمّع على أجزاء للكبيرة)
    Route::post('/sync/upload-direct', [SyncController::class, 'uploadDirect']);
    Route::post('/sync/upload-chunk', [SyncController::class, 'uploadChunk']);
    Route::get('/sync/upload-status', [SyncController::class, 'uploadStatus']);
    Route::post('/sync/upload-complete', [SyncController::class, 'uploadComplete']);

    // إنشاءات الدكتور أوفلاين (CREATE-ONLY في v1 — لا تعديل/حذف أوفلاين)
    Route::post('/sync/lecturer/lectures', [SyncController::class, 'lecturerLecture']);
    Route::post('/sync/lecturer/assignments', [SyncController::class, 'lecturerAssignment']);
    Route::post('/sync/lecturer/exams', [SyncController::class, 'lecturerExam']);
});
