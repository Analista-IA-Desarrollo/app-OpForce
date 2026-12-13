@extends('nucleo.layouts.plane')
@section('title', '/ Prefactura '.($prefact ? $prefact->PRFA_CODIGO : null))

@push('head')
 <style>
    .center-content {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh; /* Ocupa toda la pantalla */
        text-align: center; /* Centra el texto */
        background-color: #f9f9f9; /* Color de fondo opcional */
    }
    .info-card {
        padding: 20px;
        width: 100%;
        border: 1px solid #ddd;
        border-radius: 4px;
        background-color: #fff;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    .info-card h1 {
        font-size: 24px;
        margin-bottom: 15px;
    }
    .info-card p {
        margin-bottom: 10px;
        font-size: 16px;
    }
    .btn-custom {
        margin-top: 20px;
    }
</style>
@endpush

@section('body')


<div class="container center-content">
    <div class="info-card">
		<div class="alert alert-{{$class[0]}} text-center">
			<strong>
			@if($token)
				Prefactura No. {{ $prefact->PRFA_CODIGO }} {{$class[1]}}
			@else
				Tóken no válido
			@endif
			</strong>
		</div>

		<div class="">
			@if($token)
			<div class="col-row col-xs-12">
				<ul class="list-group">
					@include('nucleo.ui.list-group-item', [
						'label' => 'Periodo',
						'value' => $prefact->lote->PFLO_FECHADESDE,
					])
					@include('nucleo.ui.list-group-item', [
						'label' => 'Cliente',
						'value' => $prefact->cliente->CLIE_RAZONSOCIAL,
					])
					@include('nucleo.ui.list-group-item', [
						'label' => 'Cantidad',
						'value' => format_number($prefact->PRFA_COUNTAPUNTAMIENTOS),
					])
					@include('nucleo.ui.list-group-item', [
						'label' => 'Total',
						'value' => '$'.format_number($prefact->PRFA_SUMVALORVENTA),
					])
					@include('nucleo.ui.list-group-item', [
						'label' => 'Ubicación',
						'value' => $token->CLTK_REQLOCATION,
					])
					@include('nucleo.ui.list-group-item', [
						'label' => 'Observaciones',
						'value' => $prefact->PRFA_OBSERVACIONES,
					])
				</ul>
			</div>
			@else
			El tóken suministrado no es válido.
			@endif
		</div>
	</div>
</div>
@endsection
