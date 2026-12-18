@extends('admin.layout')
@section('title','Reports')
@section('subtitle','Review community progress and download reports.')
@section('action')<button class="primary" data-open="generate">Generate report</button>@endsection
@section('content')
<div class="grid halves">
@foreach(['Community at a glance'=>['Total members'=>number_format($stats['users']),'New in 7 days'=>$stats['newUsers'],'Active habits'=>$stats['habits'],'Average streak'=>$stats['average'].' days'],'Weekly overview'=>['Habits scheduled'=>$stats['scheduled'],'Habits completed'=>$stats['completed'],'Members checking in'=>$stats['engaged'],'Completion rate'=>$stats['rate'].'%']] as $label=>$summary)
<section class="card details"><div class="split"><h2>{{ $label }}</h2><span class="badge {{ $loop->first?'green':'' }}">{{ $loop->first?'Live':'Last 7 days' }}</span></div>
@foreach($summary as $key=>$value)<p class="split">{{ $key }}<strong>{{ $value }}</strong></p>@endforeach</section>
@endforeach
</div>
<section class="card directory"><h2>Report history</h2><p>Download previously generated reports.</p>
<div class="scroll"><table><thead><tr><th>Report name</th><th>Format</th><th>Period</th><th>Created by</th><th>Date</th><th>Action</th></tr></thead><tbody>
@forelse($reports as $report)
<tr><td>{{ $report->name }}</td><td>{{ $report->format }}</td><td>{{ $report->period }} days</td><td>{{ $report->author }}</td><td>{{ \Carbon\Carbon::parse($report->created_at)->timezone($admin->timezone())->format('M j, Y') }}</td><td><a href="{{ route('admin.download',$report->id) }}">Download</a></td></tr>
@empty<tr><td colspan="6" class="empty">No reports generated yet.</td></tr>@endforelse
</tbody></table></div>
@include('admin.pagination',['items'=>$reports])
</section>
@endsection
@section('dialogs')
<dialog id="generate" @if(request('generate')||$errors->any()) data-show @endif>
<form method="post" action="{{ route('admin.generate') }}">@csrf
<h2>Generate a report</h2><p>Export daily totals for scheduled and completed habits.</p>@include('admin.notice')
<label>Report name<input name="name" maxlength="70" value="{{ old('name','Habit completion summary') }}" required></label>
<label>Period<select name="period">@foreach([7,30,90] as $n)<option value="{{ $n }}">Last {{ $n }} days</option>@endforeach</select></label>
<label>Format<select name="format"><option>CSV</option><option>JSON</option></select></label>
<div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Generate report</button></div>
</form></dialog>
@if(session('report'))
<dialog id="ready" data-show><h2>Your report is ready</h2><p>Download it now or return to report history later.</p><div class="actions"><button data-close>Close</button><a class="primary" href="{{ route('admin.download',session('report')) }}">Download</a></div></dialog>
@endif
@endsection
