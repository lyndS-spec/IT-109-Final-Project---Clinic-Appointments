@extends('layouts.app')
@section('title', 'Appointment booked')

@push('styles')
<style>
    .confirm { max-width: 640px; margin: 0 auto; }
    .ref { font-size: 1.5rem; font-weight: 700; letter-spacing: .04em; color: var(--accent-dark); }
    dl.details { display: grid; grid-template-columns: 150px 1fr; gap: 10px 16px; margin: 20px 0 0; }
    dl.details dt { color: var(--muted); font-weight: 600; }
    dl.details dd { margin: 0; }
    .notice { margin-top: 20px; padding: 14px 16px; border-radius: 6px; background: #fff4d6; color: #5c3d00; border: 1px solid #f0d58a; }
    .notice strong { display: block; margin-bottom: 2px; }
    .badge-cancelled { background: var(--danger-soft); color: var(--danger); }
    @media (max-width: 520px) { dl.details { grid-template-columns: 1fr; gap: 2px; } dl.details dd { margin-bottom: 10px; } }
</style>
@endpush

@section('content')
<div class="confirm">
    @if ($errors->any())
        <div class="alert alert-err"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @if ($appointment->status === 'cancelled')
        <div class="alert alert-err">This appointment has been cancelled.</div>
    @else
        <div class="alert alert-ok">Your appointment has been successfully booked. Please keep your reference code.</div>
    @endif

    <div class="card">
        <div class="muted">Reference code</div>
        <div class="ref">{{ $appointment->reference_code }}</div>

        <dl class="details">
            <dt>Status</dt>
            <dd><span class="badge {{ $appointment->status === 'cancelled' ? 'badge-cancelled' : 'badge-on' }}">{{ ucfirst($appointment->status) }}</span></dd>
            <dt>Doctor</dt>
            <dd>{{ $appointment->doctor->name }}<br><span class="muted">{{ $appointment->doctor->specialization }}</span></dd>
            <dt>Date</dt>
            <dd>{{ $appointment->appointment_date->format('l, F j, Y') }}</dd>
            <dt>Time</dt>
            <dd>{{ $time }}</dd>
            <dt>Patient</dt>
            <dd>{{ $appointment->patient_name }}</dd>
            <dt>Booked by</dt>
            <dd>{{ $appointment->client_name }}</dd>
            <dt>Email</dt>
            <dd>{{ $appointment->email }}</dd>
            <dt>Contact number</dt>
            <dd>{{ $appointment->contact_number }}</dd>
            <dt>Address</dt>
            <dd>{{ $appointment->address }}</dd>
            <dt>Date booked</dt>
            <dd>{{ $appointment->created_at->format('F j, Y') }} at {{ $appointment->created_at->format('g:i A') }}</dd>
        </dl>
    </div>

    @if ($appointment->status !== 'cancelled')
        <div class="notice" role="note">
            <strong>Important reminder</strong>
            Once submitted, this appointment cannot be edited or rescheduled. If you need a different
            date or time, please cancel this appointment and book a new one. You may cancel using the
            button below or the cancellation link in your confirmation email.
        </div>
    @endif

    <div class="actions" style="margin-top:20px">
        <a class="btn" href="{{ route('booking.create') }}">Book another appointment</a>
        @if ($canCancel)
            <a class="btn btn-danger" href="{{ route('booking.cancel.form', $appointment->cancel_token) }}">Cancel this appointment</a>
        @endif
    </div>
</div>
@endsection
