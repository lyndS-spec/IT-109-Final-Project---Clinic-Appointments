<?php

namespace App\Services;

use App\Mail\AppointmentNotice;
use App\Models\Appointment;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Sends the Gmail email and the Calendar event, and records each attempt in
 * notification_logs. Every channel runs in its own try/catch, so one failing
 * (or both) can never undo or block a booking.
 *
 * Each method returns the channels that FAILED, e.g. ['calendar'].
 */
class AppointmentNotifier
{
    public function __construct(private GoogleCalendar $calendar)
    {
    }

    /** New booking: confirmation email + Calendar event. */
    public function sendConfirmation(Appointment $a): array
    {
        $failed = [];
        if (! $this->email($a, NotificationLog::TYPE_CONFIRMATION, false)) {
            $failed[] = 'gmail';
        }
        if (! $this->createEvent($a)) {
            $failed[] = 'calendar';
        }

        return $failed;
    }

    /** Cancelled: cancellation email + remove the Calendar event. */
    public function sendCancellation(Appointment $a): array
    {
        $failed = [];
        if (! $this->email($a, NotificationLog::TYPE_CANCELLATION, true)) {
            $failed[] = 'gmail';
        }

        // Only touch Calendar if an event was actually created for this booking.
        if ($a->calendar_event_id) {
            if (! $this->deleteEvent($a)) {
            $failed[] = 'calendar';
        }
        }

        return $failed;
    }

    /** Admin "Resend": repeat whatever applies to the appointment's current status. */
    public function retry(Appointment $a): array
    {
        if ($a->status === Appointment::STATUS_CANCELLED) {
            return $this->sendCancellation($a);
        }

        $failed = [];
        if (! $this->email($a, NotificationLog::TYPE_CONFIRMATION, false)) {
            $failed[] = 'gmail';
        }
        if (! $a->calendar_event_id) {
            if (! $this->createEvent($a)) {
            $failed[] = 'calendar';
        }
        }

        return $failed;
    }

    /** Remove the Calendar event when an admin deletes a booking. Never throws. */
    public function forgetEvent(Appointment $a): void
    {
        if ($a->calendar_event_id) {
            try {
                $this->calendar->deleteEvent($a->calendar_event_id);
            } catch (\Throwable $e) {
                Log::error('Calendar cleanup failed for '.$a->reference_code.': '.$e->getMessage());
            }
        }
    }

    // ---- channels ----

    private function email(Appointment $a, string $type, bool $cancelled): bool
    {
        return $this->run($a, NotificationLog::CHANNEL_GMAIL, $type, function () use ($a, $cancelled) {
            Mail::to($a->email)->send(new AppointmentNotice($a, $cancelled));
        });
    }

    private function createEvent(Appointment $a): bool
    {
        return $this->run($a, NotificationLog::CHANNEL_CALENDAR, NotificationLog::TYPE_CONFIRMATION, function () use ($a) {
            $id = $this->calendar->createEvent($a, $this->durationMinutes($a));
            $a->forceFill(['calendar_event_id' => $id])->save();
        });
    }

    private function deleteEvent(Appointment $a): bool
    {
        return $this->run($a, NotificationLog::CHANNEL_CALENDAR, NotificationLog::TYPE_CANCELLATION, function () use ($a) {
            $this->calendar->deleteEvent($a->calendar_event_id);
            $a->forceFill(['calendar_event_id' => null])->save();
        });
    }

    /** Write a "pending" row, run the job, then mark it sent or failed. */
    private function run(Appointment $a, string $channel, string $type, callable $job): bool
    {
        $log = null;

        try {
            $log = NotificationLog::create([
                'appointment_id' => $a->id,
                'channel' => $channel,
                'type' => $type,
                'status' => NotificationLog::STATUS_PENDING,
            ]);

            $job();

            $log->update(['status' => NotificationLog::STATUS_SENT, 'sent_at' => now(), 'error_message' => null]);

            return true;
        } catch (\Throwable $e) {
            Log::error("{$channel} {$type} failed for {$a->reference_code}: ".$e->getMessage());

            try {
                $log?->update(['status' => NotificationLog::STATUS_FAILED, 'error_message' => Str::limit($e->getMessage(), 500)]);
            } catch (\Throwable) {
            }

            return false;
        }
    }

    /** Length of the Calendar event = the doctor's slot length for that time of day. */
    private function durationMinutes(Appointment $a): int
    {
        $time = substr($a->appointment_time, 0, 5);

        $block = $a->doctor->schedules()
            ->where('day_of_week', $a->appointment_date->dayOfWeek)
            ->get()
            ->first(fn ($s) => substr($s->start_time, 0, 5) <= $time && $time < substr($s->end_time, 0, 5));

        return (int) ($block->slot_minutes ?? 30);
    }
}
