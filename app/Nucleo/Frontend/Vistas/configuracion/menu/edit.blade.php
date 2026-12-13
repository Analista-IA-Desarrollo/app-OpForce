@extends('nucleo.layouts.menu')
@section('title', '/ App / Editar Item Menú')
@section('page_heading', 'Actualizar Item del Menú')

@section('section')
	{{ html()->modelForm($menu, 'PUT', route('app.menu.update', $menu->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
