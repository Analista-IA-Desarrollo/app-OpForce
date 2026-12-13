@foreach($datosByFase as $fase => $datos)
	@if ($loop->first)
		<h5 class="text-left">
			{{ $datos->first()->tramitefase->TRFA_ORDEN . ' - ' . $datos->first()->tramitefase->TRFA_NOMBRE }}
		</h5>
    @endif

    <table>
	@foreach ($datos as $dato)
		@if ($dato->tramitecampo->TRCA_TYPE != 'file')
			@if($loop->odd)
				<tr>
			@endif
			<td style="color:{{$dato->TRDA_VALOR==='X' ? 'red':''}}">
				<b>{{ $dato->tramitecampo->TRCA_LABEL }}:</b>
				{{ $dato->TRDA_VALOR }}
			</td>

			@if($loop->even)
				</tr>
			@endif
    	@endif
	@endforeach
    </table>
@endforeach
