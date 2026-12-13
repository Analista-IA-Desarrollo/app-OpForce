@extends('nucleo.layouts.menu')
@section('title', '/ Tercero / Crear')
@section('page_heading', 'Nuevo Tercero')

@section('section')
	{{ html()->form('POST')->route('cnfg-organizacionales.terceros.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
