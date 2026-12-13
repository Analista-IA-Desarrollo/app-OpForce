{{-- Correo del estado de cuenta de cartera (lleva el PDF adjunto). --}}
@php($emp = $e['empresa'])
<!doctype html>
<html lang="es"><body style="margin:0;background:#F5F7F7;font-family:Arial,Helvetica,sans-serif;color:#17243D">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F7;padding:24px 0"><tr><td align="center">
	<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border:1px solid #E1E7E9;border-radius:16px;overflow:hidden">
		<tr><td style="background:#154A5C;color:#fff;padding:22px 26px;border-bottom:4px solid #C2782A">
			<div style="font-size:18px;font-weight:bold">{{ $emp['razonSocial'] }}</div>
			<div style="font-size:12px;color:#CDDEE4;margin-top:4px">Estado de cuenta · corte {{ $e['kpis']['fechaCorteLabel'] }}</div>
		</td></tr>
		<tr><td style="padding:24px 26px;font-size:14px;line-height:1.6">
			{!! nl2br(e($mensaje)) !!}
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;border:1px solid #E1E7E9;border-radius:12px">
				<tr><td style="padding:12px 16px;color:#4F5E64;font-size:13px">Cliente</td><td style="padding:12px 16px;text-align:right;font-weight:bold">{{ $e['nombre'] }}</td></tr>
				<tr><td style="padding:12px 16px;color:#4F5E64;font-size:13px;border-top:1px solid #ECF1F2">Pendiente de pago</td><td style="padding:12px 16px;text-align:right;font-weight:bold;color:#C2782A;border-top:1px solid #ECF1F2">{{ \App\Modulos\Cartera\Backend\Servicios\EstadoCuentaServicio::pesos($e['tV']) }}</td></tr>
				<tr><td style="padding:12px 16px;color:#4F5E64;font-size:13px;border-top:1px solid #ECF1F2">Total a pagar</td><td style="padding:12px 16px;text-align:right;font-weight:bold;color:#154A5C;font-size:16px;border-top:1px solid #ECF1F2">{{ \App\Modulos\Cartera\Backend\Servicios\EstadoCuentaServicio::pesos($e['tF'] + $e['tN']) }}</td></tr>
			</table>
			<p style="margin:0;color:#4F5E64;font-size:13px">El detalle va en el PDF adjunto. Para conciliaciones o acuerdos de pago, responda este correo o escriba a {{ $emp['email'] }} · Cel: {{ $emp['telefono'] }}.</p>
		</td></tr>
		<tr><td style="padding:14px 26px;background:#F5F7F7;color:#4F5E64;font-size:11px">{{ $emp['razonSocial'] }} · NIT {{ $emp['nit'] }} · {{ $emp['ciudad'] }}</td></tr>
	</table>
</td></tr></table>
</body></html>
