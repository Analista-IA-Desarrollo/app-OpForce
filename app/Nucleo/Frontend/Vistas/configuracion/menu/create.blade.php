@extends('nucleo.layouts.menu')
@section('title', '/ App / Crear Item Menú')
@section('page_heading', 'Nuevo Item del Menú')

@section('section')
	{{ html()->form('POST')->route('app.menu.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
