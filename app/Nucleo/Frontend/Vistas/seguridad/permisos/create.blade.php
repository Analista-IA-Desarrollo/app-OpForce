@extends('nucleo.layouts.menu')
@section('title', '/ Permisos / Crear')
@section('page_heading', 'Nuevo Permiso')

@section('section')
	{{ html()->form('POST')->route('auth.permisos.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
