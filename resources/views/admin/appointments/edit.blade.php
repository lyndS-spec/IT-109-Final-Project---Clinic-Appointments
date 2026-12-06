@extends('layouts.app')
@section('title', 'Edit appointment')

@push('styles')
<style>
    .wrap { max-width: 820px; }
    textarea { width: 100%; padding: 9px 10px; border: 1px solid var(--line); border-radius: 6px; font: inherit; resize: vertical; }
    input[type=tel] { width: 100%; padding: 9px 10px; border: 1px solid var(--line); border-radius: 6px; font: inherit; }
    .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 20px; }
    .summary div span { display: block; color: var(--muted); font-size: .9rem; font-weight: 600; }
    .badge-booked { background: var(--accent-soft); color: var(--accent-dark); }
    .badge-completed { background: var(--ok-soft); color: var(--ok); }
    .badge-cancelled { background: var(--danger-soft); color: var(--danger); }
    .st-sent { color: var(--ok); font-weight: 600; }
    .st-failed { color: var(--danger); font-weight: 600; }
    .st-pending { color: var(--muted); font-weight: 600; }
</style>
@endpush

@section('content')
<div class="wrap">
    <div class="head"><div>
        <h1>Edit appointment {{ $appointment->reference_code }}</h1>
        <p class="sub">Only contact details can be corrected. To change the date, time or doctor, cancel this appointment and book a new one.</p>
    </div></div>

    @if ($errors->any())
        <div class="alert alert-err"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="card" style="margin-bottom:20px">
        <div class="summary">
            <div><span>Doctor</span>{{ $appointment->doctor->name }}</div>
            <div><span>Date</span>{{ $appointment->appointment_date->format('l, F j, Y') }}</div>
            <div><span>Time</span>{{ $time }}</div>
            <div><span>Status</span><span class="badge badge-{{ $appointment->status }}">{{ ucfirst($appointment->status) }}</span></div>
            <div><span>Date booked</span>{{ $appointment->created_at->format('M j, Y') }} at {{ $appointment->created_at->format('g:i A') }}</div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.appointments.update', $appointment) }}" class="card">
        @csrf
        @method('PUT')
        <div class="grid2">
            <div class="field">
                <label class="f" for="client_name">Client's full name</label>
                <input type="text" id="client_name" name="client_name" required maxlength="255" value="{{ old('client_name', $appointment->client_name) }}">
            </div>
            <div class="field">
                <label class="f" for="patient_name">Patient's full name</label>
                <input type="text" id="patient_name" name="patient_name" required maxlength="255" value="{{ old('patient_name', $appointment->patient_name) }}">
            </div>
            <div class="field">
                <label class="f" for="email">Email</label>
                <input type="email" id="email" name="email" required maxlength="255" value="{{ old('email', $appointment->email) }}">
            </div>
            <div class="field">
                <label class="f" for="contact_number">Contact number</label>
                <input type="tel" id="contact_number" name="contact_number" required maxlength="20" value="{{ old('contact_number', $appointment->contact_number) }}">
            </div>
        </div>
        <div class="field">
            <label class="f" for="address">Address</label>
            <textarea id="address" name="address" rows="2" required maxlength="255">{{ old('address', $appointment->address) }}</textarea>
        </div>
        <div class="actions">
            <button class="btn btn-primary" type="submit">Save changes</button>
            <a class="btn" href="{{ route('admin.appointments.index') }}">Back to list</a>
        </div>
    </form>

    <div class="card" style="margin-top:20px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
            <strong>Notification history</strong>
            @if ($appointment->status !== 'completed')
                <form method="POST" action="{{ route('admin.appointments.resend', $appointment) }}">
                    @csrf
                    <button class="btn btn-small" type="submit">Resend notifications</button>
                </form>
            @endif
        </div>
        @if ($appointment->notificationLogs->isEmpty())
            <p class="muted" style="margin:8px 0 0">No notifications recorded yet.</p>
        @else
            @php
                // The newest log of each channel tells us whether that channel is currently failing.
                $latest = $appointment->notificationLogs->sortByDesc('id')->unique('channel')->keyBy('channel');
            @endphp
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Channel</th><th>Type</th><th>Status</th><th>When</th><th>Error</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($appointment->notificationLogs->sortByDesc('id') as $log)
                        <tr>
                            <td>{{ ucfirst($log->channel) }}</td>
                            <td>{{ ucfirst($log->type) }}</td>
                            <td class="st-{{ $log->status }}">{{ ucfirst($log->status) }}</td>
                            <td class="nw">{{ ($log->sent_at ?? $log->created_at)->format('M j, Y g:i A') }}</td>
                            <td class="muted">{{ $log->error_message ?? '-' }}</td>
                            <td class="nw">
                                @if ($log->status === 'failed' && $appointment->status !== 'completed' && optional($latest->get($log->channel))->id === $log->id)
                                    <form method="POST" action="{{ route('admin.appointments.resend.channel', [$appointment, $log->channel]) }}">
                                        @csrf
                                        <button class="btn btn-small" type="submit">Resend {{ $log->channel === 'gmail' ? 'email' : 'Calendar' }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
