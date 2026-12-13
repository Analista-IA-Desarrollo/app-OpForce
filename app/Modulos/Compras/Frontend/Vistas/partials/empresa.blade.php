{{-- Selector de empresa (solo si el usuario maneja varias). --}}
@if (isset($empresas) && $empresas->count() > 1)
	<form method="POST" action="{{ route('compras.empresa') }}" class="cp-empresa">
		@csrf
		<i class="fas fa-building"></i>
		<select name="EMPL_ID" onchange="this.form.submit()" aria-label="Empresa">
			@foreach ($empresas as $e)<option value="{{ $e->EMPL_ID }}" @selected($e->EMPL_ID == $empl)>{{ $e->EMPL_NOMBRECOMERCIAL }}</option>@endforeach
		</select>
	</form>
@endif
