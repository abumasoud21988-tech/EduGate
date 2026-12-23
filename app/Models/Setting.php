<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * إعدادات المنصة (مفتاح/قيمة) — منها تاريخ انتهاء اشتراك المنصة كاملة.
 *
 * تاريخ انتهاء اشتراك المنصة يُخزَّن تحت المفتاح platform_subscription_ends_at
 * بصيغة تاريخ (Y-m-d)؛ غياب الصف أو قيمة فارغة تعني اشتراكاً بلا انتهاء.
 * قراءة الإعدادات لا ترمي استثناءً إذا كان الجدول غير موجود بعد (قبل الهجرة)،
 * بل تعيد القيمة الافتراضية — حتى لا تتعطل المنصة أثناء التحديث.
 */
class Setting extends Model
{
    public const PLATFORM_SUBSCRIPTION_KEY = 'platform_subscription_ends_at';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            return static::where('key', $key)->value('value') ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function set(string $key, ?string $value): void
    {
        if ($value === null || $value === '') {
            static::where('key', $key)->delete();
            return;
        }
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** تاريخ انتهاء اشتراك المنصة (null = بلا انتهاء). */
    public static function platformSubscriptionEndsAt(): ?Carbon
    {
        $raw = static::get(self::PLATFORM_SUBSCRIPTION_KEY);
        return $raw ? Carbon::parse($raw)->startOfDay() : null;
    }

    /** هل انتهى اشتراك المنصة؟ (تاريخ الانتهاء نفسه ما زال يوماً فعالاً). */
    public static function platformSubscriptionExpired(): bool
    {
        $ends = static::platformSubscriptionEndsAt();
        return $ends !== null && $ends->lt(today());
    }

    /** حالة اشتراك المنصة: none | active | expiring | expired */
    public static function platformSubscriptionStatus(): string
    {
        $ends = static::platformSubscriptionEndsAt();
        if ($ends === null) {
            return 'none';
        }
        if (static::platformSubscriptionExpired()) {
            return 'expired';
        }
        if ($ends->lte(today()->addDays(7))) {
            return 'expiring';
        }
        return 'active';
    }

    /** التسمية العربية لحالة اشتراك المنصة. */
    public static function platformSubscriptionStatusLabel(): string
    {
        return match (static::platformSubscriptionStatus()) {
            'active' => 'نشط',
            'expiring' => 'ينتهي قريباً',
            'expired' => 'منتهي',
            default => 'بدون انتهاء',
        };
    }
}
