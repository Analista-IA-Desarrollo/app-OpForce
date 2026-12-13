{{--
	Botón «Carga masiva» con su ventana (plantilla → subir → revisar → guardar). Úselo en cualquier pantalla:
		@include('nucleo::carga-masiva.boton', ['tipo' => 'tic-equipos'])
	Opcional: 'clase' (clases del botón), 'texto'. Si el usuario no tiene permiso para esa carga, no se muestra.
	La carga se define en config/cargas_masivas.php (App\Nucleo\Backend\Contratos\ImportadorExcel).
--}}
@php
	$cmS = \App\Nucleo\Backend\Servicios\CargaMasiva\CargaMasivaServicio::class;
	// Sin la ruta (caché de rutas vieja: «php artisan route:clear») no se muestra el botón en vez de romper la pantalla.
	try { $cmI = $cmS::importador($tipo); $cmI = $cmI->puede(auth()->user()) ? $cmI : null; } catch (\Throwable $e) { $cmI = null; }
@endphp
@if ($cmI && \Illuminate\Support\Facades\Route::has('nucleo.cargas.plantilla'))
	@php
		$cmCols = $cmS::columnas($cmI);
		$cmCfg = [
			'tipo' => $tipo, 'titulo' => $cmI->titulo(), 'descripcion' => $cmI->descripcion(), 'regla' => $cmI->reglaActualizar(), 'icono' => $cmI->icono(),
			'columnas' => array_map(fn ($c) => ['t' => $c['titulo'], 'r' => (bool) $c['requerido']], $cmCols),
			'plantilla' => route('nucleo.cargas.plantilla', $tipo),
			'conDatos' => $cmI->filasActuales() !== null ? route('nucleo.cargas.plantilla', [$tipo, 'con_datos' => 1]) : null,
			'revisar' => route('nucleo.cargas.revisar', $tipo), 'confirmar' => route('nucleo.cargas.confirmar', $tipo), 'max' => $cmI->maxFilas(),
		];
	@endphp
	{{-- Ojo: @json no admite arreglos de varias líneas con funciones; el JSON se arma arriba y se imprime escapado. --}}
	<button type="button" class="{{ $clase ?? 'eg-btn eg-btn--line' }}" data-cm-abrir="{{ json_encode($cmCfg, JSON_UNESCAPED_UNICODE) }}" title="Subir muchos registros a la vez desde un Excel">
		<i class="fas fa-file-arrow-up" aria-hidden="true"></i> {{ $texto ?? 'Carga masiva' }}
	</button>
	@once
		@push('scripts')
			<style>{!! file_get_contents(app_path('Nucleo/Frontend/Estilos/carga-masiva.css')) !!}</style>
			<script>{!! file_get_contents(app_path('Nucleo/Frontend/Scripts/carga-masiva.js')) !!}</script>
		@endpush
	@endonce
@endif
