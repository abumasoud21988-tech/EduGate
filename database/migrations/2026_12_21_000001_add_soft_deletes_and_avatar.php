<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * التطبيقات العملية (1 و2):
 * - Soft Delete للمساقات والمحاضرات والواجبات والاختبارات (أرشيف قابل للاستعادة).
 * - عمود الصورة الشخصية للمستخدم (رفع آمن عبر Storage).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['courses', 'lectures', 'assignments', 'exams'] as $table) {
            if (! Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
            }
        }
        if (! Schema::hasColumn('users', 'avatar_path')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('avatar_path', 500)->nullable());
        }
    }

    public function down(): void
    {
        foreach (['courses', 'lectures', 'assignments', 'exams'] as $table) {
            if (Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
            }
        }
        if (Schema::hasColumn('users', 'avatar_path')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('avatar_path'));
        }
    }
};
