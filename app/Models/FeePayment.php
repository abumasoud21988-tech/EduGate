<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeePayment extends Model
{
    public const METHODS = [
        'cash' => 'نقداً',
        'bank_transfer' => 'تحويل بنكي',
        'card' => 'بطاقة',
        'other' => 'أخرى',
    ];

    protected $fillable = ['fee_charge_id', 'student_id', 'amount', 'method', 'reference', 'received_by', 'paid_at', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function charge()
    {
        return $this->belongsTo(FeeCharge::class, 'fee_charge_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public static function methodLabel(string $method): string
    {
        return self::METHODS[$method] ?? $method;
    }
}
