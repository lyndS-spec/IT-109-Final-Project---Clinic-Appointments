# Step 1 (MySQL): Foundation (project, database, tables, models, sample data)

## 1. Install the tools (once)
- Easiest: install **XAMPP** or **Laragon** (gives you PHP, MySQL/MariaDB and phpMyAdmin).
- Install **Composer** (getcomposer.org). You need PHP 8.2 or newer.
- Start **MySQL** from the XAMPP/Laragon control panel.
  (No driver setup needed: `pdo_mysql` is enabled by default.)

## 2. Create the Laravel project
```
composer create-project laravel/laravel clinic-appointments
cd clinic-appointments
```

## 3. Create the database
Open phpMyAdmin (http://localhost/phpmyadmin) > SQL tab, run:
```
CREATE DATABASE clinic_appointments CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## 4. Edit `.env`
New Laravel versions default to SQLite, so change these lines:
```
APP_NAME="Clinic Appointments"
APP_TIMEZONE=Asia/Manila

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=clinic_appointments
DB_USERNAME=root
DB_PASSWORD=
```
(XAMPP's default root password is blank. If your `.env` has no `APP_TIMEZONE` line, add it.
On older Laravel versions set `'timezone' => 'Asia/Manila'` in `config/app.php`.)

## 5. Copy this step's files into the project
Copy the `app/` and `database/` folders from this zip into your project and choose
"merge / replace" when asked. This replaces the default `DatabaseSeeder.php`.

## 6. Build the tables and sample data
```
php artisan migrate:fresh --seed
```

## 7. Check that it works
```
php artisan tinker
```
Paste these one at a time:
```
App\Models\Doctor::count();
$d = App\Models\Doctor::first();
$d->name;
$next = Carbon\Carbon::parse('next monday');
$d->dayStatus($next);
$d->availableSlots($next);
```
Expected: 3 doctors, `"Dr. Maria Santos"`, `"available"`, and slots from `08:00` to `16:30`
with no slots between 12:00 and 13:00 (lunch break).

Test the double-booking lock:
```
App\Models\Appointment::create([
  'client_name'=>'Test','patient_name'=>'Test','email'=>'t@t.com',
  'contact_number'=>'0900','address'=>'CDO','doctor_id'=>$d->id,
  'appointment_date'=>$next->toDateString(),'appointment_time'=>'08:00',
]);
// run the SAME create again -> should fail with "Duplicate entry ... appointments_active_slot_unique"
$d->availableSlots($next);   // 08:00 is now missing
```
Clean up: `App\Models\Appointment::query()->delete();`

If `migrate` fails on the `active_slot` column, send me the error and your MySQL/MariaDB
version (`SELECT VERSION();` in phpMyAdmin). It needs MySQL 5.7+ or MariaDB 10.2+.

## Admin login created by the seeder
- Email: `admin@clinic.test`
- Password: `ChangeMe123!`  (change it before any demo)

## What this step gives you
| Piece | File |
|---|---|
| Admin flag on users | `..._add_is_admin_to_users_table.php` |
| Doctors, weekly schedules | `..._create_doctors_table.php`, `..._create_doctor_schedules_table.php` |
| Appointments + double-booking lock | `..._create_appointments_table.php` |
| Gmail / Calendar status log | `..._create_notification_logs_table.php` |
| Computed availability (never stored) | `Doctor::slotsFor / availableSlots / dayStatus` |
| Auto reference code + cancel token | `Appointment::booted()` |
