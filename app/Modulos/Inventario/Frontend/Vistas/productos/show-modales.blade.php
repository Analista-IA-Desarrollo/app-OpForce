<!-- Creates the bootstrap modal where the image will appear -->
<div class="modal fade" id="imagemodal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span
						class="sr-only">Close</span></button>
				<h4 class="modal-title" id="myModalLabel">Imagen</h4>
			</div>
			<div class="modal-body">
				<img src="" id="imagepreview" style="width: 400px; height: 264px;">
			</div>
			<div>
				<p hidden id="psinarchivos" class="text-center">
					<b>No hay archivos disponibles</b>
				</p>

				<p hidden id="pconarchivos" class="text-center">
					<b>Hay archivos disponibles, para ver haga click en descargar</b>
				</p>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-info" data-dismiss="modal">
					<span class="glyphicon glyphicon-log-out" aria-hidden="true"></span> Salir
				</button>

				@if (isset($producto->PROD_IMAGEN))
					<a href="{{ route('cnfg-organizacionales.producto.foto.eliminar', ['PROD_ID' => $producto->PROD_ID]) }}"
						class="btn btn-danger" role="button" id="btnEliminar">
						<span class="glyphicon glyphicon-trash" aria-hidden="true"></span>Eliminar
					</a>
				@endif

				<a href="{{ asset('fotos/' . $producto->PROD_IMAGEN) }}" class="btn btn-success" role="button" id="btndescargar">
					<span class="glyphicon glyphicon-save" aria-hidden="true"></span>Descargar
				</a>

			</div>
		</div>
	</div>
</div>
