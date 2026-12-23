<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * سجل الرفوعات الأوفلاين المكتملة (مباشرة أو مجمّعة على أجزاء):
     * يربط uuid الذي يعرفه الجهاز بالملف المخزّن في
     * storage/app/public/offline-uploads، فيستهلكه إنشاء محاضرة/واجب
     * أوفلاين لاحقاً وينقل الملف إلى مكانه النهائي ثم يحذف السجل.
     */
    public function up(): void
    {
        Schema::create('offline_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('uuid')->unique();
            $table->string('original_name');
            $table->string('stored_path');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('mime')->nullable();
            $table->string('status')->default('completed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_uploads');
    }
};
