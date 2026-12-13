@extends('nucleo.layouts.menu')

@section('title', '/ Personal por Planta / Editar')
@section('page_heading', 'Actualizar Personal de Planta')

@section('section')

    {{ html()->modelForm(
        $terceroPlanta,
        'PUT',
        route($route . '.update', $terceroPlanta->getKey())
    )->class('form-horizontal')->open() }}

        @rinclude('form-inputs')

    {{ html()->closeModelForm() }}

@endsection