<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\GoogleConnection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to Google directly over HTTPS (no extra Composer package needed).
 * The clinic connects its Google account once; we keep a refresh token and
 * ask Google for a short-lived access token whenever we need one.
 */
class GoogleCalendar
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';
    private const USERINFO_URL = 'https://www.googleapis.com/oauth2/v3/userinfo';
    private const EVENTS_URL = 'https://www.googleapis.com/calendar/v3/calendars/%s/events';
    private const SCOPES = 'openid email https://www.googleapis.com/auth/calendar.events';

    public function isConfigured(): bool
    {
        return filled(config('clinic.google.client_id')) && filled(config('clinic.google.client_secret'));
    }

    public function connection(): ?GoogleConnection
    {
        return GoogleConnection::latest('id')->first();
    }

    public function isConnected(): bool
    {
        return $this->connection() !== null;
    }

    public function authUrl(string $state): string
    {
        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('clinic.google.client_id'),
            'redirect_uri' => config('clinic.google.redirect_uri'),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'access_type' => 'offline', // gives us a refresh token
            'prompt' => 'consent',      // forces Google to hand out a NEW refresh token
            'state' => $state,
        ]);
    }

    /** Swap the one-time code for a refresh token and save it. Returns the account email. */
    public function connectWithCode(string $code): string
    {
        $res = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => config('clinic.google.client_id'),
            'client_secret' => config('clinic.google.client_secret'),
            'redirect_uri' => config('clinic.google.redirect_uri'),
            'grant_type' => 'authorization_code',
        ]);

        if ($res->failed()) {
            throw new RuntimeException($this->describe($res, 'Google refused the sign-in code.'));
        }

        $refresh = $res->json('refresh_token');
        $access = $res->json('access_token');

        if (! $refresh) {
            throw new RuntimeException('Google did not return a refresh token. Remove the app from your Google account\'s third-party access list and connect again.');
        }

        $email = Http::withToken($access)->timeout(15)->get(self::USERINFO_URL)->json('email');

        GoogleConnection::query()->delete();
        GoogleConnection::create(['email' => $email, 'refresh_token' => $refresh]);

        return (string) $email;
    }

    public function disconnect(): void
    {
        $conn = $this->connection();
        if (! $conn) {
            return;
        }

        try { // best effort: tell Google to forget the token too
            Http::asForm()->timeout(10)->post(self::REVOKE_URL, ['token' => $conn->refresh_token]);
        } catch (\Throwable) {
        }

        GoogleConnection::query()->delete();
    }

    /** Create the Calendar event. Returns Google's event id. */
    public function createEvent(Appointment $a, int $minutes): string
    {
        $tz = config('app.timezone');
        $start = $a->startsAt();
        $end = $start->copy()->addMinutes($minutes);
        $id = $this->eventId($a);

        $description = implode("\n", [
            'Reference: '.$a->reference_code,
            'Doctor: '.$a->doctor->name.' ('.$a->doctor->specialization.')',
            'Patient: '.$a->patient_name,
            'Booked by: '.$a->client_name,
            'Contact: '.$a->contact_number,
            'Email: '.$a->email,
            'Address: '.$a->address,
        ]);

        // sendUpdates=all makes Google email the invitation to the patient.
        $url = sprintf(self::EVENTS_URL, rawurlencode(config('clinic.google.calendar_id'))).'?sendUpdates=all';

        $res = $this->api()->post($url, [
            'id' => $id, // our own id: retrying never creates a duplicate event
            'summary' => 'Appointment: '.$a->patient_name.' with '.$a->doctor->name,
            'description' => $description,
            'location' => config('clinic.address') ?: null,
            'start' => ['dateTime' => $start->format('Y-m-d\TH:i:s'), 'timeZone' => $tz],
            'end' => ['dateTime' => $end->format('Y-m-d\TH:i:s'), 'timeZone' => $tz],
            // The patient is added as a guest so the event shows in their calendar too.
            'attendees' => array_values(array_filter([
                filled($a->email) ? ['email' => $a->email, 'displayName' => $a->patient_name] : null,
            ])),
            'reminders' => ['useDefault' => false, 'overrides' => [['method' => 'popup', 'minutes' => 60]]],
        ]);

        // 409 = an event with this id already exists, so a previous attempt did succeed.
        if ($res->status() === 409) {
            return $id;
        }

        if ($res->failed()) {
            throw new RuntimeException($this->describe($res, 'Could not create the Calendar event.'));
        }

        return (string) $res->json('id');
    }

    public function deleteEvent(string $eventId): void
    {
        // sendUpdates=all removes the event from the patient's calendar as well.
        $res = $this->api()->delete(
            sprintf(self::EVENTS_URL, rawurlencode(config('clinic.google.calendar_id'))).'/'.rawurlencode($eventId).'?sendUpdates=all'
        );

        // 404/410 = already gone, which is what we wanted.
        if ($res->failed() && ! in_array($res->status(), [404, 410], true)) {
            throw new RuntimeException($this->describe($res, 'Could not remove the Calendar event.'));
        }
    }

    // ---- internals ----

    /** Calendar ids may only use a-v and 0-9, so we hex-encode the reference code. */
    private function eventId(Appointment $a): string
    {
        return bin2hex($a->reference_code);
    }

    private function api()
    {
        return Http::withToken($this->accessToken())->acceptJson()->timeout(15);
    }

    private function accessToken(): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google Calendar is not set up: GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET are missing in .env.');
        }

        $conn = $this->connection();
        if (! $conn) {
            throw new RuntimeException('Google Calendar is not connected. Open Admin > Google and click Connect.');
        }

        $res = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'client_id' => config('clinic.google.client_id'),
            'client_secret' => config('clinic.google.client_secret'),
            'refresh_token' => $conn->refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if ($res->failed()) {
            if ($res->json('error') === 'invalid_grant') {
                throw new RuntimeException('Google access has expired or was revoked. Open Admin > Google and connect again.');
            }
            throw new RuntimeException($this->describe($res, 'Could not get Google access.'));
        }

        return (string) $res->json('access_token');
    }

    private function describe($res, string $fallback): string
    {
        $msg = $res->json('error_description') ?: $res->json('error.message') ?: $res->json('error');

        return is_string($msg) && $msg !== '' ? $fallback.' ('.$msg.')' : $fallback.' (HTTP '.$res->status().')';
    }
}