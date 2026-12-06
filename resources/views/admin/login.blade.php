@extends('layouts.app')
@section('title', 'Staff login')

@section('bare')
<header class="top">
    <div class="bar">
        <a class="brand" href="{{ url('/') }}">{{ config('app.name') }}</a>
        <a class="btn btn-small" href="{{ url('/') }}">&larr; Back to booking page</a>
    </div>
</header>

<div class="center" style="min-height: calc(100vh - 70px)">
    <div class="login">
        <h1>Staff login</h1>
        <p class="sub">Sign in to manage doctors and appointments.</p>

        <form method="POST" action="{{ route('admin.login.store') }}" class="card">
            @csrf
            @if ($errors->any())
                <div class="alert alert-err">{{ $errors->first() }}</div>
            @endif

            <div class="field">
                <label class="f" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="field">
                <label class="f" for="password">Password</label>
                <div class="pw">
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                    <button type="button" id="togglePw" aria-controls="password" aria-pressed="false">Show</button>
                </div>
            </div>
            <label class="check field">
                <input type="checkbox" name="remember" value="1"> Keep me logged in
            </label>
            <button class="btn btn-primary" type="submit" style="width:100%">Log in</button>
        </form>

        <p class="muted" style="text-align:center;margin-top:16px">
            <a href="{{ url('/') }}">Return to the booking page</a>
        </p>
    </div>
</div>

<script>
    const pw = document.getElementById('password');
    const btn = document.getElementById('togglePw');
    btn.addEventListener('click', () => {
        const show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Hide' : 'Show';
        btn.setAttribute('aria-pressed', show);
    });
</script>
@endsection
