<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>{{ $acta->codigo }}</title>
<style>
	@page { margin: 36px 42px; }
	body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #141b26; }
	.head { border-bottom: 3px solid #0b6e8f; padding-bottom: 8px; margin-bottom: 14px; }
	.head h1 { font-size: 17px; margin: 0; } .head small { color: #566577; }
	.code { text-align: right; font-size: 12px; width: 30%; vertical-align: top; } .code b { font-size: 16px; color: #0b6e8f; }
	table { width: 100%; border-collapse: collapse; }
	.datos td { padding: 4px 6px; border: 1px solid #d5dbe3; } .datos td.k { background: #f2f5f8; width: 22%; font-weight: bold; }
	.items { margin-top: 14px; } .items th { background: #0b6e8f; color: #fff; padding: 6px; text-align: left; font-size: 10.5px; } .items td { border-bottom: 1px solid #e3e7ec; padding: 6px; }
	.texto { margin: 14px 0; line-height: 1.5; text-align: justify; }
	.firmas { margin-top: 30px; } .firmas td { width: 50%; text-align: center; vertical-align: bottom; padding: 0 16px; }
	.firmas img { height: 70px; } .linea { border-top: 1px solid #141b26; margin-top: 4px; padding-top: 4px; }
	.pie { position: fixed; bottom: -16px; left: 0; right: 0; font-size: 9px; color: #8a94a3; text-align: center; }
</style></head>
<body>
	@php($t = $tipos[$acta->INAC_TIPO] ?? reset($tipos))
	<div class="head">
		<table><tr>
			<td><h1>Acta de {{ Str::lower($t['label']) }} de equipos tecnológicos</h1>
				<small>{{ $acta->empresa->EMPL_NOMBRECOMERCIAL ?? config('areas.brand.company') }} · Tecnología e Infraestructura</small></td>
			<td class="code">Acta<br><b>{{ $acta->codigo }}</b><br>{{ $acta->INAC_FECHA?->format('d/m/Y') }}</td>
		</tr></table>
	</div>
	<table class="datos">
		<tr><td class="k">{{ $acta->INAC_TIPO === 'devolucion' ? 'Devuelve' : 'Recibe' }}</td><td>{{ $acta->INAC_PERSONANOMBRE }}</td><td class="k">Documento</td><td>{{ $acta->INAC_PERSONADOCUMENTO }}</td></tr>
		<tr><td class="k">Cargo</td><td>{{ $acta->INAC_PERSONACARGO }}</td><td class="k">Responsable TIC</td><td>{{ $acta->responsable->name ?? '' }}</td></tr>
	</table>
	<p class="texto">
		@switch($acta->INAC_TIPO)
			@case('entrega') Se hace entrega de los siguientes equipos, de propiedad de la empresa, para el desarrollo de las funciones del cargo. Quien recibe se compromete a darles buen uso, cuidarlos y devolverlos en el estado en que los recibe, salvo el desgaste normal, y a informar a TIC cualquier daño, pérdida o falla. @break
			@case('devolucion') Se reciben en TIC los siguientes equipos devueltos, en el estado que se describe a continuación. @break
			@case('traslado') Los siguientes equipos pasan a cargo de quien firma como receptor, en el estado que se describe. @break
			@default Los siguientes equipos se dan de baja del inventario de la empresa por las razones indicadas en las observaciones.
		@endswitch
	</p>
	<table class="items">
		<thead><tr><th>Código</th><th>Equipo</th><th>Marca / modelo</th><th>Serial</th><th>Estado</th><th>Accesorios</th></tr></thead>
		<tbody>
			@foreach ($acta->items as $i)
				<tr><td><b>{{ ($specs[$i->ACFI_ID]->INES_CODIGOPTI ?? null) ?: ($i->equipo->ACFI_CODIGO ?? '') }}</b></td><td>{{ $tiposEquipo[$specs[$i->ACFI_ID]->INES_TIPO ?? 'otro']['label'] ?? '' }} · {{ $i->equipo->ACFI_DESCRIPCION ?? '' }}</td><td>{{ trim(($i->equipo->ACFI_MARCA ?? '').' '.($i->equipo->ACFI_MODELO ?? '')) }}</td><td>{{ $i->equipo->ACFI_SERIAL ?? '' }}</td><td>{{ ucfirst($i->INAI_ESTADOFISICO) }}</td><td>{{ $i->INAI_ACCESORIOS }}</td></tr>
			@endforeach
		</tbody>
	</table>
	@if ($acta->INAC_OBSERVACIONES)<p class="texto"><b>Observaciones:</b> {{ $acta->INAC_OBSERVACIONES }}</p>@endif
	<table class="firmas">
		<tr>
			<td>@if ($acta->INAC_FIRMAPERSONA)<img src="{{ $acta->INAC_FIRMAPERSONA }}">@endif<div class="linea"><b>{{ $acta->INAC_PERSONANOMBRE }}</b><br>{{ $acta->INAC_TIPO === 'devolucion' ? 'Devuelve' : 'Recibe' }} · C.C. {{ $acta->INAC_PERSONADOCUMENTO }}</div></td>
			<td>@if ($acta->INAC_FIRMARESPONSABLE)<img src="{{ $acta->INAC_FIRMARESPONSABLE }}">@endif<div class="linea"><b>{{ $acta->responsable->name ?? '' }}</b><br>Tecnología e Infraestructura</div></td>
		</tr>
	</table>
	<div class="pie">Generado por {{ config('areas.brand.name', 'OpForce') }} el {{ now()->format('d/m/Y H:i') }} · Firmada el {{ $acta->INAC_FECHAFIRMA?->format('d/m/Y H:i') ?? 'pendiente' }}</div>
</body></html>
