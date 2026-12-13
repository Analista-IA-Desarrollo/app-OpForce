@extends('nucleo.layouts.menu')
@section('title', '/ App / Menú')
@rinclude('nestable')

@section('page_heading')
	<div class="row">
		<span id="titulo">Menú</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ URL::to('app/menu/create') }}" data-tooltip="tooltip"
				title="Crear Nuevo" name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12 col-sm-12 col-md-12 col-lg-10 col-lg-offset-1">
		<div class="col-xs-12 col-md-6">
			<h4>Menú superior</h4>
			<div class="dd" data-position="TOP">
				<ol class="dd-list">
					@if (isset($menusEditTop))
						@foreach ($menusEditTop as $key => $item)
							@if ($item['MENU_PARENT'] != 0)
							@break
						@endif
						@include('nucleo::configuracion.menu.menu-list', ['item' => $item])
					@endforeach
				@endif
				<li class="dd-item dd3-item">{{-- Requerido para no perder el dom al quedar vacío --}}</li>
			</ol>
		</div>
	</div>

	<div class="col-xs-12 col-md-6">
		<h4>Menú lateral</h4>
		<div class="dd" data-position="LEFT">
			<ol class="dd-list">
				@if (isset($menusEditLeft))
					@foreach ($menusEditLeft as $key => $item)
						@if ($item['MENU_PARENT'] != 0)
						@break
					@endif
					@include('nucleo::configuracion.menu.menu-list', ['item' => $item])
				@endforeach
			@endif
			<li class="dd-item dd3-item">{{-- Requerido para no perder el dom al quedar vacío --}}</li>
		</ol>
	</div>
</div>
</div>

@include('nucleo.ui.modals.modal-delete')
@endsection
