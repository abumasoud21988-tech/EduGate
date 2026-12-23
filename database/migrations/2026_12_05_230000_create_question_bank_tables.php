<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // بنك الأسئلة: أسئلة مشتركة على مستوى المساق (تُستخدم في أي اختبار من اختباراته)
        Schema::create('question_bank_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('instructor_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30); // multiple_choice / true_false / essay / short_answer / matching / numerical
            $table->text('question_text');
            // بنية options و correct_answer حسب النوع:
            // mcq: options=[{text,correct}] — true_false: options=["صح","خطأ"] و correct_answer="صح"
            // short_answer: correct_answer=[مقبول1, مقبول2] — matching: options={pairs:[{left,right}]}
            // numerical: correct_answer={value, tolerance} — essay: كلاهما null
            $table->json('options')->nullable();
            $table->json('correct_answer')->nullable();
            $table->decimal('marks', 8, 2)->default(1);
            $table->string('difficulty', 20)->default('medium'); // easy / medium / hard
            $table->string('tags', 255)->nullable();
            $table->timestamps();
            $table->index(['course_id', 'type']);
        });

        // ربط الاختبار بأسئلة البنك (بدون نسخ: تعديل عنصر البنك ينعكس على كل اختبار يستخدمه)
        Schema::create('exam_question_bank', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('question_bank_item_id')->constrained('question_bank_items')->cascadeOnDelete();
            $table->unsignedInteger('order')->default(1);
            $table->decimal('marks_override', 8, 2)->nullable();
            $table->timestamps();
            $table->unique(['exam_id', 'question_bank_item_id']);
        });

        // خلط ترتيب الأسئلة داخل الاختبار (اختياري لكل اختبار)
        Schema::table('exams', function (Blueprint $table) {
            $table->boolean('shuffle_questions')->default(false)->after('duration_minutes');
        });

        // بذرة ترتيب الأسئلة لكل محاولة (ثبات الترتيب عند التحديث عند تفعيل الخلط)
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->unsignedBigInteger('question_order_seed')->nullable()->after('started_at');
        });

        // إجابات الطلاب قد تشير لسؤال بنك بدل سؤال مضمّن في الاختبار
        Schema::table('student_answers', function (Blueprint $table) {
            $table->foreignId('question_bank_item_id')->nullable()->after('question_id')->constrained('question_bank_items')->nullOnDelete();
            $table->unique(['attempt_id', 'question_bank_item_id']);
        });
        // question_id يصبح اختيارياً (صفوف البنك تتركه null)
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE student_answers MODIFY question_id BIGINT UNSIGNED NULL');
        } else {
            Schema::table('student_answers', function (Blueprint $table) {
                $table->foreignId('question_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE student_answers MODIFY question_id BIGINT UNSIGNED NOT NULL');
        } else {
            Schema::table('student_answers', function (Blueprint $table) {
                $table->foreignId('question_id')->nullable(false)->change();
            });
        }
        Schema::table('student_answers', function (Blueprint $table) {
            $table->dropUnique(['attempt_id', 'question_bank_item_id']);
            $table->dropForeign(['question_bank_item_id']);
            $table->dropColumn('question_bank_item_id');
        });
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn('question_order_seed');
        });
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn('shuffle_questions');
        });
        Schema::dropIfExists('exam_question_bank');
        Schema::dropIfExists('question_bank_items');
    }
};
