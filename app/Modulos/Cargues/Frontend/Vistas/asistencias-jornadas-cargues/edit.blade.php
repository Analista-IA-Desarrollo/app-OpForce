@extends('nucleo.layouts.menu')
@section('title', '/ Asistencias Jornadas Cargues / Editar')
@section('page_heading', 'Actualizar Asistencia de Jornada de Cargue')

@section('section')
	{{ html()->modelForm($asistencia, 'PUT', route($route . '.update', $asistencia->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
