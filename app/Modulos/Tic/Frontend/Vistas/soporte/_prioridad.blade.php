{{-- Prioridad del caso. $prioridad = código TISO_PRIORIDAD. --}}
@php($__p = \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::prioridad($prioridad))
<span class="pti-chip" style="--c: {{ \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::colorPrioridad($__p) }};"><i class="fas fa-signal"></i> {{ $__p }}</span>
