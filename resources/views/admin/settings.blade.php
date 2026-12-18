@extends('admin.layout')
@section('title','Settings')
@section('subtitle','Manage your workspace and access.')
@section('action')<button class="primary" form="settings-form">Save changes</button>@endsection
@section('content')
<form id="settings-form" method="post" action="{{ route('admin.save') }}">@csrf @method('PATCH')</form>
<div class="grid halves settings">
<div>
<section class="card"><h2>Workspace preferences</h2><p>Personalize your admin view.</p>
<div class="fields">
<label>Display name<input form="settings-form" name="name" value="{{ old('name',$admin->name) }}" required maxlength="60"></label>
<label>Email address<input value="{{ $admin->email }}" readonly></label>
<label>Workspace name<input form="settings-form" name="workspace" value="{{ old('workspace',$workspace) }}" required maxlength="32"></label>
<label>Time zone<select form="settings-form" name="timezone">@foreach(timezone_identifiers_list() as $zone)<option @selected($zone===$admin->timezone())>{{ $zone }}</option>@endforeach</select></label>
</div></section>
<section class="card"><h2>Notification settings</h2><p>Choose what appears under the notification bell.</p>
@foreach(['member'=>'New members','habit'=>'Habit changes','check'=>'Daily check-ins','security'=>'Security alerts'] as $key=>$label)
<label class="split switch">{{ $label }}<input type="checkbox" name="events[]" form="settings-form" value="{{ $key }}" @checked(in_array($key,$events))></label>
@endforeach</section>
</div>
<div>
<section class="card"><h2>Security & access</h2><p>Leave these fields empty to keep your password.</p>
<label>Current password<input form="settings-form" type="password" name="current_password" autocomplete="current-password"></label>
<div class="fields">
<label>New password<input form="settings-form" type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72"></label>
<label>Confirm new password<input form="settings-form" type="password" name="password_confirmation" autocomplete="new-password"></label>
</div>
@if($admin->owner)<button class="secondary full" data-open="sessions">Reset all user sessions</button>@endif
</section>
<section class="card"><h2>Workspace administrators</h2>
@foreach($admins as $person)<div class="split admin-row"><span class="avatar">{{ mb_strtoupper(mb_substr($person->name,0,2)) }}</span><strong>{{ $person->name }}</strong><small class="badge muted">{{ $person->owner?'Super admin':'Admin' }}</small></div>@endforeach
@if($admin->owner)<button class="secondary full" data-open="invite">+ Add administrator</button>@endif
</section>
</div>
</div>
@endsection
@section('dialogs')
@if($admin->owner)
<dialog id="sessions"><form method="post" action="{{ route('admin.sessions') }}">@csrf @method('DELETE')
<h2>Reset all user sessions?</h2><p>Every mobile user will be signed out. This keeps their habits and check-ins.</p>
<div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Reset sessions</button></div></form></dialog>
<dialog id="invite" @if(old('dialog')==='invite') data-show @endif><form action="{{ route('admin.invite') }}" method="post">@csrf
<input type="hidden" name="dialog" value="invite">
<h2>Invite an administrator</h2><p>Generate a private link for a new workspace administrator.</p>@include('admin.notice')
<label>Name<input name="name" required maxlength="60"></label>
<label>Email address<input name="email" type="email" required></label>
<div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Create invitation</button></div></form></dialog>
@if(session('invitation'))
<dialog id="invitation" data-show><h2>Invitation ready</h2><p>Share this one-time link privately. It expires in an hour.</p><input readonly aria-label="Invitation link" value="{{ session('invitation') }}" id="link">
<div class="actions"><button data-close>Done</button><button class="primary" id="copy">Copy link</button></div></dialog>
@endif
@endif
@endsection
