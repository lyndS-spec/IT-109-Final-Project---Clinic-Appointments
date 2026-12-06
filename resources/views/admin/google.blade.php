@extends('layouts.app')
@section('title', 'Google & Email')

@push('styles')
<style>
    .wrap { max-width: 820px; }
    .row { display: flex; justify-content: space-between; gap: 16px; align-items: center; flex-wrap: wrap; }
    .card + .card { margin-top: 20px; }
    .kv { display: grid; grid-template-columns: 170px 1fr; gap: 6px 16px; margin: 14px 0 0; }
    .kv dt { color: var(--muted); font-weight: 600; }
    .kv dd { margin: 0; word-break: break-all; }
    code { background: #eef3f2; padding: 1px 6px; border-radius: 4px; font-size: .9em; }
    .badge-bad { background: var(--danger-soft); color: var(--danger); }
    .warn { margin-top: 14px; padding: 12px 14px; border-radius: 6px; background: #fff4d6; color: #5c3d00; border: 1px solid #f0d58a; }
</style>
@endpush

@section('content')
<div class="wrap">
    <div class="head"><div>
        <h1>Google &amp; Email</h1>
        <p class="sub">Connect the clinic's Google Calendar and check that confirmation emails can be sent.</p>
    </div></div>

    @if ($errors->any())
        <div class="alert alert-err"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="card">
        <div class="row">
            <strong>Google Calendar</strong>
            @if ($connection)
                <span class="badge badge-on">Connected</span>
            @else
                <span class="badge badge-off">Not connected</span>
            @endif
        </div>

        <dl class="kv">
            <dt>Credentials in .env</dt>
            <dd>
                @if ($configured) <span class="badge badge-on">Found</span>
                @else <span class="badge badge-bad">Missing</span> Set <code>GOOGLE_CLIENT_ID</code> and <code>GOOGLE_CLIENT_SECRET</code>. @endif
            </dd>
            <dt>Redirect URI</dt>
            <dd><code>{{ $redirectUri }}</code></dd>
            @if ($connection)
                <dt>Connected account</dt>
                <dd>{{ $connection->email ?? 'Unknown' }}</dd>
                <dt>Connected on</dt>
                <dd>{{ $connection->updated_at->format('M j, Y g:i A') }}</dd>
            @endif
        </dl>

        <div class="actions" style="margin-top:18px">
            <a class="btn btn-primary" href="{{ route('admin.google.connect') }}">{{ $connection ? 'Reconnect' : 'Connect Google Calendar' }}</a>
            @if ($connection)
                <form method="POST" action="{{ route('admin.google.disconnect') }}" onsubmit="return confirm('Disconnect Google Calendar? New bookings will not be added to the calendar.')">
                    @csrf
                    <button class="btn btn-danger" type="submit">Disconnect</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="row">
            <strong>Email (Gmail)</strong>
            @if ($mailer === 'log')
                <span class="badge badge-bad">Not sending</span>
            @else
                <span class="badge badge-on">{{ strtoupper($mailer) }}</span>
            @endif
        </div>

        <dl class="kv">
            <dt>Mail driver</dt><dd><code>{{ $mailer }}</code></dd>
            <dt>Sent from</dt><dd>{{ $mailFrom }}</dd>
        </dl>

        @if ($mailer === 'log')
            <div class="warn">MAIL_MAILER is <code>log</code>, so emails are only written to <code>storage/logs/laravel.log</code> and never delivered. Follow the Gmail steps in SETUP-step5.md.</div>
        @endif

        <form method="POST" action="{{ route('admin.google.test-mail') }}" style="margin-top:18px">
            @csrf
            <label class="f" for="to">Send a test email to</label>
            <div class="actions" style="flex-wrap:nowrap">
                <input type="email" id="to" name="to" required placeholder="name@example.com" value="{{ old('to') }}">
                <button class="btn btn-primary nw" type="submit">Send test</button>
            </div>
        </form>
    </div>
</div>
@endsection
