<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('grade_category_id')->nullable()->after('course_section_id')
                ->constrained('grade_categories')->nullOnDelete();
        });
        Schema::table('exams', function (Blueprint $table) {
            $table->foreignId('grade_category_id')->nullable()->after('course_section_id')
                ->constrained('grade_categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropForeign(['grade_category_id']);
            $table->dropColumn('grade_category_id');
        });
        Schema::table('exams', function (Blueprint $table) {
            $table->dropForeign(['grade_category_id']);
            $table->dropColumn('grade_category_id');
        });
    }
};
