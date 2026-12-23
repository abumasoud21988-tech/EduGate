<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\StatusLabels;

class College extends Model
{
    protected $fillable = ['name', 'code', 'description', 'status', 'subscription_ends_at', 'price_per_hour'];

    protected function casts(): array
    {
        return ['subscription_ends_at' => 'date', 'price_per_hour' => 'decimal:2'];
    }

    /** هل انتهى اشتراك هذه الكلية؟ (تاريخ الانتهاء نفسه ما زال يوماً فعالاً). */
    public function isSubscriptionExpired(): bool
    {
        return $this->subscription_ends_at !== null
            && $this->subscription_ends_at->lt(today());
    }

    /** حالة الاشتراك: none | active | expiring | expired */
    public function getSubscriptionStatusAttribute(): string
    {
        if ($this->subscription_ends_at === null) {
            return 'none';
        }
        if ($this->isSubscriptionExpired()) {
            return 'expired';
        }
        if ($this->subscription_ends_at->lte(today()->addDays(7))) {
            return 'expiring';
        }
        return 'active';
    }

    /** التسمية العربية لحالة الاشتراك. */
    public function getSubscriptionStatusLabelAttribute(): string
    {
        return match ($this->subscription_status) {
            'active' => 'نشط',
            'expiring' => 'ينتهي قريباً',
            'expired' => 'منتهي',
            default => 'بدون انتهاء',
        };
    }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /** التسمية العربية لحالة هذا السجل (لعرضها في الواجهة بدل القيمة الإنجليزية). */
    public function getStatusLabelAttribute(): string
    {
        return StatusLabels::label('active', $this->status);
    }
}
