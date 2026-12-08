@extends('layouts.app')
@section('title', 'Book an appointment')

@push('styles')
<style>
    .book { max-width: 820px; margin: 0 auto; }
    .legend { font-weight: 700; margin: 26px 0 12px; font-size: 1.05rem; }
    .legend:first-of-type { margin-top: 0; }
    .slots { display: grid; grid-template-columns: repeat(auto-fill, minmax(112px, 1fr)); gap: 10px; margin-top: 10px; }
    .slot input { position: absolute; opacity: 0; pointer-events: none; }
    .slot span { display: block; text-align: center; padding: 9px 6px; border: 1px solid var(--line);
                 border-radius: 6px; background: var(--field); font-weight: 600; cursor: pointer; }
    .slot input:checked + span { background: var(--accent); border-color: var(--accent); color: #fff; }
    .slot input:focus-visible + span { outline: 3px solid #86c9c4; outline-offset: 1px; }
    .slot.taken span { background: #d3dfdb; color: #6f817d; text-decoration: line-through; cursor: not-allowed; }
    .badge-full { background: var(--danger-soft); color: var(--danger); }
    .badge-warn { background: #fff4d6; color: #8a5a00; }
    .hint { margin-top: 8px; }
    textarea { width: 100%; padding: 9px 10px; border: 1px solid var(--line); border-radius: 6px; font: inherit; background: var(--field); resize: vertical; }
    textarea:focus { outline: 3px solid #86c9c4; outline-offset: 1px; }
    input[type=date], input[type=tel] { width: 100%; padding: 9px 10px; border: 1px solid var(--line); border-radius: 6px; font: inherit; background: var(--field); }
    input[type=date]:focus, input[type=tel]:focus { outline: 3px solid #86c9c4; outline-offset: 1px; }
    .same { margin-top: 8px; font-weight: 400; }
    .same input { width: 16px; height: 16px; }
    .submit { margin-top: 26px; }
    .submit .btn { padding: 12px 26px; font-size: 1.05rem; }
</style>
@endpush

@section('content')
<div class="book">
    <div class="head"><div>
        <h1>Book an appointment</h1>
        <p class="sub">Select a date and doctor, choose an available time, then provide the client and patient information.</p>
    </div></div>

    @if ($errors->any())
        <div class="alert alert-err">
            <strong>Please fix the following:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('booking.store') }}" class="card" novalidate>
        @csrf

        <div class="legend">1. Appointment Details</div>
        <div class="grid2">
            <div class="field">
                <label class="f" for="appointment_date">Preferred date of checkup</label>
                <input type="date" id="appointment_date" name="appointment_date" required
                       min="{{ $minDate }}" max="{{ $maxDate }}" value="{{ old('appointment_date') }}">
            </div>
            <div class="field">
                <label class="f" for="doctor_id">Doctor</label>
                <select id="doctor_id" name="doctor_id" required disabled>
                    <option value="">Pick a date first</option>
                </select>
            </div>
        </div>

        <div id="day-status" class="hint"></div>
        <div id="slots" class="slots" role="radiogroup" aria-label="Available times"></div>
        @error('appointment_time')<div class="err">{{ $message }}</div>@enderror

        <div class="legend">2. Client and Patient Information</div>
        <div class="grid2">
            <div class="field">
                <label class="f" for="client_name">Client's full name (person booking)</label>
                <input type="text" id="client_name" name="client_name" value="{{ old('client_name') }}" required maxlength="255" autocomplete="name">
            </div>
            <div class="field">
                <label class="f" for="patient_name">Patient's full name (person to be seen by the doctor)</label>
                <input type="text" id="patient_name" name="patient_name" value="{{ old('patient_name') }}" required maxlength="255">
                <label class="check same"><input type="checkbox" id="same"> The client is also the patient</label>
            </div>
            <div class="field">
                <label class="f" for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
                <div class="muted hint">The appointment confirmation will be sent to this email address.</div>
            </div>
            <div class="field">
                <label class="f" for="contact_number">Contact number</label>
                <input type="tel" id="contact_number" name="contact_number" value="{{ old('contact_number') }}" required maxlength="20" autocomplete="tel" placeholder="09XX XXX XXXX">
            </div>
        </div>
        <div class="field">
            <label class="f" for="address">Address</label>
            <textarea id="address" name="address" rows="2" required maxlength="255" autocomplete="street-address">{{ old('address') }}</textarea>
        </div>

        <div class="submit">
            <button type="submit" class="btn btn-primary" id="book-btn">Book Appointment</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const urls = { doctors: @json(route('booking.doctors')), slots: @json(route('booking.slots')) };
    const oldDoctor = @json(old('doctor_id'));
    const oldTime = @json(old('appointment_time'));

    const dateEl = document.getElementById('appointment_date');
    const doctorEl = document.getElementById('doctor_id');
    const slotsEl = document.getElementById('slots');
    const statusEl = document.getElementById('day-status');

    const STATUS_TEXT = { available: 'Available', full: 'Fully booked', unavailable: 'Not working that day' };

    function getJson(url, params) {
        return fetch(url + '?' + new URLSearchParams(params), { headers: { 'Accept': 'application/json' } })
            .then(r => r.json());
    }

    function clearSlots() { slotsEl.innerHTML = ''; statusEl.innerHTML = ''; }

    function loadDoctors(keepId) {
        clearSlots();
        if (!dateEl.value) {
            doctorEl.disabled = true;
            doctorEl.innerHTML = '<option value="">Pick a date first</option>';
            return Promise.resolve();
        }
        return getJson(urls.doctors, { date: dateEl.value }).then(data => {
            doctorEl.innerHTML = '';
            const first = document.createElement('option');
            first.value = '';
            first.textContent = data.doctors.length ? 'Choose a doctor' : 'No doctors available';
            doctorEl.appendChild(first);

            data.doctors.forEach(d => {
                const o = document.createElement('option');
                o.value = d.id;
                o.textContent = d.name + ' (' + d.specialization + ') - ' + STATUS_TEXT[d.status];
                o.disabled = d.status !== 'available';
                if (String(d.id) === String(keepId)) o.selected = true;
                doctorEl.appendChild(o);
            });
            doctorEl.disabled = data.doctors.length === 0;
        });
    }

    function loadSlots(keepTime) {
        clearSlots();
        if (!dateEl.value || !doctorEl.value) return;
        getJson(urls.slots, { date: dateEl.value, doctor_id: doctorEl.value }).then(data => {
            const badge = document.createElement('span');
            badge.className = 'badge ' + (data.status === 'available' ? 'badge-on' : data.status === 'full' ? 'badge-full' : 'badge-warn');
            badge.textContent = STATUS_TEXT[data.status] + (data.status === 'available' ? ' - ' + data.open + ' time' + (data.open === 1 ? '' : 's') + ' open' : '');
            statusEl.appendChild(badge);

            data.slots.forEach(s => {
                const label = document.createElement('label');
                label.className = 'slot' + (s.available ? '' : ' taken');
                const input = document.createElement('input');
                input.type = 'radio';
                input.name = 'appointment_time';
                input.value = s.time;
                input.disabled = !s.available;
                input.required = true;
                if (s.available && s.time === keepTime) input.checked = true;
                const text = document.createElement('span');
                text.textContent = s.label;
                label.appendChild(input);
                label.appendChild(text);
                slotsEl.appendChild(label);
            });
        });
    }

    dateEl.addEventListener('change', () => loadDoctors(doctorEl.value).then(() => loadSlots(null)));
    doctorEl.addEventListener('change', () => loadSlots(null));

    // "The client is also the patient" copies the client's name.
    const same = document.getElementById('same');
    const client = document.getElementById('client_name');
    const patient = document.getElementById('patient_name');
    same.addEventListener('change', () => { if (same.checked) patient.value = client.value; });
    client.addEventListener('input', () => { if (same.checked) patient.value = client.value; });

    // After a validation error, restore the doctor and the chosen time.
    if (dateEl.value) loadDoctors(oldDoctor).then(() => loadSlots(oldTime));
})();
</script>
@endpush
