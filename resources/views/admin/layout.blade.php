@extends('admin.base')
@section('body')
@php
    $initials=mb_strtoupper(mb_substr($admin->name,0,2));
    $current=request()->route()->getName();
@endphp
<button id="overlay" aria-label="Close menu"></button>
<aside>
    @include('admin.brand')
    <nav>
        @foreach(['Workspace'=>['dashboard','analytics'],'Management'=>['users','habits','reports'],'System'=>['settings','logs']] as $group=>$links)
        <div class="nav-label">{{ $group }}</div>
        @foreach($links as $link)
        <a href="{{ route('admin.'.$link) }}" @if($current==='admin.'.$link) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#{{ $link }}"/></svg>{{ ucfirst($link) }}</a>
        @endforeach
        @endforeach
    </nav>
    <div class="aside-end">
        <div class="tip">Your community is growing<p>Keep the momentum going.</p></div>
        <a href="{{ route('admin.settings') }}" class="identity"><span class="avatar">{{ $initials }}</span><div><strong>{{ $admin->name }}</strong><small>{{ $admin->owner?'Super administrator':'Administrator' }}</small></div></a>
        <form method="post" action="{{ route('admin.logout') }}">@csrf<button>Sign out</button></form>
    </div>
</aside>
<div class="workspace">
    <header>
        <button id="toggle" aria-label="Open menu"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#menu"/></svg></button>
        <span class="crumb">{{ $workspace }}</span><svg viewBox="0 0 24 24" class="crumb" aria-hidden="true"><use href="#next"/></svg><strong>@yield('title')</strong>
        <div class="tools">
            @if($current==='admin.dashboard')
                @if($preview)<a class="badge" href="{{ route('admin.dashboard') }}">Sample data · Exit preview</a>
                @elseif(!$stats['users'])<a class="badge" href="{{ route('admin.dashboard',['preview'=>1]) }}">Preview sample data</a>@endif
            @endif
            <button aria-label="Search" data-open="find"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#search"/></svg></button>
            <button aria-label="Notifications" data-open="notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#bell"/></svg></button>
            <a class="avatar" aria-label="Account settings" href="{{ route('admin.settings') }}">{{ $initials }}</a>
        </div>
    </header>
    <main class="content">
        <div class="heading split"><div><h1>@yield('title')</h1><p>@yield('subtitle')</p></div>@yield('action')</div>
        @include('admin.notice')
        @yield('content')
        <footer class="split"><span>Habit+ &nbsp; / &nbsp; Admin workspace</span><span>Last updated <time datetime="{{ now()->toIso8601String() }}">just now</time></span></footer>
    </main>
</div>
<dialog id="find"><h2>Search the workspace</h2>
<form action="{{ route('admin.users') }}"><label>Search term<input type="search" required name="q" placeholder="Member, email, habit or category"></label>
<div class="actions"><button type="button" data-close>Cancel</button><button>Users</button><button class="primary" formaction="{{ route('admin.habits') }}">Habits</button></div></form></dialog>
<dialog id="notifications"><h2>Notifications</h2>
@forelse($notifications as $item)<p>{{ $item->message }}</p>@empty<p>No recent notifications.</p>@endforelse
<div class="actions"><button data-close>Close</button><a class="primary" href="{{ route('admin.logs') }}">View logs</a></div></dialog>
@yield('dialogs')
@endsection
