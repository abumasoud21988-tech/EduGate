<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('course_sections')->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('weight_percent', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['section_id', 'name']);
            $table->index('section_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_categories');
    }
};
