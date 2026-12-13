@extends('nucleo.layouts.menu')
@section('title', '/ Preoperacionales / Editar')
@section('page_heading', 'Actualizar Reporte de Rutas')

@section('section')
	{{ html()->modelForm($preoperacional, 'PUT', route($route . '.update', $preoperacional->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
