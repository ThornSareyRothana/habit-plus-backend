@extends('admin.layout')
@section('title','Logs')
@section('subtitle','Review account activity and system events.')
@section('action')@if(auth('admin')->user()->owner)<button class="primary" data-open="clear">Clear logs</button>@endif @endsection
@section('content')
@include('admin.metrics',['cards'=>[['Total entries',$totals->sum(),'logs'],['Warnings',$totals['Warning']??0,'security'],['Errors',$totals['Error']??0,'fire']]])
<section class="card directory">
<div class="split"><h2>System activity</h2><div class="filters">
@foreach([''=>'All events','Info'=>'Info','Warning'=>'Warnings','Error'=>'Errors'] as $key=>$label)
<a class="badge {{ ($level??'')===$key?'':'muted' }}" href="{{ route('admin.logs',$key?['level'=>$key]:[]) }}">{{ $label }}</a>
@endforeach
</div></div>
<div class="scroll"><table><thead><tr><th>Time</th><th>Level</th><th>Event</th></tr></thead><tbody>
@forelse($logs as $log)
<tr><td>{{ \Carbon\Carbon::parse($log->created_at)->timezone($admin->timezone())->format('M j, H:i:s') }}</td><td class="{{ ['Info'=>'positive','Warning'=>'caution','Error'=>'negative'][$log->level] }}">{{ $log->level }}</td><td>{{ $log->message }}</td></tr>
@empty<tr><td colspan="3" class="empty">No logs to display</td></tr>@endforelse
</tbody></table></div>
@include('admin.pagination',['items'=>$logs])
</section>
@endsection
@section('dialogs')
<dialog id="clear"><form action="{{ route('admin.clear') }}" method="post">@csrf @method('DELETE')
<h2>Clear system logs?</h2><p>This permanently removes all workspace activity entries, including those hidden by filters.</p><div class="actions"><button type="button" data-close>Cancel</button><button class="primary">Clear logs</button></div></form></dialog>
@endsection
