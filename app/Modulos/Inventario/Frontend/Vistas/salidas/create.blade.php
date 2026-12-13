@extends('nucleo.layouts.menu')
@section('title', '/ Salidas Inventario / Gestionar')
@section('page_heading', 'Salidas de Inventario')

@section('section')
{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection
