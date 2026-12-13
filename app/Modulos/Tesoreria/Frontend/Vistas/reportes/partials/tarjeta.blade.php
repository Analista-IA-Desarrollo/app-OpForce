{{-- Tarjeta de un reporte en la lista. $r = Reporte, $mio = bool --}}
@php($cfg = $r->FIRE_CONFIG ?: [])
<article class="fr-card">
	@if ($r->FIRE_FIJADO)<i class="fas fa-thumbtack fr-pin" title="Fijado en el inicio de Tesorería" aria-label="Fijado"></i>@endif
	<span class="fr-card__icon"><i class="fas {{ ! empty($cfg['graficas']) ? 'fa-chart-column' : 'fa-table-cells' }}"></i></span>
	<h3><a href="{{ route('fin.reportes.ver', $r) }}">{{ $r->FIRE_NOMBRE }}</a></h3>
	@if ($r->FIRE_DESCRIPCION)<p>{{ \Illuminate\Support\Str::limit($r->FIRE_DESCRIPCION, 140) }}</p>@endif
	<div class="fr-meta">
		<span><i class="fas fa-eye"></i>{{ $r->visibilidad_texto }}</span>
		@unless ($mio)<span><i class="fas fa-user"></i>{{ $r->duenio->name ?? $r->FIRE_CREADOPOR }}</span>@endunless
		<span><i class="fas fa-clock"></i>{{ ($r->FIRE_FECHAMODIFICADO ?? $r->FIRE_FECHACREADO)?->format('d/m/Y') }}</span>
	</div>
	@if ($r->puedeEditar(auth()->user()))
		<div class="fr-card__foot">
			<a href="{{ route('fin.reportes.editar', $r) }}" class="btn btn-default btn-sm"><i class="fas fa-pen"></i> Editar</a>
			<form method="POST" action="{{ route('fin.reportes.fijar', $r) }}">@csrf<button type="submit" class="btn btn-default btn-sm" title="{{ $r->FIRE_FIJADO ? 'Quitar del inicio de Tesorería' : 'Fijar en el inicio de Tesorería' }}"><i class="fas fa-thumbtack"></i> {{ $r->FIRE_FIJADO ? 'Desfijar' : 'Fijar' }}</button></form>
			<form method="POST" action="{{ route('fin.reportes.eliminar', $r) }}" onsubmit="return confirm('¿Eliminar el reporte «{{ addslashes($r->FIRE_NOMBRE) }}»? Quienes lo tengan compartido dejarán de verlo.');">@csrf @method('DELETE')<button type="submit" class="btn btn-default btn-sm" title="Eliminar"><i class="fas fa-trash"></i><span class="sr-only">Eliminar</span></button></form>
		</div>
	@elseif (auth()->user()->can('fin-reportes'))
		<div class="fr-card__foot">
			<form method="POST" action="{{ route('fin.reportes.duplicar', $r) }}">@csrf<button type="submit" class="btn btn-default btn-sm"><i class="fas fa-copy"></i> Duplicar para mí</button></form>
		</div>
	@endif
</article>
