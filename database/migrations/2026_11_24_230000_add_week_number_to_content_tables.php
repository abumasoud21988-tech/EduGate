<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lectures', function (Blueprint $table) {
            $table->unsignedTinyInteger('week_number')->nullable()->after('order');
        });
        Schema::table('assignments', function (Blueprint $table) {
            $table->unsignedTinyInteger('week_number')->nullable()->after('description');
        });
        Schema::table('exams', function (Blueprint $table) {
            $table->unsignedTinyInteger('week_number')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('lectures', function (Blueprint $table) {
            $table->dropColumn('week_number');
        });
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('week_number');
        });
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn('week_number');
        });
    }
};
