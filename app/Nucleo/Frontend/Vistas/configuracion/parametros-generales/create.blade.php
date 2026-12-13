@extends('nucleo.layouts.menu')
@section('page_heading', 'Nuevo Parametro General')

@section('section')
	{{ html()->form('POST')->route('app.parametrosgenerales.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
