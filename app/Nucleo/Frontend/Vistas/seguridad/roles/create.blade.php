@extends('nucleo.layouts.menu')
@section('title', '/ Roles / Crear')
@section('page_heading', 'Nuevo Rol')

@section('section')
	{{ html()->form('POST')->route('auth.roles.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
