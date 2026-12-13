@extends('nucleo.layouts.menu')
@section('title', '/ Celulares de campo')
@section('page_heading', 'Celulares de campo')
@section('section')
    <p class="text-muted">
        Celulares personales autorizados para la app de campo (<a href="{{ route('cf.campo.inicio') }}" target="_blank">campo-fluvial</a>).
        La sesión sin señal dura {{ $horas }} h y se renueva cada vez que el celular sincroniza.
        Retirar el acceso obliga a entrar de nuevo con usuario y contraseña; lo pendiente en el celular no se pierde.
    </p>
    <table class="table" id="tabla">
        <thead>
            <tr><th>Usuario</th><th>Celular</th><th>Consentimiento</th><th>Última sincronización</th><th>Vence</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($lista as $d)
            @php
                $estado = $d->DISP_REVOCADO ? 'Retirado' : (! $d->DISP_EXPIRA || $d->DISP_EXPIRA->isPast() ? 'Vencido' : 'Vigente');
            @endphp
            <tr>
                <td>{{ $d->usuario->name ?? '—' }} <small class="text-muted">{{ $d->usuario->username ?? '' }}</small></td>
                <td>{{ $d->DISP_NOMBRE }}</td>
                <td>{{ $d->DISP_CONSENTIMIENTO?->format('d/m/Y H:i') ?? '—' }}</td>
                <td>{{ $d->DISP_ULTIMOSYNC?->format('d/m/Y H:i') ?? '—' }}
                    @if ($d->DISP_DESFASEMS !== null && abs($d->DISP_DESFASEMS) > 60000)
                        <small class="text-warning" title="Diferencia entre el reloj del celular y el del servidor">reloj {{ $d->DISP_DESFASEMS > 0 ? '+' : '' }}{{ round($d->DISP_DESFASEMS / 60000) }} min</small>
                    @endif
                </td>
                <td>{{ $d->DISP_EXPIRA?->format('d/m/Y H:i') ?? '—' }}</td>
                <td><span class="label label-{{ $estado === 'Vigente' ? 'success' : ($estado === 'Vencido' ? 'warning' : 'default') }}">{{ $estado }}</span></td>
                <td class="text-right">
                    @unless ($d->DISP_REVOCADO)
                        <form method="POST" action="{{ route('cf.campo.dispositivos.revocar', $d->DISP_ID) }}" onsubmit="return confirm('¿Retirar el acceso de este celular?')">
                            @csrf
                            <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-ban"></i> Retirar acceso</button>
                        </form>
                    @endunless
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted">Aún no hay celulares autorizados.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
