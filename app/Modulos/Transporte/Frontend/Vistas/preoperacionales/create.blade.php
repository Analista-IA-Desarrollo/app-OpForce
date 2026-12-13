@extends('nucleo.layouts.menu')
@section('title', '/ Preoperacionales / Crear')
@section('page_heading', 'Nuevo Reporte de Rutas')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
