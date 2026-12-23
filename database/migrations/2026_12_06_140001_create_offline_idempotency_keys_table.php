<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * مفاتيح عدم التكرار (idempotency) لإنشاءات الدكتور أوفلاين:
     * كل إنشاء أوفلاين يحمل idempotency_key يولّده الجهاز؛ إن أُعيد إرسال
     * الطلب نفسه (إعادة مزامنة، انقطاع أثناء الإرسال) يُرجع السيرفر
     * المورد الأصلي دون إنشاء نسخة ثانية.
     */
    public function up(): void
    {
        Schema::create('offline_idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('idempotency_key');
            $table->string('resource_type');
            $table->unsignedBigInteger('resource_id');
            $table->timestamps();
            $table->unique(['user_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_idempotency_keys');
    }
};
