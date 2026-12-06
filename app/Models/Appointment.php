<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Appointment extends Model
{
    public const STATUS_BOOKED = 'booked';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'client_name', 'patient_name', 'email', 'contact_number', 'address',
        'doctor_id', 'appointment_date', 'appointment_time', 'status',
        'calendar_event_id', 'cancelled_at',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment) {
            $appointment->status = $appointment->status ?: self::STATUS_BOOKED;
            $appointment->cancel_token = $appointment->cancel_token ?: Str::random(40);

            if (! $appointment->reference_code) {
                do {
                    $code = 'CLN-' . strtoupper(Str::random(6));
                } while (static::where('reference_code', $code)->exists());

                $appointment->reference_code = $code;
            }
        });
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /** Date + time combined, in the app timezone. */
    public function startsAt(): Carbon
    {
        return $this->appointment_date->copy()->setTimeFromTimeString($this->appointment_time);
    }

    public function isCancellable(): bool
    {
        return $this->status === self::STATUS_BOOKED && $this->startsAt()->isFuture();
    }

    public function markCancelled(): void
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);
    }
}
