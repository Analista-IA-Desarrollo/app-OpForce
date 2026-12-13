@extends('nucleo.layouts.menu')
@section('title', '/ Órdenes de Compra / Crear')
@section('page_heading', 'Nueva Orden de Compra')

@section('section')
	{{ html()->form('POST')->route('cnfg-activosfijos.ordenescompras.store')->class('form-horizontal')->acceptsFiles()->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
