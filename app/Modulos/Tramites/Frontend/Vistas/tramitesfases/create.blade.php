@extends('nucleo.layouts.menu')
@section('title', '/ Trámites Fases / Crear')
@section('page_heading', 'Nueva Fase de Trámite')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
			@rinclude('form-inputs')
			@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
		</div>
	{{ html()->form()->close() }}
@endsection
