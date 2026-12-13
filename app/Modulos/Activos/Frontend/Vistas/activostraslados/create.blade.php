@extends('nucleo.layouts.menu')
@section('title', '/ Traslado de Activo / Crear')
@section('page_heading', 'Nuevo Traslado de Activo')

@section('section')
	{{ html()->form('POST')->route('cnfg-activosfijos.activostraslados.store')->class('form-horizontal')->acceptsFiles()->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
