@extends('nucleo.layouts.menu')
@section('title', '/ Items de Inventario / Crear')
@section('page_heading', 'Nuevo Item de Inventario')

@section('section')
{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection
