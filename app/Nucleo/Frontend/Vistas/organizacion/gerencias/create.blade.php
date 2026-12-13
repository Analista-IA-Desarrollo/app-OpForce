@extends('nucleo.layouts.menu')
@section('title', '/ Gerencia / Crear')
@section('page_heading', 'Nueva Gerencia')

@section('section')
	{{ html()->form('POST')->route('cnfg-organizacionales.gerencias.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
