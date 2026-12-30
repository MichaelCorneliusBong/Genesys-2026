<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityWarning extends Model
{
    public const EVENTS = [
        'login_otp_brute_force' => 'Failed Login OTP (Brute Force)',
        'register_otp_brute_force' => 'Failed Register OTP (Brute Force)',
        'password_reset_otp_brute_force' => 'Failed Password Reset OTP (Brute Force)',
        'failed_login_brute_force' => 'Failed Login Attempts (Brute Force)',
    ];

    protected $fillable = [
        'user_id',
        'event',
        'severity',
        'email',
        'ip_address',
        'description',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function report(string $event, ?User $user = null, ?string $email = null, ?string $description = null, string $severity = 'high'): self
    {
        return static::create([
            'user_id' => $user?->id,
            'event' => $event,
            'severity' => $severity,
            'email' => $email ?? $user?->email,
            'ip_address' => request()?->ip(),
            'description' => $description ?? (static::EVENTS[$event] ?? $event),
        ]);
    }

    public function getEventLabelAttribute(): string
    {
        return static::EVENTS[$this->event] ?? str($this->event)->headline()->toString();
    }
}
