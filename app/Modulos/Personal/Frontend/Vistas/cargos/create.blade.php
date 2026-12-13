@extends('nucleo.layouts.menu')
@section('title', '/ Cargo / Crear')
@section('page_heading', 'Nuevo Cargo')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
