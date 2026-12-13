@extends('nucleo.layouts.menu')
@section('title', '/ Asistencias Jornadas Cargues / Crear')
@section('page_heading', 'Nueva Asistencia de Jornada de Cargue')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
