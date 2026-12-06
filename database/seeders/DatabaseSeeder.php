<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin account. CHANGE THIS PASSWORD before showing the system to anyone.
        $admin = User::firstOrNew(['email' => 'admin@clinic.test']);
        $admin->forceFill([
            'name' => 'Clinic Admin',
            'password' => Hash::make('ChangeMe123!'),
            'is_admin' => true,
        ])->save();

        if (Doctor::count() > 0) {
            return;
        }

        // day_of_week: 1 = Monday ... 5 = Friday
        $doctors = [
            ['Dr. Maria Santos', 'General Medicine', [1, 2, 3, 4, 5]],
            ['Dr. Juan Dela Cruz', 'Pediatrics', [1, 3, 5]],
            ['Dr. Ana Reyes', 'Obstetrics & Gynecology', [2, 4]],
        ];

        foreach ($doctors as [$name, $specialization, $days]) {
            $doctor = Doctor::create([
                'name' => $name,
                'specialization' => $specialization,
                'is_active' => true,
            ]);

            foreach ($days as $day) {
                foreach ([['08:00', '12:00'], ['13:00', '17:00']] as [$start, $end]) {
                    $doctor->schedules()->create([
                        'day_of_week' => $day,
                        'start_time' => $start,
                        'end_time' => $end,
                        'slot_minutes' => 30,
                    ]);
                }
            }
        }
    }
}
