<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('course_code', 30)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('credit_hours')->default(3);
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('course_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('section_number', 20);
            $table->unsignedInteger('capacity')->default(40);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['course_id', 'semester_id', 'section_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_sections');
        Schema::dropIfExists('courses');
    }
};
