@extends('admin.base')
@section('title','Sign in')
@section('body')
<main class="auth">
<section class="story">
    @include('admin.brand')
    <div class="intro">
        <span class="badge">SMALL STEPS. LASTING CHANGE.</span>
        <h1>Better habits.<br>Brighter days.</h1>
        <p>A little progress, every day. Give your community the space and support to keep growing.</p>
        <div class="card growth">
            <div class="split"><h2>Growing together</h2><span class="badge green">↗ 12%</span></div>
            <p>New members over the past 10 weeks</p>
            <div class="bars" aria-label="Sample growth chart">
            @foreach([32,43,39,55,51,64,78,70,88,96] as $value)
                <div><span>{{ $value }}</span><i style="height:{{ $value }}%"></i></div>
            @endforeach
            </div>
        </div>
    </div>
    <div class="trust"><strong>Made for meaningful, everyday progress.</strong><p>Sample community growth · Habit+</p></div>
</section>
<section class="access">
    <div class="eyebrow">HABIT+ ADMIN WORKSPACE</div>
    <form method="post" action="{{ route($token?'password.update':'admin.authenticate') }}" class="login">
        @csrf
        <h1>{{ $token?'Set your password':'Welcome back' }}</h1>
        <p>{{ $token?'Choose a new password of at least 12 characters.':'Sign in to manage your Habit+ community.' }}</p>
        @include('admin.notice')
        <label>Email address<input name="email" type="email" placeholder="admin@habit.test" required autocomplete="username" value="{{ old('email',request('email')) }}"></label>
        <label>Password<input name="password" type="password" placeholder="Enter your password" required autocomplete="{{ $token?'new-password':'current-password' }}"></label>
        @if($token)
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        @else
            <div class="split"><label class="inline"><input type="checkbox" name="remember"> Remember me</label><button type="button" data-open="forgot">Forgot password?</button></div>
        @endif
        <button class="primary"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#arrow"/></svg>{{ $token?'Save password':'Sign in' }}</button>
        <small class="inline"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#security"/></svg> Secure admin access</small>
        <small>Need help? <button type="button" data-open="support">Contact support</button></small>
    </form>
    <small>© 2026 Habit+ &nbsp; · &nbsp; <button data-open="privacy">Privacy</button> &nbsp; · &nbsp; <button data-open="terms">Terms</button></small>
</section>
</main>
<dialog id="forgot"><form method="post" action="{{ route('password.email') }}">@csrf
<h2>Reset your password</h2><p>Enter your administrator email to request a reset link.</p>
<label>Email address<input type="email" name="email" required></label>
<div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Send reset link</button></div></form></dialog>
@foreach(['support'=>['How can we help?','Ask your workspace owner for an invitation. If you already have an administrator account, use Forgot password to recover it. Mobile accounts sign in through the Habit+ app.'],'privacy'=>['Privacy','This workspace uses a session cookie and records administrative activity. Member data is restricted to authorized administrators.'],'terms'=>['Workspace access','Use this dashboard only to manage your Habit+ community. Keep credentials, invitations and member records private.']] as $key=>$info)
<dialog id="{{ $key }}"><h2>{{ $info[0] }}</h2><p>{{ $info[1] }}</p><button class="primary" data-close>Done</button></dialog>
@endforeach
@endsection
