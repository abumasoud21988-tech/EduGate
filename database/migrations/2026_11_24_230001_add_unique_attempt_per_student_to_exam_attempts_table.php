<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // تنظيف أي محاولات مكررة قديمة (الإبقاء على الأحدث لكل طالب واختبار)
        // صيغة الجدول المشتق (derived table) لأن MySQL يرفض الإشارة لجدول الهدف داخل الاستعلام الفرعي (خطأ 1093)
        DB::statement('DELETE FROM exam_attempts WHERE id NOT IN (SELECT * FROM (SELECT MAX(id) FROM exam_attempts GROUP BY exam_id, student_id) AS t)');
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->unique(['exam_id', 'student_id'], 'exam_attempts_exam_student_unique');
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropUnique('exam_attempts_exam_student_unique');
        });
    }
};
