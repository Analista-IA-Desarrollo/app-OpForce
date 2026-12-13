{{-- Barra segmentada de avance de los ítems: cerrado · pedido · en orden · sin orden --}}
@php($tot = max(1, $items->count()))
@php($c = $items->where('SITE_ESTADOPEDIDO', 'completado')->count())
@php($p = $items->where('SITE_ESTADOPEDIDO', 'solicitado')->count())
@php($o = $items->whereNotNull('OCOM_ID')->where('SITE_ESTADOPEDIDO', 'pendiente')->count())
@php($s = $items->whereNull('OCOM_ID')->count())
<div class="cp-prog" title="{{ $c }} cerrados · {{ $p }} pedidos · {{ $o }} en orden · {{ $s }} sin orden">
	<span class="is-c" style="--w: {{ $c / $tot * 100 }}%"></span><span class="is-p" style="--w: {{ $p / $tot * 100 }}%"></span><span class="is-o" style="--w: {{ $o / $tot * 100 }}%"></span><span class="is-s" style="--w: {{ $s / $tot * 100 }}%"></span>
</div>
