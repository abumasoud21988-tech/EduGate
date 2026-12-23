<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['type'];

    public function participants()
    {
        return $this->belongsToMany(User::class, 'conversation_user')->withPivot('last_read_at')->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function lastMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /** الطرف الآخر في محادثة ثنائية (null إن لم يكن ثنائياً أو حُذف الطرف). */
    public function otherParticipant(User $user): ?User
    {
        return $this->participants->first(fn ($p) => (int) $p->id !== (int) $user->id);
    }
}
