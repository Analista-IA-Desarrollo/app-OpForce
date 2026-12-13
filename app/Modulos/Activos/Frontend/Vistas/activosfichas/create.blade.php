@extends('nucleo.layouts.menu')
@section('title', '/ Fichas de Activos / Crear')
@section('page_heading', 'Nueva Ficha de Activo')

@section('section')
	{{ html()->form('POST')->route('cnfg-activosfijos.activosfichas.store')->class('form-horizontal')->acceptsFiles()->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
