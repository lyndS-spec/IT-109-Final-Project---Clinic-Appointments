# Clinic Appointments

A web-based appointment booking system for a small clinic, built with Laravel and MySQL. Clients book online without an account, and clinic staff manage doctors and appointments from a protected admin area. Confirmation emails go out through Gmail, and bookings appear in the clinic's Google Calendar.

## Features

**Clients (no login)**
- Pick a date, then see each doctor's status: Available, Fully booked, or Not working that day
- Choose from open time slots, shown in 12-hour format
- Enter client and patient information, then receive a confirmation page with a reference code (e.g. `CLN-AB12CD`)
- Cancel an appointment through a private link on the confirmation page or in the email
- Double-booking protection: if a slot was just taken, the client sees a friendly message

**Staff (admin login)**
- Manage doctors: weekly working hours (with lunch break), appointment length, and whether they are accepting bookings
- Manage appointments: filter by date, status, or search by name, email, or reference code
- Edit contact details, mark appointments as completed, cancel, or delete
- See the Gmail and Calendar status of every appointment, with a **Resend notifications** button
- A **Google & Email** page to connect Google Calendar and send a test email

**Notifications**
- Confirmation and cancellation emails sent from the clinic Gmail
- Google Calendar event created on booking and removed on cancellation
- A failed email or Calendar call never cancels a booking; it is logged and can be resent

> Appointments cannot be edited or rescheduled once submitted. To change the date or time, cancel and book a new one.

## Tech stack

- PHP 8.2 or newer
- Laravel
- MySQL (via XAMPP)
- Google Calendar API (OAuth 2.0) and Gmail SMTP

## Getting started

These steps are for Windows with XAMPP. You need XAMPP, [Composer](https://getcomposer.org), and [Git](https://git-scm.com).

### 1. Clone the project and create your own branch

```
cd C:\Projects
git clone https://github.com/YOUR-USERNAME/clinic-appointments.git
cd clinic-appointments
git switch -c your-name
```

### 2. Enable the zip extension (first time only)

In the XAMPP Control Panel, click **Config** next to Apache, then **PHP (php.ini)**. Find `;extension=zip` and remove the `;`. Save the file.

### 3. Create the database

Start **MySQL** in XAMPP, open <http://localhost/phpmyadmin>, go to the **SQL** tab, and run:

```sql
CREATE DATABASE clinic_appointments CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. Install and configure

Run these in the XAMPP Shell, inside the project folder:

```
composer install
copy .env.example .env
php artisan key:generate
```

Open `.env` and make sure these lines are set:

```
APP_NAME="Clinic Appointments"
APP_TIMEZONE=Asia/Manila
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=clinic_appointments
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Build the tables and sample data

```
php artisan migrate --seed
```

This creates all tables, three sample doctors, and the admin account.

### 6. Run the app

```
php artisan serve
```

- Booking page: <http://127.0.0.1:8000>
- Admin login: <http://127.0.0.1:8000/admin/login>

Use `127.0.0.1` everywhere, not `localhost`. The Google redirect address must match it exactly.

**Default admin account** (change the password before any real use):

| Email | Password |
|---|---|
| `admin@clinic.test` | `ChangeMe123!` |

## Email and Google Calendar setup (optional)

The system works without this. Booking, cancelling, and the admin pages all run normally. Emails and Calendar events simply show as Failed or Not sent.

Everyone who wants these features must set up their **own** credentials. Never share them in the group chat and never commit them.

### Gmail (sending emails)

1. Turn on 2-Step Verification for your Gmail account at <https://myaccount.google.com/security>.
2. Create an App Password at <https://myaccount.google.com/apppasswords>.
3. Add these to your `.env`:

   ```
   MAIL_MAILER=smtp
   MAIL_SCHEME=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=your-gmail@gmail.com
   MAIL_PASSWORD="your 16 letter app password"
   MAIL_FROM_ADDRESS=your-gmail@gmail.com
   MAIL_FROM_NAME="Clinic Appointments"
   ```

4. Run `php artisan config:clear`, log in to admin, open **Google & Email**, and click **Send test**.

### Google Calendar

1. In [Google Cloud Console](https://console.cloud.google.com), create a project and enable the **Google Calendar API**.
2. Set up the consent screen (External), add your Gmail as a **test user**, and add the scope `.../auth/calendar.events`.
3. Create an **OAuth client** of type *Web application* with this redirect URI, exactly:

   ```
   http://127.0.0.1:8000/admin/google/callback
   ```

4. Add the client details to your `.env`:

   ```
   GOOGLE_CLIENT_ID=your-client-id
   GOOGLE_CLIENT_SECRET=your-client-secret
   GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/admin/google/callback
   GOOGLE_CALENDAR_ID=primary
   CLINIC_ADDRESS="Your clinic address"
   ```

5. Run `php artisan config:clear`, open **Admin > Google & Email**, and click **Connect Google Calendar**.

Notes:
- While the Google project is in Testing mode, the connection expires after 7 days. Click **Reconnect** on the Google & Email page.
- The Google connection is stored encrypted in each person's local database, so every computer needs its own connection.
- Links in emails use `APP_URL`, so they only work on the computer running the system.

## Working with branches

`main` is the working version. Everyone does their work on their own branch:

```
git switch -c your-name
git add .
git commit -m "Describe what you changed"
git push -u origin your-name
```

When your work is ready, open a Pull Request on GitHub to merge it into `main`.

## Security

- `.env` is listed in `.gitignore` and must never be committed.
- All `/admin` pages require a logged-in staff account.
- Confirmation and cancellation pages use long random tokens, so bookings cannot be browsed.
- Login and booking forms are rate limited.

## Project structure

| Path | What it holds |
|---|---|
| `app/Models` | Doctor, Appointment, GoogleConnection and other models, including slot availability logic |
| `app/Http/Controllers` | Public booking controller |
| `app/Http/Controllers/Admin` | Login, doctors, appointments, Google & Email |
| `app/Services` | `AppointmentNotifier` (email and Calendar sending) and `GoogleCalendar` (Google API calls) |
| `app/Mail` | Email class for confirmation and cancellation notices |
| `config/clinic.php` | Clinic name, address, and Google settings |
| `resources/views` | Blade pages for booking, admin, and emails |
| `routes/web.php` | All public and admin routes |
| `database/migrations` | Table definitions |
| `database/seeders` | Sample doctors and the admin account |

## Troubleshooting

- **"Could not open input file: artisan"**: you are in the wrong folder. Run `cd C:\Projects\clinic-appointments` first.
- **Page looks outdated**: run `php artisan view:clear`, `route:clear`, and `config:clear`, then press Ctrl+F5.
- **"Username and Password not accepted"**: the App Password was copied wrongly, or it belongs to a different account than `MAIL_USERNAME`.
- **"certificate verify failed"**: in `php.ini`, set `openssl.cafile` and `curl.cainfo` to `C:\xampp\apache\bin\curl-ca-bundle.crt`, then open a new XAMPP Shell.
- **Never run `migrate:fresh` on data you want to keep.** It erases every table. Use `php artisan migrate` instead.
