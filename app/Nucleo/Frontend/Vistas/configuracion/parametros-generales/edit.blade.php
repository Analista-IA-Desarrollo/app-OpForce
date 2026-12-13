@extends('nucleo.layouts.menu')
@section('page_heading', 'Actualizar Parametro General')

@section('section')
	{{ html()->modelForm($parametrogeneral, 'PUT', action('\App\Nucleo\Backend\Controladores\Configuracion\ParametroGeneralControlador@update', $parametrogeneral->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
