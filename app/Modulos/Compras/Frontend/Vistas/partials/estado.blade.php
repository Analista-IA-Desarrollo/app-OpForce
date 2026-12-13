@php($e = \App\Modulos\Compras\Backend\Servicios\ComprasServicio::ESTADOS[$estado] ?? [$estado, 'info'])
<span class="sui-status sui-status--{{ $e[1] }}">{{ $e[0] }}</span>
