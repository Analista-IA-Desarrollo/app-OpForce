{{-- Auditoría 2026-12: confirmación del enlace del correo. El GET no ejecuta nada; el botón envía un POST con CSRF. --}}
@extends('nucleo.layouts.plane')
@section('title', '/ Prefactura '.($prefact ? $prefact->PRFA_CODIGO : null))

@push('head')
<style>
    .center-content { display: flex; justify-content: center; align-items: center; min-height: 100vh; text-align: center; background-color: #f9f9f9; }
    .info-card { padding: 20px; width: 100%; max-width: 640px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); }
    .info-card form { margin-top: 20px; }
</style>
@endpush

@section('body')
<div class="container center-content">
    <div class="info-card">
        @if($error)
            <div class="alert alert-danger text-center"><strong>{{ $error }}</strong></div>
        @else
            <div class="alert alert-{{ $class[0] }} text-center">
                <strong>¿Confirma que la prefactura No. {{ $prefact->PRFA_CODIGO }} queda {{ $class[1] }}?</strong>
            </div>
            <ul class="list-group">
                @include('nucleo.ui.list-group-item', ['label' => 'Periodo', 'value' => $prefact->lote->PFLO_FECHADESDE])
                @include('nucleo.ui.list-group-item', ['label' => 'Cliente', 'value' => $prefact->cliente->CLIE_RAZONSOCIAL])
                @include('nucleo.ui.list-group-item', ['label' => 'Cantidad', 'value' => format_number($prefact->PRFA_COUNTAPUNTAMIENTOS)])
                @include('nucleo.ui.list-group-item', ['label' => 'Total', 'value' => '$'.format_number($prefact->PRFA_SUMVALORVENTA)])
            </ul>
            <form method="POST" action="{{ $url }}">
                @csrf
                <button type="submit" class="btn btn-{{ $class[0] }}">
                    {{ $action === 'approve' ? 'Sí, aprobar la prefactura' : 'Sí, rechazar la prefactura' }}
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
