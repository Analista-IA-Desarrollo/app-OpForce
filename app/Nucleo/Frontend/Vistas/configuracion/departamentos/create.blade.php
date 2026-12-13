@extends('nucleo.layouts.menu')
@section('title', '/ Departamento / Crear')
@section('page_heading', 'Nuevo Departamento')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
