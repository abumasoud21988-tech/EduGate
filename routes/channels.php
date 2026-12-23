<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
 * التطبيق العملي 5 — حماية القنوات الخاصة (Private Channels):
 * كل مستخدم يستمع فقط لقناته users.{id} الخاصة به، فلا يصل الإشعار
 * اللحظي إلا للمستخدم المعني وليس لجميع الزوار.
 */
Broadcast::channel('users.{id}', function (User $user, int|string $id) {
    return (int) $user->id === (int) $id;
});
