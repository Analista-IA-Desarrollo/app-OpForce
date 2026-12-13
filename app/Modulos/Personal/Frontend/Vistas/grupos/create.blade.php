@extends('nucleo.layouts.menu')
@section('title', '/ Grupo / Crear')
@section('page_heading', 'Nuevo Grupo')

@section('section')
	{{ html()->form('POST')->route('cnfg-organizacionales.grupos.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
