{{-- INDEGA nativo · supervisor y patinador: su app pasa a OpForce en la siguiente fase --}}
@extends('indega::nativo.piso.base')
@section('titulo', ucfirst($p->PERS_ROL))

@section('cuerpo')
<div class="arm-shell">
	<header class="arm-topbar">
		<div class="arm-topbar-left">
			<div class="arm-avatar" style="background:{{ $p->paraVista()['color'] }}">{{ mb_substr($p->nombre, 0, 1) }}</div>
			<div><div class="arm-name">{{ $p->nombre }}</div><div class="arm-sector">{{ $p->bodega?->BODE_NOMBRE }}</div></div>
		</div>
		<div class="arm-topbar-right">
			<form method="POST" action="{{ route('indega.piso.salir') }}">@csrf<button class="arm-icon-btn" title="Salir" id="salir"></button></form>
		</div>
	</header>
	<main class="arm-main">
		<div class="arm2-fam arm2-fam--none">
			<div class="arm2-fam-lock">🛠</div>
			<div>
				<div class="arm2-fam-k">{{ $p->PERS_ROL === 'supervisor' ? 'Supervisor' : 'Patinador' }}</div>
				<div class="arm2-fam-t">Tu pantalla está en camino</div>
				<div class="arm2-fam-d">La app del {{ $p->PERS_ROL }} se está pasando a {{ config('areas.brand.name', 'OpForce') }}. Mientras tanto, tu coordinador puede asignar familias y marbetes desde el panel de INDEGA.</div>
			</div>
		</div>
	</main>
</div>
@endsection
@push('scripts')<script>document.getElementById('salir').innerHTML = IDG.I.logout;</script>@endpush
