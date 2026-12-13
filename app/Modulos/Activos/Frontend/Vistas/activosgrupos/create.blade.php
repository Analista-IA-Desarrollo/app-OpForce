@extends('nucleo.layouts.menu')
@section('title', '/ Grupos de Activos / Crear')
@section('page_heading', 'Nuevo Grupos de Activo')

@section('section')
	{{ html()->form('POST')->route('cnfg-activosfijos.activosgrupos.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
