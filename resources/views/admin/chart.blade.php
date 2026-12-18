<div class="bars">
@foreach($values as $date=>$v)
    <div title="{{ $date }} · {{ $v }}"><span>{{ $v }}</span><i class="{{ $v && $v===max($values)?'peak':'' }}" style="height:{{ $v*100/max(1,max($values)) }}%"></i><small>{{ strlen($date)===3?$date:date('D',strtotime($date)) }}</small></div>
@endforeach
</div>
