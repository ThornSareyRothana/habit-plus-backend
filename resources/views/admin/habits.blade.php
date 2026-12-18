@extends('admin.layout')
@section('title','Habits')
@section('subtitle','Manage habits and schedules across your community.')
@section('action')<button class="primary" data-open="add-habit">+ Add habit</button>@endsection
@section('content')
@include('admin.metrics',['cards'=>[['Total habits',$total,'habits'],['Active habits',$stats['habits'],'check'],['Completion rate',$stats['rate'].'%','pie','7 days']]])
<section class="card directory">
<div class="split"><h2>Habit catalog</h2>@include('admin.search',['placeholder'=>'Search habits or members'])</div>
<div class="scroll"><table><thead><tr><th>Habit</th><th>Category</th><th>Member</th><th>Schedule</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($habits as $habit)
<tr><td>{{ $habit->name }}</td><td>{{ $habit->category?:'Other' }}</td><td>{{ $habit->member }}</td><td>{{ match(implode('',$habit->days)){'1234567'=>'Daily','12345'=>'Weekdays','67'=>'Weekend',default=>collect($habit->days)->map(fn($d)=>['','Mon','Tue','Wed','Thu','Fri','Sat','Sun'][$d])->join(', ')} }}</td>
<td class="{{ $habit->active?'positive':'negative' }}">{{ $habit->active?'Active':'Inactive' }}</td><td>
<form method="post" action="{{ route('admin.toggle-habit',$habit) }}" data-confirm="{{ $habit->active?'Hide this habit from the mobile app? Check-ins will be kept.':'Show this habit in the member’s app again?' }}">@csrf @method('PATCH')
<input type="hidden" name="active" value="{{ $habit->active?0:1 }}"><button>{{ $habit->active?'Deactivate':'Activate' }}</button></form></td></tr>
@empty<tr><td colspan="6" class="empty">No habits found.</td></tr>@endforelse
</tbody></table></div>
@include('admin.pagination',['items'=>$habits])
</section>
@endsection
@section('dialogs')
<dialog id="add-habit" @if($errors->any()) data-show @endif>
<h2>Add a habit</h2>
@if($members->isEmpty())
<p>Create a member first so the habit has an owner.</p>
<div class="actions"><button data-close>Cancel</button><a class="primary" href="{{ route('admin.users') }}">Go to users</a></div>
@else
<form method="post" action="{{ route('admin.add-habit') }}">@csrf
<p>Assign a new habit to a community member.</p>@include('admin.notice')
<label>Habit name<input name="name" value="{{ old('name') }}" maxlength="120" required></label>
<label>Member<select name="user_id" required><option value="">Choose a member</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected(old('user_id')==$member->id)>{{ $member->name }} · {{ $member->email }}</option>@endforeach</select></label>
<label>Category<select name="category">@foreach(['Health','Fitness','Learning','Mindfulness','Work','Other'] as $category)<option @selected(old('category')===$category)>{{ $category }}</option>@endforeach</select></label>
<label>Schedule<select name="schedule"><option>Daily</option><option>Weekdays</option><option>Weekend</option></select></label>
<div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Create habit</button></div>
</form>@endif</dialog>
@endsection
