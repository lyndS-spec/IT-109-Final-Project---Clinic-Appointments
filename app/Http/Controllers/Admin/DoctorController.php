<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorController extends Controller
{
    /** Display order: Monday first. Keys match Carbon::dayOfWeek (0 = Sunday). */
    public const DAYS = [
        1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
        5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday',
    ];

    public const SLOT_OPTIONS = [15, 20, 30, 45, 60];

    // READ (list)
    public function index()
    {
        $doctors = Doctor::with('schedules')
            ->withCount(['appointments as booked_count' => fn ($q) => $q->where('status', 'booked')])
            ->orderBy('name')
            ->get();

        $summaries = $doctors->mapWithKeys(fn ($d) => [$d->id => $this->summary($d)]);

        return view('admin.doctors.index', compact('doctors', 'summaries'));
    }

    // CREATE (form)
    public function create()
    {
        $doctor = new Doctor(['is_active' => true]);

        return view('admin.doctors.form', [
            'doctor' => $doctor,
            'rows' => $this->defaultRows(),
            'slotMinutes' => 30,
            'days' => self::DAYS,
            'slotOptions' => self::SLOT_OPTIONS,
        ]);
    }

    // CREATE (save)
    public function store(Request $request)
    {
        [$data, $blocks] = $this->validated($request);

        DB::transaction(function () use ($data, $blocks) {
            $doctor = Doctor::create([
                'name' => $data['name'],
                'specialization' => $data['specialization'],
                'is_active' => $data['is_active'],
            ]);
            $this->saveSchedules($doctor, $blocks, $data['slot_minutes']);
        });

        return redirect()->route('admin.doctors.index')->with('status', 'Doctor added.');
    }

    // UPDATE (form)
    public function edit(Doctor $doctor)
    {
        $doctor->load('schedules');

        return view('admin.doctors.form', [
            'doctor' => $doctor,
            'rows' => $this->rowsFromDoctor($doctor),
            'slotMinutes' => $doctor->schedules->first()->slot_minutes ?? 30,
            'days' => self::DAYS,
            'slotOptions' => self::SLOT_OPTIONS,
        ]);
    }

    // UPDATE (save)
    public function update(Request $request, Doctor $doctor)
    {
        [$data, $blocks] = $this->validated($request);

        DB::transaction(function () use ($doctor, $data, $blocks) {
            $doctor->update([
                'name' => $data['name'],
                'specialization' => $data['specialization'],
                'is_active' => $data['is_active'],
            ]);
            $this->saveSchedules($doctor, $blocks, $data['slot_minutes']);
        });

        return redirect()->route('admin.doctors.index')->with('status', 'Doctor updated.');
    }

    // DELETE
    public function destroy(Doctor $doctor)
    {
        // Appointment history must not be lost; deactivating is the safe alternative.
        if ($doctor->appointments()->exists()) {
            return back()->withErrors([
                'delete' => "{$doctor->name} has appointment records, so they can't be deleted. "
                    .'Edit the doctor and untick "Accepting bookings" instead.',
            ]);
        }

        $doctor->delete(); // schedules are removed by the foreign key cascade

        return redirect()->route('admin.doctors.index')->with('status', 'Doctor deleted.');
    }

    /* ---------------------------------------------------------------- */

    /** Validate the form and turn the weekly grid into clean schedule blocks. */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'specialization' => ['required', 'string', 'max:255'],
            'slot_minutes' => ['required', 'integer', 'in:'.implode(',', self::SLOT_OPTIONS)],
            'schedule' => ['nullable', 'array'],
            'schedule.*.blocks.*.start' => ['nullable', 'date_format:H:i'],
            'schedule.*.blocks.*.end' => ['nullable', 'date_format:H:i'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $errors = [];
        $blocks = []; // [day => [[start, end], ...]]

        foreach (self::DAYS as $day => $label) {
            $row = $request->input("schedule.$day", []);

            if (empty($row['enabled'])) {
                continue;
            }

            $dayBlocks = [];
            foreach (($row['blocks'] ?? []) as $b) {
                $start = $b['start'] ?? '';
                $end = $b['end'] ?? '';

                if ($start === '' && $end === '') {
                    continue;
                }
                if ($start === '' || $end === '') {
                    $errors[] = "$label: fill in both a start and an end time.";
                    continue;
                }
                if ($end <= $start) {
                    $errors[] = "$label: the end time must be after the start time.";
                    continue;
                }
                $dayBlocks[] = [$start, $end];
            }

            if (empty($dayBlocks)) {
                $errors[] = "$label is ticked but has no working hours.";
                continue;
            }

            usort($dayBlocks, fn ($a, $b) => strcmp($a[0], $b[0]));
            for ($i = 1; $i < count($dayBlocks); $i++) {
                if ($dayBlocks[$i][0] < $dayBlocks[$i - 1][1]) {
                    $errors[] = "$label: the two time ranges overlap.";
                    break;
                }
            }

            $blocks[$day] = $dayBlocks;
        }

        if (empty($errors) && empty($blocks)) {
            $errors[] = 'Tick at least one working day.';
        }

        if ($errors) {
            throw ValidationException::withMessages(['schedule' => $errors]);
        }

        return [$data, $blocks];
    }

    /** Replace the doctor's weekly hours with the submitted ones. */
    private function saveSchedules(Doctor $doctor, array $blocks, int $slotMinutes): void
    {
        $doctor->schedules()->delete();

        foreach ($blocks as $day => $dayBlocks) {
            foreach ($dayBlocks as [$start, $end]) {
                $doctor->schedules()->create([
                    'day_of_week' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'slot_minutes' => $slotMinutes,
                ]);
            }
        }
    }

    private function emptyBlocks(): array
    {
        return [['start' => '', 'end' => ''], ['start' => '', 'end' => '']];
    }

    private function defaultRows(): array
    {
        $rows = [];
        foreach (self::DAYS as $day => $label) {
            $weekday = $day >= 1 && $day <= 5;
            $rows[$day] = [
                'enabled' => $weekday,
                'blocks' => $weekday
                    ? [['start' => '08:00', 'end' => '12:00'], ['start' => '13:00', 'end' => '17:00']]
                    : $this->emptyBlocks(),
            ];
        }

        return $rows;
    }

    private function rowsFromDoctor(Doctor $doctor): array
    {
        $rows = [];
        foreach (self::DAYS as $day => $label) {
            $mine = $doctor->schedules->where('day_of_week', $day)->sortBy('start_time')->values();
            $blocks = $this->emptyBlocks();
            foreach ($mine->take(2) as $i => $s) {
                $blocks[$i] = [
                    'start' => substr($s->start_time, 0, 5),
                    'end' => substr($s->end_time, 0, 5),
                ];
            }
            $rows[$day] = ['enabled' => $mine->isNotEmpty(), 'blocks' => $blocks];
        }

        return $rows;
    }

    /** '13:00' or '13:00:00' -> '1:00 PM' (12-hour clock for display). */
    public static function fmt(string $time): string
    {
        return \Carbon\Carbon::createFromFormat('H:i', substr($time, 0, 5))->format('g:i A');
    }

    /** Short text for the list page: which days, and what hours. */
    private function summary(Doctor $doctor): array
    {
        $perDay = [];
        foreach (self::DAYS as $day => $label) {
            $mine = $doctor->schedules->where('day_of_week', $day)->sortBy('start_time');
            if ($mine->isNotEmpty()) {
                $perDay[substr($label, 0, 3)] = $mine
                    ->map(fn ($s) => self::fmt($s->start_time).' – '.self::fmt($s->end_time))
                    ->values()
                    ->all();
            }
        }

        if (empty($perDay)) {
            return ['days' => [], 'hours' => ['No schedule yet'], 'slot' => null];
        }

        $unique = array_unique(array_map('serialize', $perDay));

        return [
            'days' => array_keys($perDay),
            'hours' => count($unique) === 1 ? reset($perDay) : ['Hours vary by day'],
            'slot' => $doctor->schedules->first()->slot_minutes,
        ];
    }
}
