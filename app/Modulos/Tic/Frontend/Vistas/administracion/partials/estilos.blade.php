{{-- Plataforma TI · estilos comunes de las pantallas del área (documentos, presupuesto, facturas, encuesta, administración). --}}
@once
@push('head')
<style>
	.pti { --c: #3F6E7D; --area: #3F6E7D; }
	.pti .pti-intro { margin: -4px 0 16px; color: var(--text-2); font-size: 13.5px; max-width: 900px; }
	.pti .eg-kpis { margin-bottom: 16px; }
	.pti .pti-kpi { cursor: pointer; text-decoration: none; color: inherit; }
	.pti .pti-kpi.is-sel .eg-kpi { box-shadow: 0 0 0 2px var(--area); }
	.pti .pti-tabla { width: 100%; }
	.pti .pti-tabla td, .pti .pti-tabla th { vertical-align: middle !important; }
	.pti .pti-tabla td.num, .pti .pti-tabla th.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
	.pti .pti-tabla tr[data-href] { cursor: pointer; }
	.pti .pti-tabla tr[data-href]:hover td { background: color-mix(in srgb, var(--area) 5%, transparent); }
	.pti .pti-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 750; white-space: nowrap;
		background: color-mix(in srgb, var(--muted) 14%, transparent); color: var(--text-2); }
	.pti .pti-badge--ok { background: color-mix(in srgb, var(--success) 14%, transparent); color: var(--success); }
	.pti .pti-badge--warn { background: color-mix(in srgb, var(--warning) 15%, transparent); color: var(--warning); }
	.pti .pti-badge--bad { background: color-mix(in srgb, var(--danger) 13%, transparent); color: var(--danger); }
	.pti .pti-badge--info { background: color-mix(in srgb, var(--info) 13%, transparent); color: var(--info); }
	.pti .pti-sub { display: block; font-size: 11.5px; color: var(--muted); }
	.pti .pti-acciones { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
	.pti .pti-acciones form { margin: 0; }
	.pti .pti-grid2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
	.pti .pti-grid3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
	.pti .pti-card { margin-bottom: 16px; }
	.pti .pti-card h3 { margin-top: 0; }
	.pti .pti-matriz td, .pti .pti-matriz th { text-align: center; }
	.pti .pti-matriz td:first-child, .pti .pti-matriz th:first-child { text-align: left; }
	.pti .pti-matriz a { font-weight: 700; }
	.pti .pti-calor td.c { text-align: right; font-variant-numeric: tabular-nums; font-size: 12px; background: color-mix(in srgb, var(--area) var(--p, 0%), transparent); }
	.pti .pti-hallazgos { margin: 0; padding: 0; list-style: none; display: grid; gap: 8px; }
	.pti .pti-hallazgos li { display: flex; gap: 10px; align-items: flex-start; padding: 10px 12px; border-radius: 12px; background: var(--subtle); font-size: 13.5px; }
	.pti .pti-hallazgos li i { color: var(--area); margin-top: 3px; }
	.pti .pti-filtros { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 16px; }
	.pti .pti-filtros select, .pti .pti-filtros input[type=search] { height: 38px; border-radius: 11px; border: 1px solid var(--border-2); background: var(--surface); color: var(--text); padding: 0 10px; font-size: 13px; }
	.pti .pti-filtros input[type=search] { width: 260px; max-width: 100%; }
	.pti .pti-chips { display: flex; flex-wrap: wrap; gap: 6px; }
	.pti .pti-nota { font-size: 12px; color: var(--muted); margin: 8px 0 0; }
	.pti .pti-dist { display: inline-flex; gap: 2px; align-items: flex-end; height: 22px; }
	.pti .pti-dist span { width: 8px; background: var(--area); border-radius: 2px 2px 0 0; min-height: 1px; }
	.pti .pti-error { color: var(--danger); font-weight: 650; }
	.pti .pti-ok { color: var(--success); font-weight: 650; }
	.pti details.pti-mas summary { cursor: pointer; color: var(--area); font-weight: 650; font-size: 13px; margin: 6px 0; }
	.pti .pti-cfg fieldset { border: 1px solid var(--border); border-radius: 14px; padding: 12px 14px 4px; margin: 0 0 14px; }
	.pti .pti-cfg legend { width: auto; border: 0; padding: 0 6px; margin: 0; font-size: 14px; font-weight: 800; color: var(--text); }
	.pti .pti-cfg .pti-cfg__d { font-size: 12px; color: var(--muted); margin: 0 0 8px; }
	.pti .pti-cfg__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0 14px; }
	.pti .pti-cfg__grid .is-full { grid-column: 1 / -1; }
	.cp-dialog .pti-row3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 12px; }
	.cp-dialog { max-height: calc(100vh - 32px); }
	@media (max-width: 991px) { .pti .pti-grid3 { grid-template-columns: 1fr 1fr; } }
	@media (max-width: 767px) {
		.pti .pti-grid2, .pti .pti-grid3, .cp-dialog .pti-row3 { grid-template-columns: 1fr; }
		.pti .pti-filtros > * { flex: 1 1 140px; }
		.pti .pti-filtros input[type=search] { width: 100%; }
		.pti .pti-ocultar-cel { display: none; }
	}
</style>
@endpush
@endonce
