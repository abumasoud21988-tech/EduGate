<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// يزرع البيانات التجريبية مرة واحدة فقط (عندما تكون قاعدة البيانات فارغة)
Artisan::command('edugate:seed-once', function () {
    if (\App\Models\User::query()->exists()) {
        $this->info('البيانات موجودة مسبقاً، لا حاجة للزرع.');

        return;
    }

    \Illuminate\Support\Facades\DB::transaction(
        fn () => $this->call('db:seed', ['--force' => true])
    );
})->purpose('Seed demo data only when the database is empty');
