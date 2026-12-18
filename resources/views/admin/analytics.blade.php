@extends('admin.layout')
@section('title','Analytics')
@section('subtitle','Explore how your community has been doing over the past seven days.')
@section('action')<a class="primary" href="{{ route('admin.reports',['generate'=>1]) }}">Export report</a>@endsection
@section('content')
@include('admin.metrics',['cards'=>[['Members checking in',$stats['engaged'],'users'],['Completed habits',$stats['completed'],'check'],['Completion rate',$stats['rate'].'%','pie'],['Average streak',$stats['average'].'d','fire']]])
<div class="grid halves">
<section class="card chart"><h2>Daily engagement</h2><p>Completed habits per day</p>@include('admin.chart',['values'=>$stats['counts']])</section>
<section class="card"><h2>Completion by category</h2>
@forelse($stats['categoryStats'] as $label=>$category)
@php($percent=$category['due']?round(100*$category['done']/$category['due']):0)
<div class="category"><div class="split"><span>{{ $label }}</span><strong>{{ $percent }}%</strong></div><div class="track"><i style="width:{{ $percent }}%"></i></div></div>
@empty<div class="empty">No scheduled habits yet.</div>@endforelse</section>
</div>
<section class="card chart"><div class="split"><h2>Upcoming activity</h2><span>Scheduled habits · next 7 days</span></div>
@include('admin.chart',['values'=>$upcoming])</section>
@endsection
