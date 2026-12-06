@extends('layouts.app')
@php $editing = $doctor->exists; @endphp
@section('title', $editing ? 'Edit doctor' : 'Add doctor')

@section('content')
    <div class="head">
        <div>
            <h1>{{ $editing ? 'Edit doctor' : 'Add doctor' }}</h1>
            <p class="sub" style="margin:0">Patients can only book inside the working hours you set here.</p>
        </div>
        <a class="btn" href="{{ route('admin.doctors.index') }}">Back to list</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-err">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @php
        $current = old('schedule', $rows);
        // 15-minute steps, shown as 12-hour times; the stored value stays 24-hour (H:i).
        $times = [];
        for ($m = 0; $m < 1440; $m += 15) {
            $times[sprintf('%02d:%02d', intdiv($m, 60), $m % 60)] = date('g:i A', mktime(intdiv($m, 60), $m % 60));
        }
    @endphp

    <form method="POST" class="card"
          action="{{ $editing ? route('admin.doctors.update', $doctor) : route('admin.doctors.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid2">
            <div class="field">
                <label class="f" for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $doctor->name) }}" required maxlength="255">
            </div>
            <div class="field">
                <label class="f" for="specialization">Specialization</label>
                <input id="specialization" type="text" name="specialization" value="{{ old('specialization', $doctor->specialization) }}" required maxlength="255">
            </div>
        </div>

        <div class="grid2">
            <div class="field">
                <label class="f" for="slot_minutes">Appointment length</label>
                <select id="slot_minutes" name="slot_minutes">
                    @foreach ($slotOptions as $m)
                        <option value="{{ $m }}" @selected((int) old('slot_minutes', $slotMinutes) === $m)>{{ $m }} minutes</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="align-self:end">
                <label class="check">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing ? $doctor->is_active : true))>
                    Accepting bookings
                </label>
            </div>
        </div>

        <h2 style="font-size:1.1rem;margin:12px 0 4px">Weekly working hours</h2>
        <p class="muted" style="margin-top:0">
            Tick the days this doctor works. Use the second range for the afternoon, so the gap between
            the two ranges becomes the lunch break. Leave a range empty if it isn't needed.
        </p>

        <div class="table-wrap">
            <table class="sched">
                <tbody>
                @foreach ($days as $day => $label)
                    @php $row = $current[$day] ?? ['enabled' => false, 'blocks' => []]; @endphp
                    <tr>
                        <td style="width:150px">
                            <label class="check">
                                <input type="checkbox" name="schedule[{{ $day }}][enabled]" value="1" @checked(! empty($row['enabled']))>
                                {{ $label }}
                            </label>
                        </td>
                        @foreach ([0, 1] as $i)
                            <td>
                                @php $val = $row['blocks'][$i]['start'] ?? ''; @endphp
                                <select name="schedule[{{ $day }}][blocks][{{ $i }}][start]" aria-label="{{ $label }} range {{ $i + 1 }} start">
                                    <option value="">--</option>
                                    @if ($val !== '' && ! isset($times[$val]))<option value="{{ $val }}" selected>{{ \App\Http\Controllers\Admin\DoctorController::fmt($val) }}</option>@endif
                                    @foreach ($times as $v => $lbl)<option value="{{ $v }}" @selected($val === $v)>{{ $lbl }}</option>@endforeach
                                </select>
                                <span class="muted">to</span>
                                @php $val = $row['blocks'][$i]['end'] ?? ''; @endphp
                                <select name="schedule[{{ $day }}][blocks][{{ $i }}][end]" aria-label="{{ $label }} range {{ $i + 1 }} end">
                                    <option value="">--</option>
                                    @if ($val !== '' && ! isset($times[$val]))<option value="{{ $val }}" selected>{{ \App\Http\Controllers\Admin\DoctorController::fmt($val) }}</option>@endif
                                    @foreach ($times as $v => $lbl)<option value="{{ $v }}" @selected($val === $v)>{{ $lbl }}</option>@endforeach
                                </select>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="actions" style="margin-top:20px">
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Save changes' : 'Add doctor' }}</button>
            <a class="btn" href="{{ route('admin.doctors.index') }}">Cancel</a>
        </div>
    </form>
@endsection
