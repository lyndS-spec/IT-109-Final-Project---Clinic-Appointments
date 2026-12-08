@extends('layouts.app')
@section('title', 'Appointments')

@push('styles')
<style>
    .filters { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 18px; }
    .filters .field { margin: 0; min-width: 170px; }
    .filters input[type=date], .filters input[type=search] { width: 100%; padding: 5px 10px; border: 1px solid var(--line); border-radius: 6px; font: inherit; background: var(--field); }
    .badge-booked { background: var(--accent-soft); color: var(--accent-dark); }
    .badge-completed { background: var(--ok-soft); color: var(--ok); }
    .badge-cancelled { background: var(--danger-soft); color: var(--danger); }
    .badge-none { background: #eceeee; color: var(--muted); }
    .ns { display: block; margin-bottom: 3px; white-space: nowrap; }
    main, .bar { max-width: 1240px; }
    .appt-list { display: grid; gap: 14px; }
    .appt { display: grid; grid-template-columns: minmax(0, 1fr) 200px; background: var(--surface); border: 1px solid var(--line); border-radius: 12px; overflow: hidden; box-shadow: 0 2px 3px rgba(23,48,46,.07); }
    .appt-main { padding: 12px 20px; }
    .appt-top { display: flex; align-items: center; gap: 25px; padding-bottom: 10px; margin-bottom: 10px; border-bottom: 1px solid var(--line); }
    .appt-top .sep { width: 1.15px; align-self: stretch; background: var(--line); }
    .appt-ref { min-width: 150px; }
    .appt-when { min-width: 120px; }
    .appt-who { flex: 1; min-width: 0; }
    .appt-top .badge { font-size: .95rem; padding: 5px 16px; }
    .appt-info { display: grid; grid-template-columns: 1.15fr 1fr 1fr 1fr; gap: 24px; }

    /* Small details: light, regular weight */
    .lbl { color: var(--muted); font-size: .82rem; font-weight: 400; margin-bottom: 2px; }
    .v { font-weight: 600; color: var(--accent); word-break: break-word; }
    .appt-info .muted, .appt-top .muted { font-weight: 400; word-break: break-word; }

    /* The three things staff look for: reference number, patient, doctor */
    .v.key { font-weight: 800; }
    .appt-ref .v.key { color: var(--accent); font-size: 1.2rem; letter-spacing: .5px; line-height: 1.1; }
    .appt-who .v.key { color: var(--accent); font-size: 1.2rem; line-height: 1.25; text-transform: uppercase; }
    .appt-info .v.key { color: var(--accent); font-size: 1.15rem; line-height: 1.3; }

    .appt-side { background: var(--side); border-left: 1px solid var(--line); padding: 14px 16px; display: flex; flex-direction: column; justify-content: center; gap: 8px; }
    .appt-side form { margin: 0; }
    .appt-side .btn { width: 100%; text-align: center; white-space: nowrap; padding: 6px 8px; }
    .appt-side .row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    @media (max-width: 1000px) {
        .appt { grid-template-columns: 1fr; }
        .appt-side { border-left: 0; border-top: 1px solid var(--line); }
        .appt-top { flex-wrap: wrap; gap: 20px; }
        .appt-top .sep { display: none; }
        .appt-info { grid-template-columns: 1fr; gap: 20px; }
    }
    @media (max-width: 600px) { .appt-main { padding: 14px; } }
    .pager { margin-top: 16px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
</style>
@endpush

@section('content')
<div class="head">
    <div>
        <h1>Appointments</h1>
        <p class="sub">View, update, cancel and complete client appointments.</p>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-err"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<form method="GET" action="{{ route('admin.appointments.index') }}" class="filters">
    <div class="field">
        <label class="f" for="date">Date</label>
        <input type="date" id="date" name="date" value="{{ $filters['date'] ?? '' }}">
    </div>
    <div class="field">
        <label class="f" for="status">Status</label>
        <select id="status" name="status">
            <option value="">All statuses</option>
            @foreach (['booked' => 'Booked', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label class="f" for="q">Search</label>
        <input type="search" id="q" name="q" placeholder="Name, email or reference" value="{{ $filters['q'] ?? '' }}">
    </div>
    <button class="btn btn-primary" type="submit">Filter</button>
    <a class="btn" href="{{ route('admin.appointments.index') }}">Reset</a>
</form>

<div class="appt-list">
@forelse ($appointments as $a)
    @php
        $gmail = $a->notificationLogs->where('channel', 'gmail')->sortByDesc('id')->first();
        $cal = $a->notificationLogs->where('channel', 'calendar')->sortByDesc('id')->first();
        $nclass = fn ($log) => match ($log?->status) { 'sent' => 'badge-completed', 'failed' => 'badge-cancelled', default => 'badge-none' };
        $ntext = fn ($log) => match ($log?->status) { 'sent' => 'Sent', 'failed' => 'Failed', 'pending' => 'Pending', default => 'Not sent' };
    @endphp
    <article class="appt">
        <div class="appt-main">
            <div class="appt-top">
                <div class="appt-ref">
                    <div class="lbl">Reference</div>
                    <div class="v key">{{ $a->reference_code }}</div>
                </div>
                <div class="sep"></div>
                <div class="appt-when">
                    <div class="lbl">Date and time</div>
                    <div class="v">{{ $a->appointment_date->format('M j, Y') }}</div>
                    <div class="muted">{{ \App\Http\Controllers\Admin\DoctorController::fmt($a->appointment_time) }}</div>
                </div>
                <div class="sep"></div>
                <div class="appt-who">
                    <div class="lbl">Patient</div>
                    <div class="v key">{{ $a->patient_name }}</div>
                    <div class="muted">Booked by {{ $a->client_name }}</div>
                </div>
                <span class="badge badge-{{ $a->status }}">{{ ucfirst($a->status) }}</span>
            </div>

            <div class="appt-info">
                <div>
                    <div class="lbl">Doctor</div>
                    <div class="v key">{{ $a->doctor->name }}</div>
                    <div class="muted">{{ $a->doctor->specialization }}</div>
                </div>
                <div>
                    <div class="lbl">Contact</div>
                    <div class="v">{{ $a->contact_number }}</div>
                    <div class="muted">{{ $a->email }}</div>
                </div>
                <div>
                    <div class="lbl">Notifications</div>
                    <span class="ns">Gmail: <span class="badge {{ $nclass($gmail) }}">{{ $ntext($gmail) }}</span></span>
                    <span class="ns">Calendar: <span class="badge {{ $nclass($cal) }}">{{ $ntext($cal) }}</span></span>
                </div>
                <div>
                    <div class="lbl">Date booked</div>
                    <div class="v">{{ $a->created_at->format('M j, Y') }}</div>
                    <div class="muted">{{ $a->created_at->format('g:i A') }}</div>
                </div>
            </div>
        </div>

        <div class="appt-side">
            <div class="lbl">Actions</div>
            @if ($a->status === 'booked')
                <div class="row2">
                    <a class="btn btn-small" href="{{ route('admin.appointments.edit', $a) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.appointments.complete', $a) }}">
                        @csrf
                        <button class="btn btn-small" type="submit">Complete</button>
                    </form>
                </div>
                <div class="row2">
                    <form method="POST" action="{{ route('admin.appointments.cancel', $a) }}" onsubmit="return confirm('Cancel appointment {{ $a->reference_code }}?')">
                        @csrf
                        <button class="btn btn-small btn-danger" type="submit">Cancel</button>
                    </form>
                    <form method="POST" action="{{ route('admin.appointments.destroy', $a) }}" onsubmit="return confirm('Permanently delete appointment {{ $a->reference_code }}? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-small btn-danger" type="submit">Delete</button>
                    </form>
                </div>
            @else
                <a class="btn btn-small" href="{{ route('admin.appointments.edit', $a) }}">Edit</a>
                <form method="POST" action="{{ route('admin.appointments.destroy', $a) }}" onsubmit="return confirm('Permanently delete appointment {{ $a->reference_code }}? This cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-small btn-danger" type="submit">Delete</button>
                </form>
            @endif
        </div>
    </article>
@empty
    <div class="card muted">No appointments found.</div>
@endforelse
</div>

@if ($appointments->hasPages())
    <div class="pager">
        @if ($appointments->onFirstPage())
            <span class="btn btn-small muted">Previous</span>
        @else
            <a class="btn btn-small" href="{{ $appointments->previousPageUrl() }}">Previous</a>
        @endif
        <span class="muted">Page {{ $appointments->currentPage() }} of {{ $appointments->lastPage() }}</span>
        @if ($appointments->hasMorePages())
            <a class="btn btn-small" href="{{ $appointments->nextPageUrl() }}">Next</a>
        @else
            <span class="btn btn-small muted">Next</span>
        @endif
    </div>
@endif
@endsection
