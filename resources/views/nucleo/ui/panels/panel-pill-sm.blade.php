<div id="layoutPanel-pill-sm" class="col-panel col-xs-{{$col ?? '6 col-sm-4 col-lg-2'}} draggable hidden">
	<div class="panel panel-pill panel-pill-sm">
		<div class="panel-heading">
			<a class="btn-panel btn-close pull-right"><i class="fas fa-times-circle fa-fw"></i></a>
			<div class="panel-head text-center">
				<span class="panel-pill-icon">
					<i class="fas fa-2x fa-fw"></i>
				</span>
				<span class="panel-title d-inline-block text-truncate"> $title </span>
			</div>
			<div class="text-center">
				<span class="value huge" data-data="$data" id="$data">
					<i class="fas fa-circle-notch fa-spin"></i>
				</span>
			</div>
		</div>
	</div>
</div>
