{{-- view('{modulo}::general.index') — usa el layout del Núcleo --}}
@extends('nucleo.layouts.menu')

@section('content')
	<h1 class="h3 mb-3">{Modulo}</h1>
	@foreach ($ejemplos as $ejemplo)
		<div>{{ $ejemplo->nombre }}</div>
	@endforeach
@endsection
