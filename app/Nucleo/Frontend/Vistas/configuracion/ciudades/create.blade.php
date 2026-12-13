@extends('nucleo.layouts.menu')
@section('title', '/ Ciudad / Crear')
@section('page_heading', 'Nueva Ciudad')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
