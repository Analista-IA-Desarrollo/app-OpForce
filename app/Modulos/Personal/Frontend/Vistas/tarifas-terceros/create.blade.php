@extends('nucleo.layouts.menu')
@section('title', '/ Grupo Tarifa Cliente / Crear')
@section('page_heading', 'Nuevo Grupo Tarifa Cliente')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
