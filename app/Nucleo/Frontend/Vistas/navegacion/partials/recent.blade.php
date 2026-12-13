{{-- Últimos registros del área. --}}
@if (! empty($recent) && ! empty($recent['rows']))
	<section class="eg-card eg-recent">
		<header class="eg-card__head">
			<h3><i class="fas fa-clock-rotate-left"></i> {{ $recent['title'] }}</h3>
			@isset($href)<a href="{{ $href }}" class="eg-link">Ver todos <i class="fas fa-arrow-right"></i></a>@endisset
		</header>
		<div class="table-responsive">
			<table class="table eg-mini">
				<thead><tr>@foreach ($recent['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
				<tbody>
					@foreach ($recent['rows'] as $r)
						<tr>@foreach ($r as $cell)<td>{!! $cell !!}</td>@endforeach</tr>
					@endforeach
				</tbody>
			</table>
		</div>
	</section>
@endif
