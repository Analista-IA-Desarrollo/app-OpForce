@extends('nucleo.layouts.menu')

@section('title', '/ Clientes / Crear')
@section('page_heading', 'Nuevo Cliente')

@section('section')
    {{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}

        @rinclude('form-inputs')

    {{ html()->form()->close() }}
@endsection