@extends('nucleo.layouts.menu')
@section('title', '/ Perfiles de Temperaturas / Crear')
@section('page_heading', 'Nuevo Perfil Temperatura')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
