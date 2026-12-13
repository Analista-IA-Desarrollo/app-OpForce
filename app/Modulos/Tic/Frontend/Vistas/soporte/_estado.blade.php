{{-- Estado del caso con el texto de la Plataforma TI. $estado = código TISO_ESTADO. --}}
@php($__t = \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::estado($estado))
<span class="pti-chip" style="--c: {{ \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::colorEstado($__t) }};"><i class="{{ \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::ESTADOS[$__t][2] ?? 'fas fa-circle' }}"></i> {{ $__t }}</span>
