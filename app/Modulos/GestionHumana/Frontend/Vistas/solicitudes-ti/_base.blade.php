{{-- Solicitudes de usuario a TI: estilos propios (prefijo ghs-), mensajes y errores. Se incluye al inicio de cada pantalla. --}}
@once
<style>
.ghs-wrap { display: grid; gap: 16px; }
.ghs-aviso { display: flex; gap: 10px; align-items: flex-start; padding: 12px 16px; border-radius: 14px; border: 1px solid var(--border); background: var(--surface); color: var(--text); }
.ghs-aviso--error { border-color: color-mix(in srgb, var(--danger, #d64545) 40%, var(--border)); background: color-mix(in srgb, var(--danger, #d64545) 8%, var(--surface)); }
.ghs-aviso--error i { color: var(--danger, #d64545); margin-top: 3px; }
.ghs-aviso--ok { border-color: color-mix(in srgb, var(--success, #2f9e6a) 40%, var(--border)); background: color-mix(in srgb, var(--success, #2f9e6a) 8%, var(--surface)); }
.ghs-aviso--ok i { color: var(--success, #2f9e6a); margin-top: 3px; }
.ghs-aviso ul { margin: 0; padding-left: 18px; }
.ghs-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 99px; font-size: 11.5px; font-weight: 700; color: var(--c); background: color-mix(in srgb, var(--c) 13%, transparent); white-space: nowrap; }
.ghs-cod { font-family: var(--font-mono, monospace); font-weight: 700; white-space: nowrap; }
.ghs-filtros { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; align-items: end; }
.ghs-filtros label, .ghs-campo { display: grid; gap: 4px; margin: 0; font-size: 12px; font-weight: 650; color: var(--text-2); }
.ghs-filtros select, .ghs-filtros input, .ghs-campo input, .ghs-campo select, .ghs-campo textarea {
	box-sizing: border-box; max-width: 100%; width: 100%; padding: 9px 11px; border-radius: 10px; border: 1px solid var(--border-2, var(--border)); background: var(--input, var(--surface)); color: var(--text); font-size: 13.5px; font-weight: 500; }
.ghs-campo textarea { min-height: 90px; resize: vertical; font-family: inherit; }
.ghs-campo small { font-weight: 500; color: var(--muted); font-size: 11.5px; }
.ghs-campo--req > span::after { content: ' *'; color: var(--danger, #d64545); }
.ghs-acciones { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.ghs-estados { display: flex; gap: 8px; flex-wrap: wrap; }
.ghs-estados a { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 99px; border: 1px solid var(--border); background: var(--surface); color: var(--text-2); font-size: 12.5px; font-weight: 650; text-decoration: none; }
.ghs-estados a b { font-size: 12px; color: var(--muted); }
.ghs-estados a.is-on { border-color: var(--area); background: color-mix(in srgb, var(--area) 12%, var(--surface)); color: var(--text); }
.ghs-tabla { width: 100%; } .ghs-tabla td { vertical-align: middle !important; }
.ghs-tabla small, .ghs-card small { display: block; color: var(--muted); font-size: 11.5px; }
.ghs-tabla .ghs-nombre { font-weight: 700; color: var(--text); }
.ghs-cards { display: none; gap: 10px; }
.ghs-card { display: grid; gap: 6px; padding: 12px 14px; border-radius: 14px; border: 1px solid var(--border); border-left: 4px solid var(--c, var(--area)); background: var(--surface); color: var(--text) !important; text-decoration: none !important; }
.ghs-card__top { display: flex; justify-content: space-between; gap: 8px; align-items: center; flex-wrap: wrap; }
.ghs-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; align-items: start; }
.ghs-campo { align-content: start; }
.ghs-form { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 18px; align-items: start; }
.ghs-form h3, .ghs-panel h3 { margin: 0 0 12px; font-size: 15px; font-weight: 750; } .ghs-form h3 i, .ghs-panel h3 i { color: var(--area); margin-right: 6px; }
.ghs-tabs { display: inline-flex; padding: 4px; border-radius: 12px; background: var(--subtle, var(--surface)); border: 1px solid var(--border); gap: 4px; flex-wrap: wrap; }
.ghs-tabs label { margin: 0; cursor: pointer; } .ghs-tabs input { position: absolute; opacity: 0; width: 0; height: 0; }
.ghs-tabs span { display: inline-flex; align-items: center; gap: 7px; padding: 8px 14px; border-radius: 9px; font-size: 13px; font-weight: 700; color: var(--text-2); }
.ghs-tabs input:checked + span { background: var(--surface); color: var(--text); box-shadow: 0 1px 3px rgba(0,0,0,.12); }
.ghs-tabs input:focus-visible + span { outline: 2px solid var(--area); outline-offset: 2px; }
.ghs-checks { display: flex; flex-wrap: wrap; gap: 8px; }
.ghs-checks label { margin: 0; display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border-radius: 10px; border: 1px solid var(--border); font-size: 12.5px; font-weight: 650; cursor: pointer; }
.ghs-checks input { margin: 0; }
.ghs-buscador { position: relative; }
/* La lista va dentro del formulario (no flotando): así ningún recuadro la recorta. */
.ghs-resultados { position: static; margin-top: 6px; max-height: 320px; overflow-y: auto; border-radius: 12px; border: 1px solid var(--border); background: var(--surface); }
.ghs-resultados .ghs-buscando { padding: 9px 12px; font-size: 12.5px; color: var(--muted); }
.ghs-resultados button { display: block; width: 100%; text-align: left; padding: 9px 12px; border: 0; border-bottom: 1px solid var(--border); background: transparent; color: var(--text); font-size: 13px; }
.ghs-resultados button:hover, .ghs-resultados button:focus { background: color-mix(in srgb, var(--area) 10%, var(--surface)); outline: none; }
.ghs-resultados small { display: block; color: var(--muted); font-size: 11.5px; }
.ghs-elegido { display: grid; gap: 2px; padding: 10px 12px; border-radius: 12px; border: 1px dashed var(--area); background: color-mix(in srgb, var(--area) 6%, var(--surface)); font-size: 13px; }
.ghs-elegido b { font-size: 14px; }
.ghs-nota { font-size: 12.5px; color: var(--muted); margin: 0; }
.ghs-nota--alerta { color: var(--warning, #c98a12); font-weight: 650; }
.ghs-oculto { display: none !important; }
.ghs-datos { width: 100%; font-size: 13.5px; } .ghs-datos th { text-align: left; width: 38%; color: var(--muted); font-weight: 600; padding: 6px 12px 6px 0; vertical-align: top; } .ghs-datos td { padding: 6px 0; color: var(--text); }
.ghs-linea { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
.ghs-linea li { display: grid; grid-template-columns: 12px 1fr; gap: 10px; font-size: 13px; }
.ghs-linea li::before { content: ''; width: 10px; height: 10px; border-radius: 50%; margin-top: 4px; background: var(--c, var(--area)); }
.ghs-linea small { color: var(--muted); display: block; }
.ghs-respuesta { white-space: pre-wrap; font-size: 13px; padding: 10px 12px; border-radius: 12px; background: var(--subtle, var(--surface)); border: 1px solid var(--border); margin: 0; }
.ghs-panel { display: grid; gap: 12px; min-width: 0; }
.ghs-form > * { min-width: 0; }
.ghs-panel form { display: grid; gap: 10px; }
@media (max-width: 991px) { .ghs-form { grid-template-columns: 1fr; } }
@media (max-width: 767px) { .ghs-tabla-wrap { display: none; } .ghs-cards { display: grid; } .ghs-filtros { grid-template-columns: 1fr 1fr; } .ghs-datos th { width: 45%; } }
</style>
@endonce
@if (session('ok'))
	<div class="ghs-aviso ghs-aviso--ok" role="status"><i class="fas fa-circle-check"></i><div>{{ session('ok') }}</div></div>
@endif
@if ($errors->any())
	<div class="ghs-aviso ghs-aviso--error" role="alert"><i class="fas fa-circle-exclamation"></i><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
