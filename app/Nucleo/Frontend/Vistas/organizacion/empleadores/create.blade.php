@extends('nucleo.layouts.menu')
@section('title', '/ Empleador / Crear')
@section('page_heading', 'Nuevo Empleador')

@section('section')
	{{ html()->form('POST')->route('cnfg-organizacionales.empleadores.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
