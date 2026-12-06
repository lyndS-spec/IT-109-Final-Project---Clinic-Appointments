@extends('layouts.app')
@section('title', 'Cancel appointment')

@push('styles')
<style>
    .confirm { max-width: 640px; margin: 0 auto; }
    dl.details { display: grid; grid-template-columns: 150px 1fr; gap: 10px 16px; margin: 16px 0 0; }
    dl.details dt { color: var(--muted); font-weight: 600; }
    dl.details dd { margin: 0; }
    @media (max-width: 520px) { dl.details { grid-template-columns: 1fr; gap: 2px; } dl.details dd { margin-bottom: 10px; } }
</style>
@endpush

@section('content')
<div class="confirm">
    <div class="head"><div>
        <h1>Cancel this appointment?</h1>
        <p class="sub">Please review the appointment below before confirming the cancellation.</p>
    </div></div>

    <div class="card">
        <div class="muted">Reference code</div>
        <strong>{{ $appointment->reference_code }}</strong>
        <dl class="details">
            <dt>Doctor</dt><dd>{{ $appointment->doctor->name }}</dd>
            <dt>Date</dt><dd>{{ $appointment->appointment_date->format('l, F j, Y') }}</dd>
            <dt>Time</dt><dd>{{ $time }}</dd>
            <dt>Patient</dt><dd>{{ $appointment->patient_name }}</dd>
        </dl>
    </div>

    <p class="muted" style="margin-top:16px">Cancelling releases this time slot to other clients. To book again, you will need to submit a new appointment.</p>

    <form method="POST" action="{{ route('booking.cancel', $appointment->cancel_token) }}" class="actions" style="margin-top:12px">
        @csrf
        <button type="submit" class="btn btn-primary" style="background:var(--danger);border-color:var(--danger)">Yes, cancel appointment</button>
        <a class="btn" href="{{ route('booking.show', $appointment->cancel_token) }}">Keep appointment</a>
    </form>
</div>
@endsection
