<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\DoctorController;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\AppointmentNotifier;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Public side: no login. Book an appointment and view the confirmation. */
class BookingController extends Controller
{
    /** How far ahead a client may book. */
    private const MAX_DAYS_AHEAD = 60;

    // Booking form
    public function create()
    {
        return view('public.book', [
            'minDate' => today()->toDateString(),
            'maxDate' => today()->addDays(self::MAX_DAYS_AHEAD)->toDateString(),
        ]);
    }

    /** JSON: every active doctor with their status on the chosen date. */
    public function doctors(Request $request): JsonResponse
    {
        $date = $this->parseDate($request->query('date'));
        if (! $date) {
            return response()->json(['doctors' => []]);
        }

        $doctors = Doctor::where('is_active', true)->orderBy('name')->get()
            ->map(fn (Doctor $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'specialization' => $d->specialization,
                'status' => $d->dayStatus($date), // available | full | unavailable
            ]);

        return response()->json(['doctors' => $doctors]);
    }

    /** JSON: the slots for one doctor on one date, with open/taken flags. */
    public function slots(Request $request): JsonResponse
    {
        $date = $this->parseDate($request->query('date'));
        $doctor = Doctor::where('is_active', true)->find($request->query('doctor_id'));

        if (! $date || ! $doctor) {
            return response()->json(['status' => 'unavailable', 'open' => 0, 'slots' => []]);
        }

        $slots = collect($doctor->slotsFor($date))->map(fn ($s) => [
            'time' => $s['time'],
            'label' => DoctorController::fmt($s['time']),
            'available' => $s['available'],
        ]);

        return response()->json([
            'status' => $doctor->dayStatus($date),
            'open' => $slots->where('available', true)->count(),
            'slots' => $slots->values(),
        ]);
    }

    // CREATE: the "Book Appointment" button
    public function store(Request $request)
    {
        $data = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'patient_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'contact_number' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['required', 'string', 'max:255'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'appointment_date' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.today()->addDays(self::MAX_DAYS_AHEAD)->toDateString(),
            ],
            'appointment_time' => ['required', 'date_format:H:i'],
        ], [
            'contact_number.regex' => 'Enter a valid contact number (digits, spaces, + or - only).',
            'appointment_date.after_or_equal' => 'Choose today or a later date.',
            'appointment_date.before_or_equal' => 'Appointments can only be booked up to '.self::MAX_DAYS_AHEAD.' days ahead.',
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $data['appointment_date'])->startOfDay();
        $doctor = Doctor::where('is_active', true)->find($data['doctor_id']);

        // Re-check on the server: never trust what the browser says is open.
        if (! $doctor || ! in_array($data['appointment_time'], $doctor->availableSlots($date), true)) {
            return back()->withInput()->withErrors([
                'appointment_time' => 'That time is not available. Please pick another slot.',
            ]);
        }

        try {
            $appointment = Appointment::create([
                'client_name' => $data['client_name'],
                'patient_name' => $data['patient_name'],
                'email' => $data['email'],
                'contact_number' => $data['contact_number'],
                'address' => $data['address'],
                'doctor_id' => $doctor->id,
                'appointment_date' => $date->toDateString(),
                'appointment_time' => $data['appointment_time'],
            ]);
        } catch (QueryException $e) {
            // 1062 = duplicate entry: someone booked this exact slot a moment ago.
            if (($e->errorInfo[1] ?? null) === 1062) {
                return back()->withInput()->withErrors([
                    'appointment_time' => 'Sorry, that slot was just taken. Please pick another one.',
                ]);
            }
            throw $e;
        }

        // The booking is saved. Notifications must never be able to undo it.
        $this->sendNotifications($appointment);

        return redirect()->route('booking.show', $appointment->cancel_token);
    }

    // READ: confirmation page. The long random token acts as the secret link.
    public function show(string $token)
    {
        $appointment = Appointment::with('doctor')->where('cancel_token', $token)->firstOrFail();

        return view('public.confirmation', [
            'appointment' => $appointment,
            'time' => DoctorController::fmt($appointment->appointment_time),
            'canCancel' => $appointment->isCancellable(),
        ]);
    }

    // UPDATE (cancel), step 1: ask "are you sure?"
    public function cancelForm(string $token)
    {
        $appointment = Appointment::with('doctor')->where('cancel_token', $token)->firstOrFail();

        if (! $appointment->isCancellable()) {
            return redirect()->route('booking.show', $token)->withErrors([
                'cancel' => $this->whyNotCancellable($appointment),
            ]);
        }

        return view('public.cancel', [
            'appointment' => $appointment,
            'time' => DoctorController::fmt($appointment->appointment_time),
        ]);
    }

    // UPDATE (cancel), step 2: do it. The secret token is the only "login" needed.
    public function cancel(string $token)
    {
        $appointment = Appointment::where('cancel_token', $token)->firstOrFail();

        if (! $appointment->isCancellable()) {
            return redirect()->route('booking.show', $token)->withErrors([
                'cancel' => $this->whyNotCancellable($appointment),
            ]);
        }

        $appointment->markCancelled(); // frees the slot for other clients

        $this->sendCancellationNotifications($appointment);

        return redirect()->route('booking.show', $token)->with('status', 'Your appointment has been cancelled.');
    }

    private function whyNotCancellable(Appointment $appointment): string
    {
        return match (true) {
            $appointment->status === Appointment::STATUS_CANCELLED => 'This appointment is already cancelled.',
            $appointment->status === Appointment::STATUS_COMPLETED => 'This appointment is already completed and can no longer be cancelled.',
            default => 'This appointment has already started or passed, so it can no longer be cancelled online.',
        };
    }

    /** Gmail confirmation + Calendar event. Each is logged separately and can never undo the booking. */
    private function sendNotifications(Appointment $appointment): void
    {
        try {
            app(AppointmentNotifier::class)->sendConfirmation($appointment);
        } catch (\Throwable $e) {
            Log::error('Notification failed for '.$appointment->reference_code.': '.$e->getMessage());
        }
    }

    /** Gmail cancellation notice + remove the Calendar event. */
    private function sendCancellationNotifications(Appointment $appointment): void
    {
        try {
            app(AppointmentNotifier::class)->sendCancellation($appointment);
        } catch (\Throwable $e) {
            Log::error('Cancellation notice failed for '.$appointment->reference_code.': '.$e->getMessage());
        }
    }

    private function parseDate(?string $value): ?Carbon
    {
        try {
            $date = Carbon::createFromFormat('Y-m-d', (string) $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        if ($date->lt(today()) || $date->gt(today()->addDays(self::MAX_DAYS_AHEAD))) {
            return null;
        }

        return $date;
    }
}
