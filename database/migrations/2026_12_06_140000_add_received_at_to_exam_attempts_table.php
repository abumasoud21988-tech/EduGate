<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * وقت وصول المحاولة إلى السيرفر (للمزامنة الأوفلاين) — يختلف عن
     * submitted_at الذي يأتي من جهاز الطالب، ويُستخدم للتحقق من
     * مواعيد الاختبار والمدة على السيرفر.
     */
    public function up(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dateTime('received_at')->nullable()->after('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn('received_at');
        });
    }
};
