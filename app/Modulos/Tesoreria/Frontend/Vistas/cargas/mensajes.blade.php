{{-- Mensajes de las pantallas de Tesorería (éxito, error y validación) --}}
@if (session('fin_ok'))
	<div class="fin-msg fin-msg--ok" role="status"><i class="fas fa-circle-check"></i> {{ session('fin_ok') }}</div>
@endif
@if (session('fin_bad'))
	<div class="fin-msg fin-msg--bad" role="alert"><i class="fas fa-circle-exclamation"></i> {{ session('fin_bad') }}</div>
@endif
@if ($errors->any())
	<div class="fin-msg fin-msg--bad" role="alert"><i class="fas fa-circle-exclamation"></i> {{ implode(' ', $errors->all()) }}</div>
@endif
