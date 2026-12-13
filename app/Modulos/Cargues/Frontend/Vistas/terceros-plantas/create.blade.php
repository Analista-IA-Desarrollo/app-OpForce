@extends('nucleo.layouts.menu')

@section('title', '/ Personal por Planta / Crear')
@section('page_heading', 'Asignar Personal de Planta')

@section('section')

    {{ html()->form('POST')
        ->route($route . '.store')
        ->class('form-horizontal')
        ->open() }}

        @rinclude('form-inputs')

    {{ html()->form()->close() }}

@endsection