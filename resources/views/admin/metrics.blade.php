<div class="metrics">
@foreach($cards as $card)
<section class="card metric">
    <div class="split"><strong>{{ $card[0] }}</strong><span class="tile {{ ['purple','green','amber','red'][$loop->index] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><use href="#{{ $card[2] }}"/></svg></span></div>
    <div class="split"><b>{{ is_numeric($card[1])?number_format($card[1]):$card[1] }}</b><small class="{{ str_contains($card[3]??'','↘')?'negative':'positive' }}">{{ $card[3]??'' }}</small></div>
</section>
@endforeach
</div>
