@extends('nucleo.layouts.menu')
@section('title', '/ Muelles / Crear')
@section('page_heading', 'Nuevo Muelle')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
