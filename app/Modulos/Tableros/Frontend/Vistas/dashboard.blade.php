@extends('nucleo.layouts.menu')
@section('title', '/ Dashboard')

@include('nucleo.ui.lib.chartjs')
@include('nucleo.ui.lib.datetimepicker')

@push('head')
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
	<link rel="stylesheet" href="{{ asset('assets/stylesheets/jquery/jquery-ui.min.css') }}" media="all">
@endpush

@push('scripts')
 	@vite(['resources/js/libs/patternomaly.js'])
	{{-- Capa visual moderna del dashboard: se lee directo de resources/ (sin compilar), los cambios se ven al recargar --}}
	<style>{!! file_get_contents(app_path('Modulos/Tableros/Frontend/Estilos/dashboard-modern.css')) !!}</style>
	<script type="module">{!! file_get_contents(app_path('Modulos/Tableros/Frontend/Scripts/dashboard-modern.js')) !!}</script>
	<script src="{{ asset('assets/scripts/jquery/jquery-ui.min.js') }}"></script>
	<script src="{{ asset('assets/scripts/chart.js/dashboard.js?v=20250405') }}"></script>
	<script>
		// La pestaña guardada puede ser de otro tablero (p. ej. #dash2 en uno de una sola pestaña): entonces se abre la primera.
		(function () {
			var $panes = $('#tab-dashboard > .tab-pane');
			if (!$panes.filter('.active').length) {
				var $first = $panes.first().addClass('in active');
				$('#nav-dashboard li').removeClass('active').find('a[href="#' + $first.attr('id') + '"]').parent().addClass('active');
				window.navActive = '#' + $first.attr('id');
			}
			if (!$('#nav-dashboard li.active').length) $('#nav-dashboard li').first().addClass('active');
		})();
	</script>
	<script type="text/javascript">
		window.panels = {{ Js::from($panels) }};
		window.urlGetDataPills = '{{$path ?? 'dashboard'}}/getDataPills';
	</script>
@endpush

@section('page_heading')
	<div class="row">
		<span id="titulo">
		</span>
		<span id="filters">
			<x-forms.input type="date" column="6 col-sm-3 col-md-3 col-lg-2" 
				name="fechaIni" label="Desde"
				view-mode="months" format="YYYY-MM"
			/>
			<x-forms.input type="date" column="6 col-sm-3 col-md-3 col-lg-2" 
				name="fechaFin" label="Hasta"
				view-mode="months" format="YYYY-MM"
				:linkDate="['min' => 'fechaIni']"
			/>
			{{-- <x-forms.input type="select" column="12 col-sm-6 col-md-6 col-lg-4" 
				name="clientes" label="Cliente" multiple
					:ajax="[
						'model' => 'Cliente',
						'column' => 'CLIE_NOMBRECOMERCIAL',
					]"
			/> --}}

			@if(isset($path) && $path==='tiempofluvial')
			<x-forms.input type="select" column="12 col-sm-6 col-md-6 col-lg-4" 
				name="embarcaciones" label="Embarcaciones" multiple
				:ajax="[
					'model' => 'SelectorOpcion',
					'column' => 'SEOP_TEXT',
					'key' => 'SEOP_VALUE',
					'where' => ['SELE_ID'=>1],
				]"
			/>
			@endif
		</span>

		<span id="btns-top" class="pull-right">
			<div class="btn-group btn-recoveryPanels hidden" role="group">
				<button type="button" class="btn btn-primary dropdown-toggle" id="hiddenPanels" data-toggle="dropdown"
					aria-haspopup="true" data-tooltip="tooltip" title="Gráficos Ocultos">
					<i class="fas fa-cog" aria-hidden="true"></i>
					<span class="caret"></span>
				</button>
				<ul class="dropdown-menu dropdown-menu-right" id="listHiddenPanels" aria-labelledby="hiddenPanels">
					<li class="all"><a href="#">Todos</a></li>
				</ul>
			</div>

			<button type="button" 
				class="btn btn-default"
				onclick="toggleFullscreen(this, '#page-wrapper')"
				data-tooltip="tooltip"
				data-title="fullscreen"
			>
				<i class="fas fa-expand-arrows-alt fa-fw" aria-hidden="true"></i>
			</button>
		</span>

		{{-- Una sola lista de pestañas. Con una única pestaña no se muestra (no hay a dónde cambiar;
		     su nombre ya va en el título «Dashboard …»), pero queda en la página para el título. --}}
		<ul id="nav-dashboard" class="nav nav-pills pull-right {{ count($tabs) < 2 ? 'hidden' : '' }}" role="tablist">
			@foreach($tabs as $id => $tab)
				<li role="presentation"><a data-toggle="tab" role="tab" href="#dash{{$id}}">{{$tab}}</a></li>
			@endforeach
		</ul>

	</div>
@endsection

@section('section')

	@include('nucleo.ui.alert-email-notify')
	
	<div id="tab-dashboard" class="tab-content">

		@foreach($tabs as $id => $tab)
		<div class="tab-pane fade" id="dash{{$id}}">
			<div class="row container-dragable resizable-columns row-panel-pill">
			</div>
		</div>
		@endforeach
		
	</div>
	@include('nucleo.ui.panels.panel-chart')
	@include('nucleo.ui.panels.panel-pill-sm')
	@include('nucleo.ui.panels.panel-pill-lg')
@endsection
