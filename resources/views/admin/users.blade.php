@extends('admin.layout')
@section('title','Users')
@section('subtitle','Manage the members of your Habit+ community.')
@section('action')<button class="primary" data-open="add-user">+ Add user</button>@endsection
@section('content')
@include('admin.metrics',['cards'=>[['Total users',$total,'users'],['Active',$active,'check'],['New this month',$new,'member'],['Inactive',$total-$active,'security']]])
<section class="card directory">
<div class="split"><h2>Community members</h2>@include('admin.search',['placeholder'=>'Search by name or email'])</div>
<div class="scroll"><table><thead><tr><th>Name</th><th>Email</th><th>Habits</th><th>Joined</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
@forelse($users as $user)
<tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->habits_count }}</td><td>{{ $user->created_at->timezone($admin->timezone())->format('M j, Y') }}</td><td class="{{ $user->active?'positive':'negative' }}">{{ $user->active?'Active':'Inactive' }}</td>
<td><form method="post" action="{{ route('admin.status',$user) }}" data-confirm="{{ $user->active?'Deactivate this member and sign them out on all devices?':'Allow this member to sign in again?' }}">@csrf @method('PATCH')
<input type="hidden" name="active" value="{{ $user->active?0:1 }}"><button>{{ $user->active?'Deactivate':'Activate' }}</button></form></td></tr>
@empty<tr><td colspan="6" class="empty">No members found.</td></tr>@endforelse
</tbody></table></div>
@include('admin.pagination',['items'=>$users])
</section>
@endsection
@section('dialogs') @include('admin.add-user') @endsection
