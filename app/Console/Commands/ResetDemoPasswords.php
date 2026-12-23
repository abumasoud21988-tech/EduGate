<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ResetDemoPasswords extends Command
{
    protected $signature = 'edugate:reset-demo-passwords';

    protected $description = 'إعادة تعيين كلمات مرور الحسابات التجريبية (@edugate.edu) إلى password123 وتفعيلها';

    public function handle(): int
    {
        $users = User::whereLike('email', '%@edugate.edu')->get();

        if ($users->isEmpty()) {
            $this->warn('لا توجد حسابات تجريبية (@edugate.edu) في قاعدة البيانات.');
            return self::SUCCESS;
        }

        foreach ($users as $user) {
            $user->update(['password' => Hash::make('password123'), 'status' => 'active']);
        }

        $this->info('تمت إعادة تعيين '.$users->count().' حساباً تجريبياً: كلمة المرور password123 والحالة نشط.');
        $this->table(
            ['الاسم', 'البريد', 'الدور', 'الحالة'],
            $users->map(fn (User $u) => [$u->name, $u->email, $u->roles->pluck('slug')->join(', '), $u->status])->all()
        );

        return self::SUCCESS;
    }
}
