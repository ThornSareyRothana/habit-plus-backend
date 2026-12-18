@extends('admin.layout')
@section('title','Dashboard')
@section('subtitle','Here’s how your community is doing today.')
@section('action')<button class="primary" data-open="add-user">+ Add user</button>@endsection
@section('content')
@include('admin.metrics',['cards'=>[
    ['Total users',$stats['users'],'users',$preview?'↗ 12%':'+'.$stats['newUsers'].' in 7 days'],
    ['Active habits',$stats['habits'],'habits',$preview?'↗ 5%':'+'.$stats['newHabits'].' in 7 days'],
    ['Average streak',$stats['average'].'d','fire','Per user'],
    ['Completion rate',$stats['rate'].'%','pie',$preview?'↘ 2%':'7 days']
]])
<div class="grid weekly">
    <section class="card chart">
        <div class="split"><h2>Weekly completions</h2><span class="badge muted">{{ $preview?'This week':'Last 7 days' }}</span></div>
        <div class="summary"><b>{{ number_format($stats['completed']) }}</b> habits completed</div>
        @include('admin.chart',['values'=>$stats['counts']])
    </section>
    <section class="card leaders"><h2>Leading the way</h2><p>Your most consistent members</p>
    @forelse($stats['leaders'] as [$name,$days])
        <div class="person"><span class="avatar {{ ['purple','green','amber','red'][$loop->index] }}">{{ mb_strtoupper(mb_substr($name,0,2)) }}</span><strong>{{ $name }}</strong><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#fire"/></svg>{{ $days }} {{ Str::plural('day',$days) }}</div>
    @empty<div class="empty">Members appear here after their first check-in.</div>@endforelse
    </section>
</div>
<div class="grid bottom">
    <section class="card members"><h2>New members</h2>
        <div class="summary"><b>{{ array_sum($stats['weeks']) }}</b><span class="badge">This month</span></div>
        @foreach($stats['weeks'] as $week)
            <div class="split"><span>Week {{ $loop->iteration }}</span><strong>{{ $week }}</strong></div>
        @endforeach
    </section>
    <section class="card"><h2>Popular categories</h2>
    @forelse(array_slice($stats['categories'],0,4,true) as $label=>$count)
        @php($percent=round(100*$count/array_sum($stats['categories'])))
        <div class="category"><div class="split"><span>{{ $label }}</span><strong>{{ $percent }}%</strong></div><div class="track"><i style="width:{{ $percent }}%"></i></div></div>
    @empty<div class="empty">Categories will appear as members add habits.</div>@endforelse
    </section>
    <section class="card activity"><h2>Recent activity</h2>
    @forelse($recent as $item)
        <div><span class="tile {{ ['check'=>'green','habit'=>'amber','security'=>'red'][$item->event]??'purple' }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#{{ $item->event==='report'?'reports':$item->event }}"/></svg></span>{{ $item->message }}</div>
    @empty<div class="empty">No recent activity.</div>@endforelse
    </section>
</div>
@endsection
@section('dialogs') @include('admin.add-user') @endsection
