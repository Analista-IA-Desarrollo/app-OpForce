@extends('nucleo.layouts.menu')
@section('title', '/ Novedades / Crear')
@section('page_heading', 'Nueva Novedad')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
