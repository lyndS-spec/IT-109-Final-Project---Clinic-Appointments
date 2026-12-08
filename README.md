# Ashvill Health Clinic Appointment System

A web-based appointment booking system for a small clinic or barangay health center. Clients book a slot online without creating an account, and authorized clinic staff manage doctors and appointments from a protected admin area. Each booking sends a confirmation email through Gmail and creates an event in Google Calendar.

**Course:** IT 109, Systems Integration and Architecture 1
**School:** Caraga State University
**Instructor:** Rhea Bete

## Team

| Member |
|---|
| Lyndy Fe Salise |
| Xhianlee Ashville Roman |
| Sandra Sanchez |

## Table of contents

1. [Features](#features)
2. [Tech stack](#tech-stack)
3. [System overview](#system-overview)
4. [Database](#database)
5. [Requirements](#requirements)
6. [Installation](#installation)
7. [Environment variables](#environment-variables)
8. [Gmail setup](#gmail-setup)
9. [Google Calendar setup](#google-calendar-setup)
10. [Using the system](#using-the-system)
11. [Security](#security)
12. [Testing checklist](#testing-checklist)
13. [Team workflow](#team-workflow)
14. [Project structure](#project-structure)
15. [Troubleshooting](#troubleshooting)
16. [Limitations and future enhancements](#limitations-and-future-enhancements)

## Features

**Clients (no login)**
- Pick a date up to 60 days ahead and see each doctor's status for that day: Available, Fully booked, or Not working.
- Choose from the open time slots, shown in 12-hour format.
- Enter the client name, patient name, email, contact number, and address, then press **Book Appointment**.
- Receive a confirmation page with a reference code (for example `CLN-AB12CD`), plus a confirmation email and a Google Calendar invite.
- Cancel through a private link on the confirmation page or in the email. No account is needed.
- Double-booking protection: if someone else takes the slot first, the client sees a friendly message.

**Staff (admin login)**
- **Doctors:** add, edit, and delete doctors, set weekly working hours and appointment length, and choose whether a doctor is accepting bookings.
- **Appointments:** filter by date or status, search by name, email, or reference code, edit contact details, mark as completed, cancel, or delete.
- **Date booked:** every appointment shows when it was booked, in the list, the edit page, the confirmation page, and the emails.
- **Notification history:** each appointment shows the Gmail and Calendar status. Sent appears in green and Failed in red. Staff can resend everything, or resend only the channel that failed.
- **Google & Email page:** connect the clinic's Google Calendar and send a test email.

**Notifications and failure handling**
- Confirmation and cancellation emails are sent from the clinic Gmail account.
- A Google Calendar event is created on booking and removed on cancellation, with the client as an attendee.
- A failed email or Calendar call never blocks a booking. The booking is saved first, then each channel is tried separately and logged as Sent or Failed with the error message.

> Appointments cannot be rescheduled. To change the date or time, cancel and book a new one.

## Tech stack

| Part | Technology |
|---|---|
| Language | PHP 8.3 or newer |
| Framework | Laravel 13 |
| Database | MySQL 5.7+ or MariaDB 10.2+ (via XAMPP) |
| Email | Gmail SMTP with an App Password |
| Calendar | Google Calendar API with OAuth 2.0 |
| Timezone | Asia/Manila (set in Laravel and in every Calendar event) |

## System overview

It is one application with two areas that share the same code and database.

| Area | Address | Who uses it | Login |
|---|---|---|---|
| Public booking | `/` | Clients and patients | None |
| Admin | `/admin` | Authorized clinic staff | Required |

Availability is calculated from each doctor's weekly schedule and the existing bookings. It is never stored, so it cannot go out of date.

## Database

![Entity relationship diagram](docs/erd.png)

| Table | Purpose |
|---|---|
| `doctors` | Doctor name, specialization, and whether they accept bookings |
| `doctor_schedules` | Weekly working hours and slot length for each doctor |
| `appointments` | Each booking, with its status, cancel token, and Calendar event ID |
| `notification_logs` | One row per Gmail or Calendar attempt, with its status and error |
| `users` | Staff accounts (`is_admin` marks authorized staff) |
| `google_connections` | The clinic Google account used for Calendar, stored encrypted |

Laravel also creates its own tables for sessions, cache, and queues.

**Double-booking lock.** The `appointments` table has a generated column, `active_slot`, that holds the doctor, date, and time only while the status is `booked`. A unique index on it lets the database refuse a second active booking of the same slot. A cancelled booking leaves the column empty, so its slot can be booked again.

## Requirements

- PHP 8.3 or newer, with the `zip` extension enabled
- [Composer](https://getcomposer.org)
- XAMPP (or Laragon) with MySQL or MariaDB
- [Git](https://git-scm.com)

The steps below are for Windows with XAMPP.

## Installation

### 1. Clone the project

Pick a plain folder, not OneDrive and not inside `C:\xampp`.

```
cd C:\Projects
git clone https://github.com/lyndS-spec/IT-109-Final-Project---Clinic-Appointments.git
cd IT-109-Final-Project---Clinic-Appointments
```

### 2. Enable the zip extension (first time only)

In the XAMPP Control Panel, click **Config** next to Apache, then **PHP (php.ini)**. Find `;extension=zip`, remove the `;`, and save. Open a new XAMPP Shell afterwards.

### 3. Create the database

Start **MySQL** in XAMPP, open <http://localhost/phpmyadmin>, go to the **SQL** tab, and run:

```sql
CREATE DATABASE AHC_appointments CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. Install and configure

Run these in the XAMPP Shell, inside the project folder:

```
composer install
copy .env.example .env
php artisan key:generate
```

The database settings in `.env` already match XAMPP's defaults (user `root`, blank password). Change them only if yours differ.

### 5. Build the tables and sample data

```
php artisan migrate --seed
```

This creates all tables, three sample doctors with 30-minute slots, and the staff account.

### 6. Set the staff login

Staff access is protected, so no default password exists. Choose your own:

```
php artisan admin:credentials
```

Enter the staff email address when asked, then type the password twice (typing is hidden, at least 10 characters). To use a different email, run `php artisan admin:credentials your-email@example.com`.

### 7. Run the app

```
php artisan serve
```

- Booking page: <http://127.0.0.1:8000>
- Staff login: <http://127.0.0.1:8000/admin/login>

Use `127.0.0.1` everywhere, not `localhost`. The Google redirect address must match it exactly.

> The admin area is restricted to authorized clinic personnel only. Credentials are issued by the system administrator, and there is no public sign-up.

## Environment variables

Every person who runs the project sets up their own `.env`. Never commit it, and never share real keys in a chat or in this repository.

| Variable | Purpose |
|---|---|
| `APP_URL` | Base address. Links in emails use it. Keep `http://127.0.0.1:8000` |
| `APP_TIMEZONE` | Must stay `Asia/Manila` |
| `DB_*` | Database connection (`AHC_appointments`, `root`, blank password by default) |
| `MAIL_USERNAME` | The clinic Gmail address |
| `MAIL_PASSWORD` | The Gmail App Password (16 characters) |
| `MAIL_FROM_ADDRESS` | Sender address, usually the same Gmail |
| `CLINIC_NAME` | Clinic name shown in emails |
| `CLINIC_ADDRESS` | Street address shown in emails and the Calendar event location |
| `GOOGLE_CLIENT_ID` | OAuth client ID from Google Cloud |
| `GOOGLE_CLIENT_SECRET` | OAuth client secret from Google Cloud |
| `GOOGLE_REDIRECT_URI` | Must match the Google Cloud setting exactly |
| `GOOGLE_CALENDAR_ID` | Usually `primary` |

After editing `.env`, run `php artisan config:clear`.

## Gmail setup

The system works without email, but then every booking shows Gmail as Failed.

1. Use a dedicated clinic Gmail account, not a personal one.
2. Turn on 2-Step Verification at <https://myaccount.google.com/security>.
3. Create an App Password at <https://myaccount.google.com/apppasswords>.
4. In `.env`, set:

   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=your-clinic-gmail@gmail.com
   MAIL_PASSWORD="your 16 character app password"
   MAIL_FROM_ADDRESS=your-clinic-gmail@gmail.com
   ```

5. Run `php artisan config:clear`, log in to the admin area, open **Google & Email**, and click **Send test**.

An App Password stops working if the account's main password changes. Delete it from your Google account when you no longer need it.

## Google Calendar setup

The system works without Calendar, but events and invites will show as Failed.

1. In [Google Cloud Console](https://console.cloud.google.com), create a project and enable the **Google Calendar API**.
2. Set up the OAuth consent screen as **External**, and add the clinic Gmail as a **test user**.
3. Create an **OAuth client ID** of type **Web application**. Under Authorized redirect URIs, add exactly:

   ```
   http://127.0.0.1:8000/admin/google/callback
   ```

4. Put the Client ID and Client secret in `.env` (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`), set `CLINIC_ADDRESS` to a street address, then run `php artisan config:clear`.
5. Log in to the admin area, open **Google & Email**, and click **Connect Google Calendar**. Google shows an "unverified app" screen because the project is in Testing mode. Choose **Continue** and approve the Calendar permission.

Notes:
- While the Google project is in Testing mode, the connection expires after about 7 days. Click **Reconnect** the day before any demo.
- The connection is stored in each person's own local database, so every computer needs its own connection.
- If you ever share a secret by accident, create a new one in Google Cloud and delete the old one.

## Using the system

**Booking an appointment (client)**
1. Open the booking page and choose a date.
2. Choose a doctor who is Available, then pick a time slot.
3. Fill in the client and patient details and press **Book Appointment**.
4. Keep the reference code. A confirmation email and a Calendar invite are sent.
5. To cancel, open the cancel link from the confirmation page or the email and confirm.

**Managing the clinic (staff)**
1. Log in at `/admin/login`.
2. **Doctors:** add or edit doctors and their weekly hours.
3. **Appointments:** filter and search, open an appointment to edit contact details, mark it completed, cancel it, or delete it.
4. If Gmail or Calendar shows Failed, use **Resend** on that row, or **Resend notifications** to retry both.

## Security

- Every `/admin` route requires a logged-in account and an admin check, so a signed-out visitor is redirected to the login page. This also covers direct requests that change data.
- There is no public admin registration. The staff account is created by the setup commands.
- Passwords are hashed, and no password is stored in the code or in this repository.
- Forms use CSRF protection.
- Cancel and confirmation pages use long random tokens, so bookings cannot be browsed or guessed. A cancel link can only cancel its own appointment.
- Booking, cancel, resend, and test-email actions are rate limited.
- The Google refresh token is stored encrypted, and `.env` is excluded from Git.

## Testing checklist

Automated tests are not included. Use this manual checklist, with a second email address that you can check.

- [ ] Book an appointment. The confirmation page, email, and Calendar invite arrive.
- [ ] Cancel from the email link. The event disappears from the calendar.
- [ ] Book again and cancel from the admin area.
- [ ] Book and delete from the admin area. The event is removed.
- [ ] Try to book the same doctor, date, and time twice. The second attempt is refused.
- [ ] Disconnect Google and book. The booking saves and Calendar shows Failed.
- [ ] Reconnect Google and use the per-row **Resend**. The row turns green.
- [ ] Visit `/admin/appointments` while logged out. You are redirected to the login page.

## Team workflow

`main` is the working version. Each member works on their own branch:

```
git switch -c your-name
git add .
git commit -m "Describe what you changed"
git push -u origin your-name
```

When the work is ready, open a Pull Request on GitHub to merge it into `main`. Before committing, run `git status` and check that `.env` is not listed.

## Project structure

| Path | What it holds |
|---|---|
| `app/Models` | Doctor, Appointment, NotificationLog, GoogleConnection, and User, including the slot availability logic |
| `app/Http/Controllers` | Public booking controller |
| `app/Http/Controllers/Admin` | Login, doctors, appointments, and Google & Email |
| `app/Http/Middleware` | `EnsureAdmin`, the staff check |
| `app/Services` | `AppointmentNotifier` (email and Calendar sending) and `GoogleCalendar` (Google API calls) |
| `app/Mail` | Confirmation and cancellation email |
| `app/Console/Commands` | `admin:credentials`, which sets the staff login |
| `config/clinic.php` | Clinic name, address, and Google settings |
| `resources/views` | Pages for booking, admin, and emails |
| `routes/web.php` | All public and admin routes |
| `database/migrations` | Table definitions |
| `database/seeders` | Sample doctors and the staff account |
| `docs` | ERD and screenshots |

## Troubleshooting

- **"Could not open input file: artisan"**: you are in the wrong folder. Change into the project folder first.
- **Page looks outdated**: run `php artisan view:clear`, `route:clear`, and `config:clear`, then press Ctrl+F5.
- **Composer says the zip extension is missing**: enable `extension=zip` in `php.ini` (installation step 2).
- **"Username and Password not accepted"**: the App Password was copied wrongly, or it belongs to a different account than `MAIL_USERNAME`.
- **"certificate verify failed"**: in `php.ini`, set `openssl.cafile` and `curl.cainfo` to `C:\xampp\apache\bin\curl-ca-bundle.crt`, then open a new XAMPP Shell.
- **`redirect_uri_mismatch` from Google**: the redirect address in Google Cloud differs from `GOOGLE_REDIRECT_URI` by a character.
- **`access_denied` from Google**: the account is not on the test user list.
- **`disabled_client` from Google ("The OAuth client was disabled")**: the OAuth client in Google Cloud is disabled or was deleted, or `GOOGLE_CLIENT_ID` in `.env` belongs to a different client. Enable it, or create a new client and update `.env`.
- **Migration fails on `active_slot`**: it needs MySQL 5.7+ or MariaDB 10.2+. Check your version with `SELECT VERSION();` in phpMyAdmin.
- **Never run `migrate:fresh` on data you want to keep.** It erases every table. Use `php artisan migrate` instead.

## Limitations and future enhancements

- Appointments cannot be rescheduled. Cancel and rebook instead.
- Email links use `APP_URL`, so they work only on the computer running the system.
- The system runs locally and is not deployed online.
- The Google connection needs renewing about every 7 days while the Google project is in Testing mode.
- Future enhancements: automatic reminder emails, Patients and Medical Records modules, rescheduling, and deployment with HTTPS.

## Screenshots

**Booking page**

![Booking page](docs/screenshots/booking.png)

**Confirmation page**

![Confirmation page](docs/screenshots/confirmation.png)

**Admin appointments list**

![Admin appointments list](docs/screenshots/appointments.png)

**Edit appointment with notification history**

The history shows a failed Gmail and Calendar attempt, followed by a successful resend.

![Edit appointment](docs/screenshots/edit-appointment.png)
