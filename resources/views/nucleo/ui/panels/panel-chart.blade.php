<div id="layoutPanel-chart" class="col-panel {{ $draggable ?? true ? 'draggable' : ''}} {{ $resizable ?? true ? 'resizable' : ''}} {{ $show ?? false ? '' : 'hidden'}}"
>
	<div class="panel panel-xs panel-info">
		<div class="panel-heading">

			<span class="panel-title d-inline-block text-truncate"> {{$title ?? ''}} </span>

			<div class="panel-control pull-right" role="group">
				<form class="form-inline">
					<div class="form-group">
						<select class="form-control input-sm typeChart" disabled>
							<option value="bar">Barras</option>
							<option value="pie">Torta</option>
							<option value="line">Lineas</option>
						</select>
					</div>
					<div class="form-group filter">
						<div class="input-group input-group-sm dttmpicker" data-type="month">
							<input class="form-control filterChart" name="filterChart" type="text">
							<span class="input-group-addon"><i class="fas fa-calendar"></i></span>
						</div>
					</div>
					<div class="form-group">
						<a class="btn-panel btn-close"><i class="fas fa-times-circle fa-fw"></i></a>
					</div>
				</form>
			</div>
		</div>
		<div class="panel-body flot-chart">
			<canvas class="canvas-chart flot-chart-content" id="chart$count"></canvas>
		</div>
	</div>
</div>
