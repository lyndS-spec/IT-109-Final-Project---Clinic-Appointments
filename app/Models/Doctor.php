<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    public const DAY_AVAILABLE = 'available';
    public const DAY_FULL = 'full';
    public const DAY_UNAVAILABLE = 'unavailable'; // inactive doctor or no schedule that day

    protected $fillable = ['name', 'specialization', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Slots for one date, e.g. [['time' => '08:00', 'available' => true], ...].
     * Availability is COMPUTED from the weekly schedule and existing bookings;
     * it is never stored in the database.
     */
    public function slotsFor(Carbon $date): array
    {
        if (! $this->is_active) {
            return [];
        }

        $date = $date->copy()->startOfDay();

        $taken = $this->appointments()
            ->where('status', Appointment::STATUS_BOOKED)
            ->whereDate('appointment_date', $date->toDateString())
            ->pluck('appointment_time')
            ->map(fn ($t) => Carbon::parse($t)->format('H:i'))
            ->all();

        $blocks = $this->schedules()
            ->where('day_of_week', $date->dayOfWeek)
            ->orderBy('start_time')
            ->get();

        $slots = [];

        foreach ($blocks as $block) {
            $cursor = $date->copy()->setTimeFromTimeString($block->start_time);
            $end = $date->copy()->setTimeFromTimeString($block->end_time);

            while ($cursor->copy()->addMinutes($block->slot_minutes)->lte($end)) {
                $time = $cursor->format('H:i');
                $isPast = $cursor->lte(now()); // app timezone (Asia/Manila)

                $slots[] = [
                    'time' => $time,
                    'available' => ! $isPast && ! in_array($time, $taken, true),
                ];

                $cursor->addMinutes($block->slot_minutes);
            }
        }

        return $slots;
    }

    /** Only the open slots, as 'H:i' strings. */
    public function availableSlots(Carbon $date): array
    {
        return array_values(array_map(
            fn ($slot) => $slot['time'],
            array_filter($this->slotsFor($date), fn ($slot) => $slot['available'])
        ));
    }

    /** available | full | unavailable, for the booking form's status badge. */
    public function dayStatus(Carbon $date): string
    {
        $slots = $this->slotsFor($date);

        if (empty($slots)) {
            return self::DAY_UNAVAILABLE;
        }

        foreach ($slots as $slot) {
            if ($slot['available']) {
                return self::DAY_AVAILABLE;
            }
        }

        return self::DAY_FULL;
    }
}
