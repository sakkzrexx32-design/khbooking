<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'cancelled'];

    protected $fillable = [
        'reference', 'villa_id', 'guest_name', 'phone', 'email', 'check_in', 'check_out', 'guests',
        'event_type', 'notes', 'total_price', 'status', 'locale', 'deposit_amount', 'deposit_paid_at', 'user_id',
        'deposit_proof_path', 'deposit_proof_type', 'deposit_proof_at', 'confirmed_at', 'deposit_reminded_at',
    ];

    protected $casts = [
        'check_in' => 'date', 'check_out' => 'date', 'total_price' => 'decimal:2', 'confirmed_at' => 'datetime', 'deposit_reminded_at' => 'datetime',
        'deposit_amount' => 'decimal:2', 'deposit_paid_at' => 'datetime', 'deposit_proof_at' => 'datetime',
    ];

    public function villa()
    {
        return $this->belongsTo(Villa::class);
    }

    public function scopeOverlapping($query, $checkIn, $checkOut)
    {
        return $query->where('check_in', '<', $checkOut)->where('check_out', '>', $checkIn);
    }

    public static function money($value): string
    {
        $value = (float) $value;

        return '$'.number_format($value, fmod($value, 1) == 0.0 ? 0 : 2);
    }

    public function nights(): int
    {
        return (int) $this->check_in->diffInDays($this->check_out);
    }

    public function depositDue(): float
    {
        return round((float) $this->total_price * Setting::depositPercent() / 100, 2);
    }

    public function canPayDeposit(): bool
    {
        return $this->status === 'confirmed' && ! $this->deposit_paid_at && $this->depositDue() >= 0.5;
    }
}
