@extends('layouts.app')
@section('title', 'Doctors')

@section('content')
    <div class="head">
        <div>
            <h1>Doctors</h1>
            <p class="sub" style="margin:0">Manage doctors and their weekly working hours.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.doctors.create') }}">Add doctor</a>
    </div>

    @if ($errors->has('delete'))
        <div class="alert alert-err">{{ $errors->first('delete') }}</div>
    @endif

    <div class="card table-wrap">
        <table class="list">
            <thead>
                <tr>
                    <th>Doctor</th>
                    <th>Working days</th>
                    <th>Hours</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($doctors as $doctor)
                @php $s = $summaries[$doctor->id]; @endphp
                <tr>
                    <td>
                        <strong>{{ $doctor->name }}</strong><br>
                        <span class="muted">{{ $doctor->specialization }}</span>
                    </td>
                    <td class="days">
                        @forelse ($s['days'] as $d)<span>{{ $d }}</span>@empty<span class="muted">none</span>@endforelse
                    </td>
                    <td>
                        @foreach ($s['hours'] as $range)<div class="nw">{{ $range }}</div>@endforeach
                        @if ($s['slot'])<div class="muted">{{ $s['slot'] }}-minute slots</div>@endif
                    </td>
                    <td>
                        <span class="badge {{ $doctor->is_active ? 'badge-on' : 'badge-off' }}">
                            {{ $doctor->is_active ? 'Accepting bookings' : 'Inactive' }}
                        </span>
                        @if ($doctor->booked_count)<br><span class="muted">{{ $doctor->booked_count }} booked</span>@endif
                    </td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-small" href="{{ route('admin.doctors.edit', $doctor) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.doctors.destroy', $doctor) }}"
                                  onsubmit="return confirm('Delete {{ addslashes($doctor->name) }}? This cannot be undone.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-small btn-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No doctors yet. Click "Add doctor" to create one.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
