@extends('nucleo.layouts.menu')
@section('title', '/ Lote Prefactura / Editar')
@section('page_heading', 'Actualizar Lote Prefactura')

@section('section')
	{{ html()->modelForm($lote, 'PUT', route($route . '.update', $lote->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

@include('nucleo.ui.modals.modal-withaction')
