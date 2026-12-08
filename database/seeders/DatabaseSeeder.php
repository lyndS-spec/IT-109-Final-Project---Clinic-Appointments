<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Staff account. The password is NOT stored in this file.
        // Set it yourself with:  php artisan admin:credentials
        // (or put ADMIN_PASSWORD=... in your local .env before seeding a fresh database).
        $email = env('ADMIN_EMAIL', 'ashvillhealthclinic@gmail.com');

        if (! User::where('email', $email)->exists()) {
            $password = env('ADMIN_PASSWORD') ?: Str::random(32);

            User::create([
                'name' => 'Clinic Admin',
                'email' => $email,
                'password' => Hash::make($password),
            ])->forceFill(['is_admin' => true])->save();

            if (! env('ADMIN_PASSWORD')) {
                $this->command?->warn('Staff account created with a random password. Run: php artisan admin:credentials');
            }
        }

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
