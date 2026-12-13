@extends('nucleo.layouts.menu')
@section('title', '/ Periodo Nómina / Crear')
@section('page_heading', 'Nuevo Periodo de Nómina')

@section('section')
	{{ html()->form('POST')->route('cnfg-organizacionales.periodosnominas.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
