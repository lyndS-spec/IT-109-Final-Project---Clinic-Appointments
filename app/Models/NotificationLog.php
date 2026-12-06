<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    public const CHANNEL_GMAIL = 'gmail';
    public const CHANNEL_CALENDAR = 'calendar';

    public const TYPE_CONFIRMATION = 'confirmation';
    public const TYPE_CANCELLATION = 'cancellation';
    public const TYPE_REMINDER = 'reminder';

    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    protected $fillable = ['appointment_id', 'channel', 'type', 'status', 'error_message', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
