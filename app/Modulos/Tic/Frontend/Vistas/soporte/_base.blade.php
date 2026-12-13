{{-- Mesa de ayuda (Plataforma TI): estilos propios (prefijo pti-) y errores de validación. Se incluye al inicio de cada pantalla. --}}
@once
<style>
.pti-wrap { display: grid; gap: 16px; }
.pti-errores { display: flex; gap: 10px; align-items: flex-start; padding: 12px 16px; border-radius: 14px; border: 1px solid color-mix(in srgb, var(--danger, #d64545) 40%, var(--border)); background: color-mix(in srgb, var(--danger, #d64545) 8%, var(--surface)); color: var(--text); }
.pti-errores i { color: var(--danger, #d64545); margin-top: 3px; } .pti-errores ul { margin: 0; padding-left: 18px; }
.pti-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 99px; font-size: 11.5px; font-weight: 700; color: var(--c); background: color-mix(in srgb, var(--c) 12%, transparent); white-space: nowrap; }
.pti-sla { font-size: 12px; font-weight: 650; white-space: nowrap; }
.pti-sla--bad { color: var(--danger, #d64545); } .pti-sla--warn { color: var(--warning, #c98a12); } .pti-sla--ok { color: var(--success, #2f9e6a); } .pti-sla--mu { color: var(--muted); }
.pti-filtros { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; align-items: end; }
.pti-filtros label { display: grid; gap: 4px; margin: 0; font-size: 12px; font-weight: 650; color: var(--text-2); }
.pti-filtros select, .pti-filtros input { width: 100%; padding: 8px 10px; border-radius: 10px; border: 1px solid var(--border-2, var(--border)); background: var(--input, var(--surface)); color: var(--text); font-size: 13px; }
.pti-filtros .pti-acciones { display: flex; gap: 8px; }
.pti-nota { font-size: 12.5px; color: var(--muted); margin: 0; }
.pti-tabla { width: 100%; }
.pti-tabla td { vertical-align: middle !important; }
.pti-tabla .pti-asunto { font-weight: 650; color: var(--text); } .pti-tabla small { display: block; color: var(--muted); font-size: 11.5px; }
.pti-cod { font-family: var(--font-mono, monospace); font-weight: 700; white-space: nowrap; }
.pti-cards { display: none; gap: 10px; }
.pti-card { display: grid; gap: 6px; padding: 12px 14px; border-radius: 14px; border: 1px solid var(--border); border-left: 4px solid var(--c, var(--area)); background: var(--surface); color: var(--text) !important; text-decoration: none !important; }
.pti-card__top { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
.pti-card__tit { font-weight: 700; font-size: 14px; line-height: 1.35; }
.pti-card__meta { font-size: 12px; color: var(--muted); display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.pti-form { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 18px; align-items: start; }
.pti-form h3 { margin: 0 0 12px; font-size: 15px; font-weight: 750; } .pti-form h3 i { color: var(--area); margin-right: 6px; }
.pti-check { display: flex !important; align-items: center; gap: 8px; grid-template-columns: none !important; font-weight: 600; }
.pti-check input { width: auto !important; }
.pti-oculto { display: none !important; }
.pti-auto { border-left: 4px solid var(--area); }
.pti-auto dl { display: grid; grid-template-columns: auto 1fr; gap: 6px 12px; margin: 0 0 8px; font-size: 13px; }
.pti-auto dt { color: var(--muted); font-weight: 600; } .pti-auto dd { margin: 0; color: var(--text); font-weight: 600; min-width: 0; overflow-wrap: anywhere; }
.pti-auto dd small { display: block; color: var(--muted); font-weight: 500; font-size: 12px; }
.pti-adj { list-style: none; margin: 0 0 10px; padding: 0; display: grid; gap: 6px; }
.pti-adj li { display: flex; align-items: center; gap: 8px; font-size: 13px; } .pti-adj small { color: var(--muted); margin-left: auto; }
.pti-parecido { padding: 10px 12px; border-radius: 12px; border: 1px solid var(--border); background: var(--subtle); display: grid; gap: 4px; font-size: 13px; }
.pti-parecido p { margin: 0; white-space: pre-line; color: var(--text-2); }
.pti-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; }
.pti-kpi { padding: 14px 16px; border-radius: 16px; border: 1px solid var(--border); background: var(--surface); display: grid; gap: 4px; }
.pti-kpi b { font-size: 22px; font-weight: 800; letter-spacing: -.02em; } .pti-kpi span { font-size: 12px; color: var(--muted); font-weight: 600; }
.pti-graficos { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; }
.pti-grafico { position: relative; height: 260px; }
.pti-problema { display: grid; gap: 8px; border-left: 4px solid var(--c, var(--area)); }
.pti-problema h3 { margin: 0; font-size: 15px; font-weight: 750; }
.pti-problema__meta { display: flex; flex-wrap: wrap; gap: 6px 12px; font-size: 12.5px; color: var(--text-2); }
.pti-problema details summary { cursor: pointer; font-size: 12.5px; font-weight: 650; color: var(--area); }
.pti-problema ul { margin: 6px 0 0; padding-left: 18px; font-size: 12.5px; }
.pti-estrellas { display: flex; gap: 6px; flex-wrap: wrap; }
.pti-estrellas label { margin: 0; cursor: pointer; } .pti-estrellas input { position: absolute; opacity: 0; width: 0; height: 0; }
.pti-estrellas span { display: inline-flex; padding: 6px 10px; border-radius: 10px; border: 1.5px solid var(--border); font-size: 12.5px; font-weight: 650; }
.pti-estrellas input:checked + span { border-color: var(--c); background: color-mix(in srgb, var(--c) 14%, var(--surface)); }
.pti-estrellas input:focus-visible + span { outline: 2px solid var(--c); outline-offset: 2px; }
@media (max-width: 991px) { .pti-form { grid-template-columns: 1fr; } }
@media (max-width: 767px) {
	.pti-tabla-wrap { display: none; } .pti-cards { display: grid; }
	.pti-graficos { grid-template-columns: 1fr; }
	.pti-filtros { grid-template-columns: 1fr 1fr; }
}
</style>
@endonce
@if ($errors->any())
	<div class="pti-errores" role="alert"><i class="fas fa-circle-exclamation"></i><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
