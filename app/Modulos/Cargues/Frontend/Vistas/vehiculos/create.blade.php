@extends('nucleo.layouts.menu')
@section('title', '/ Vehículos / Crear')
@section('page_heading', 'Nuevo Vehículo')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
