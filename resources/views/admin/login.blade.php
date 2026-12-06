@extends('layouts.app')
@section('title', 'Staff login')

@section('bare')
<div class="center">
    <div class="login">
        <h1>{{ config('app.name') }}</h1>
        <p class="sub">Staff login</p>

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
