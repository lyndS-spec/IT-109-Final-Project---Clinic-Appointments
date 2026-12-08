<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AppointmentNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AppointmentController extends Controller
{
    // READ (list) with filters
    public function index(Request $request)
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:booked,cancelled,completed'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $appointments = Appointment::with(['doctor', 'notificationLogs'])
            ->when($filters['date'] ?? null, fn ($q, $d) => $q->whereDate('appointment_date', $d))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($w) => $w
                    ->where('patient_name', 'like', "%{$term}%")
                    ->orWhere('client_name', 'like', "%{$term}%")
                    ->orWhere('reference_code', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            })
            ->orderByDesc('appointment_date')
            ->orderBy('appointment_time')
            ->paginate(15)
            ->withQueryString();

        return view('admin.appointments.index', compact('appointments', 'filters'));
    }

    // UPDATE (form): only contact details can be fixed. Date, time and doctor cannot change.
    public function edit(Appointment $appointment)
    {
        $appointment->load(['doctor', 'notificationLogs']);

        return view('admin.appointments.edit', [
            'appointment' => $appointment,
            'time' => DoctorController::fmt($appointment->appointment_time),
        ]);
    }

    // UPDATE (save)
    public function update(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'patient_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'contact_number' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['required', 'string', 'max:255'],
        ], [
            'contact_number.regex' => 'Enter a valid contact number (digits, spaces, + or - only).',
        ]);

        $appointment->update($data);

        return redirect()->route('admin.appointments.index')->with('status', 'Appointment details updated.');
    }

    // UPDATE (status): cancel
    public function cancel(Appointment $appointment, AppointmentNotifier $notifier)
    {
        if ($appointment->status !== Appointment::STATUS_BOOKED) {
            return back()->withErrors(['action' => 'Only booked appointments can be cancelled.']);
        }

        $appointment->markCancelled();

        $failed = [];
        try {
            $failed = $notifier->sendCancellation($appointment);
        } catch (\Throwable $e) {
            Log::error('Cancellation notice failed for '.$appointment->reference_code.': '.$e->getMessage());
            $failed = ['gmail', 'calendar'];
        }

        return back()->with('status', "Appointment {$appointment->reference_code} cancelled.".$this->failureNote($failed));
    }

    // UPDATE (status): mark completed after the visit
    public function complete(Appointment $appointment)
    {
        if ($appointment->status !== Appointment::STATUS_BOOKED) {
            return back()->withErrors(['action' => 'Only booked appointments can be marked completed.']);
        }

        $appointment->update(['status' => Appointment::STATUS_COMPLETED]);

        return back()->with('status', "Appointment {$appointment->reference_code} marked completed.");
    }

    // Resend the email / retry the Calendar event after a failure
    public function resend(Appointment $appointment, AppointmentNotifier $notifier)
    {
        if ($appointment->status === Appointment::STATUS_COMPLETED) {
            return back()->withErrors(['action' => 'Completed appointments do not send notifications.']);
        }

        $failed = [];
        try {
            $failed = $notifier->retry($appointment);
        } catch (\Throwable $e) {
            Log::error('Resend failed for '.$appointment->reference_code.': '.$e->getMessage());
            $failed = ['gmail', 'calendar'];
        }

        if ($failed) {
            return back()->withErrors(['action' => 'Some notifications still failed.'.$this->failureNote($failed)]);
        }

        return back()->with('status', "Notifications for {$appointment->reference_code} were sent.");
    }

    // Retry ONE failed channel (gmail or calendar) without touching the other
    public function resendChannel(Appointment $appointment, string $channel, AppointmentNotifier $notifier)
    {
        if (! in_array($channel, ['gmail', 'calendar'], true)) {
            abort(404);
        }

        if ($appointment->status === Appointment::STATUS_COMPLETED) {
            return back()->withErrors(['action' => 'Completed appointments do not send notifications.']);
        }

        $label = $channel === 'gmail' ? 'Email' : 'Calendar';

        try {
            $ok = $notifier->retryChannel($appointment, $channel);
        } catch (\Throwable $e) {
            Log::error("Retry {$channel} failed for ".$appointment->reference_code.': '.$e->getMessage());
            $ok = false;
        }

        if (! $ok) {
            return back()->withErrors(['action' => "{$label} notification for {$appointment->reference_code} still failed. See the Error column for the reason."]);
        }

        return back()->with('status', "{$label} notification for {$appointment->reference_code} was sent.");
    }

    // DELETE (admin only). Notification logs are removed by the foreign key cascade.
    public function destroy(Appointment $appointment, AppointmentNotifier $notifier)
    {
        $code = $appointment->reference_code;
        $notifier->forgetEvent($appointment); // don't leave an orphan event on the Calendar
        $appointment->delete();

        return redirect()->route('admin.appointments.index')->with('status', "Appointment {$code} deleted.");
    }

    private function failureNote(array $failed): string
    {
        if (! $failed) {
            return '';
        }

        $names = collect($failed)->map(fn ($c) => $c === 'gmail' ? 'email' : 'Calendar')->implode(' and ');

        return " The {$names} notification failed. Open Edit to see why, then use Resend.";
    }
}
