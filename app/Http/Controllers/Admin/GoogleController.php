<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GoogleCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Admin > Google: connect the clinic Calendar, and test that email works. */
class GoogleController extends Controller
{
    public function __construct(private GoogleCalendar $calendar)
    {
    }

    public function index()
    {
        return view('admin.google', [
            'configured' => $this->calendar->isConfigured(),
            'connection' => $this->calendar->connection(),
            'redirectUri' => config('clinic.google.redirect_uri'),
            'mailer' => config('mail.default'),
            'mailFrom' => config('mail.from.address'),
        ]);
    }

    public function connect(Request $request)
    {
        if (! $this->calendar->isConfigured()) {
            return redirect()->route('admin.google.index')
                ->withErrors(['google' => 'Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to .env first, then run php artisan config:clear.']);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away($this->calendar->authUrl($state));
    }

    public function callback(Request $request)
    {
        $expected = $request->session()->pull('google_oauth_state');

        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return redirect()->route('admin.google.index')
                ->withErrors(['google' => 'The sign-in could not be verified. Please click Connect again.']);
        }

        if ($request->query('error')) {
            return redirect()->route('admin.google.index')
                ->withErrors(['google' => 'Google sign-in was not completed ('.e($request->query('error')).').']);
        }

        try {
            $email = $this->calendar->connectWithCode((string) $request->query('code'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.google.index')->withErrors(['google' => $e->getMessage()]);
        }

        return redirect()->route('admin.google.index')->with('status', "Google Calendar connected as {$email}.");
    }

    public function disconnect()
    {
        $this->calendar->disconnect();

        return redirect()->route('admin.google.index')->with('status', 'Google Calendar disconnected.');
    }

    public function testMail(Request $request)
    {
        $data = $request->validate(['to' => ['required', 'email:rfc']]);

        try {
            Mail::raw(
                'This is a test email from '.config('app.name').'. If you can read this, Gmail sending works.',
                fn ($m) => $m->to($data['to'])->subject('Test email from '.config('app.name'))
            );
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['mail' => 'Email failed: '.$e->getMessage()]);
        }

        $note = config('mail.default') === 'log'
            ? ' MAIL_MAILER is "log", so nothing was really sent. It was written to storage/logs/laravel.log.'
            : '';

        return back()->with('status', "Test email sent to {$data['to']}.".$note);
    }
}
