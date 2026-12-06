<?php

namespace App\Mail;

use App\Http\Controllers\Admin\DoctorController;
use App\Models\Appointment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** One email class for both messages: "confirmed" and "cancelled". */
class AppointmentNotice extends Mailable
{
    public function __construct(public Appointment $appointment, public bool $cancelled = false)
    {
    }

    public function envelope(): Envelope
    {
        $subject = $this->cancelled
            ? 'Appointment cancelled: '.$this->appointment->reference_code
            : 'Appointment confirmed: '.$this->appointment->reference_code;

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $a = $this->appointment->loadMissing('doctor');

        return new Content(
            view: 'emails.appointment',
            with: [
                'appointment' => $a,
                'cancelled' => $this->cancelled,
                'rows' => [
                    'Reference code' => $a->reference_code,
                    'Patient' => $a->patient_name,
                    'Doctor' => $a->doctor->name.' - '.$a->doctor->specialization,
                    'Date' => $a->appointment_date->format('l, F j, Y'),
                    'Time' => DoctorController::fmt($a->appointment_time),
                    'Date booked' => $a->created_at->format('F j, Y').' at '.$a->created_at->format('g:i A'),
                ],
                'viewUrl' => route('booking.show', $a->cancel_token),
                'cancelUrl' => route('booking.cancel.form', $a->cancel_token),
                'bookUrl' => route('booking.create'),
                'clinic' => config('app.name'),
            ],
        );
    }
}
