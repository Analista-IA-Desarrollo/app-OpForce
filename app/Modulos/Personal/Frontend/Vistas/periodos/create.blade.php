@extends('nucleo.layouts.menu')
@section('title', '/ Periodo / Crear')
@section('page_heading', 'Nuevo Periodo')

@section('section')
	{{ html()->form('POST')->route('cnfg-organizacionales.periodos.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
