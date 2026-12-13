<div class="row bs-wizard">
	@foreach ($tramiteradicado->tramite->tramitesfases->sortBy('TRFA_ORDEN') as $fase)
		@php
			$stepClass = 'disabled';
			if (!isset($faseorden) || $fase->TRFA_ORDEN < $faseorden->TRFA_ORDEN) {
			    $stepClass = 'complete';
			} elseif ($fase->TRFA_ORDEN == $faseorden->TRFA_ORDEN && !$tramiteradicado->tramite_finalizado) {
			    $stepClass = 'active';
			}
			
			$ansClass = '';
			$ans = '';
			if ($stepClass == 'active') {
			    $ans = $tramiteradicado->current_fase_date_init->addDays($fase->TRFA_ANSDIAS);
			    $now = \Carbon\Carbon::now();
			    $diff = $now->diffInMinutes($ans, false) / ($fase->TRFA_ANSDIAS * 3600);
			
			    if ($diff >= 0.25) {
			        $ansClass = 'success';
			    } elseif ($diff >= 0) {
			        $ansClass = 'warning';
			    } else {
			        $ansClass = 'danger';
			    }
			}
			$sizeColStep = $tramiteradicado->tramite->total_fases <= 6 ? floor(12 / $tramiteradicado->tramite->total_fases) : 2;
		@endphp
		<div class="col-xs-{{ $sizeColStep }} bs-wizard-step {{ $stepClass }}">
			<div class="bs-wizard-stepnum text-center">
				<span>{{ $fase->TRFA_NOMBRE }}</span>
			</div>

			<div class="progress">
				<div class="progress-bar"></div>
			</div>

			<a href="#" class="bs-wizard-dot" data-tooltip="tooltip" data-placement="bottom" data-container="body"
				title="{{ $tramiteradicado->current_fase_date_init . ' ' . $fase->TRFA_DESCRIPCION }}">
				<span class="fase">{{ $fase->TRFA_ORDEN }}</span>
			</a>

			@if ($stepClass == 'active')
				<div class="bs-wizard-info text-center">
					<span class="label label-{{ $ansClass }}">{{ datetime($ans, true) }}</span>
				</div>
			@endif
		</div>
	@endforeach
</div>
