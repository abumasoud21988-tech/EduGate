<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // سعر الساعة الخاص بكل كلية (بالشيكل) — يحسب منه رسم الطالب تلقائياً.
        Schema::table('colleges', function (Blueprint $table) {
            $table->decimal('price_per_hour', 10, 2)->nullable()->after('subscription_ends_at');
        });

        // وسم الرسوم المحسوبة تلقائياً + الشعبة التي حُسب عنها الرسم (لمنع التكرار).
        Schema::table('fee_charges', function (Blueprint $table) {
            $table->string('source', 30)->nullable()->after('title');
            $table->foreignId('course_section_id')->nullable()->after('semester_id')
                ->constrained('course_sections')->nullOnDelete();
        });

        // إيقاف تسجيل طالب في شعبة لعدم سداد الرسوم (مع السبب ومن أوقف ومتى).
        Schema::table('enrollments', function (Blueprint $table) {
            $table->boolean('is_blocked')->default(false)->after('status');
            $table->text('blocked_reason')->nullable()->after('is_blocked');
            $table->timestamp('blocked_at')->nullable()->after('blocked_reason');
            $table->foreignId('blocked_by')->nullable()->after('blocked_at')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropForeign(['blocked_by']);
            $table->dropColumn(['is_blocked', 'blocked_reason', 'blocked_at', 'blocked_by']);
        });
        Schema::table('fee_charges', function (Blueprint $table) {
            $table->dropForeign(['course_section_id']);
            $table->dropColumn(['source', 'course_section_id']);
        });
        Schema::table('colleges', function (Blueprint $table) {
            $table->dropColumn('price_per_hour');
        });
    }
};
