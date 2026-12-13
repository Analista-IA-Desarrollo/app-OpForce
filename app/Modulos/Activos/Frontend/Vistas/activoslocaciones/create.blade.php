@extends('nucleo.layouts.menu')
@section('title', '/ Locaciones de Activos / Crear')
@section('page_heading', 'Nueva Ubicación de Activo')

@section('section')
	{{ html()->form('POST')->route('cnfg-activosfijos.activoslocaciones.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
