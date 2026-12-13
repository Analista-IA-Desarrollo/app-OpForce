@once
@push('head')
<style>
	/* Portal del cliente · módulos (prefacturas, facturas, contratos, tarifas) */
	.pm-head { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin: 6px 0 16px; }
	.pm-head__logo { width: 52px; height: 52px; border-radius: 16px; display: grid; place-items: center; font: 800 18px/1 var(--font-display, inherit); color: #fff; background: var(--c); box-shadow: 0 10px 22px -12px var(--c); flex: none; }
	.pm-head__txt { flex: 1 1 260px; min-width: 0; }
	.pm-head__txt small { display: block; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--c); }
	.pm-head__txt h1 { margin: 2px 0 2px; font: 800 22px/1.2 var(--font-display, inherit); color: var(--text); }
	.pm-head__txt p { margin: 0; color: var(--muted); font-size: 13px; }
	.pm-tabs { display: flex; flex-wrap: wrap; gap: 6px; padding: 5px; margin-bottom: 18px; border-radius: 14px; background: var(--surface); border: 1px solid var(--border); width: fit-content; max-width: 100%; }
	.pm-tabs a { display: inline-flex; align-items: center; gap: 7px; padding: 8px 13px; border-radius: 10px; font-size: 13px; font-weight: 650; color: var(--text-2, var(--text)) !important; text-decoration: none !important; }
	.pm-tabs a:hover { background: var(--hover); }
	.pm-tabs a.is-on { background: var(--c); color: #fff !important; }
	.pm-filtros { display: flex; flex-wrap: wrap; gap: 6px; margin: 4px 0 12px; }
	.pm-filtros a { padding: 5px 11px; border-radius: 999px; font-size: 12px; font-weight: 650; border: 1px solid var(--border); background: var(--surface); color: var(--text-2, var(--text)) !important; text-decoration: none !important; }
	.pm-filtros a.is-on { border-color: var(--c); color: var(--c) !important; background: color-mix(in srgb, var(--c) 8%, var(--surface)); }
	.pm-filtros b { margin-left: 4px; opacity: .7; }
	.pm-card { background: var(--surface); border: 1px solid var(--border); border-radius: 18px; overflow: hidden; box-shadow: var(--shadow-sm); }
	.pm-tabla { width: 100%; border-collapse: collapse; font-size: 13px; }
	.pm-tabla th { padding: 11px 14px; text-align: left; font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); background: var(--subtle); border-bottom: 1px solid var(--border); white-space: nowrap; }
	.pm-tabla td { padding: 12px 14px; border-bottom: 1px solid var(--border); vertical-align: middle; color: var(--text); }
	.pm-tabla tr:last-child td { border-bottom: 0; }
	.pm-tabla tr:hover td { background: var(--hover); }
	.pm-tabla .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
	.pm-tabla small { display: block; color: var(--muted); font-size: 11.5px; margin-top: 2px; }
	.pm-estado { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 750; white-space: nowrap; color: var(--e); background: color-mix(in srgb, var(--e) 12%, transparent); }
	.pm-estado::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--e); }
	.pm-acc { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
	.pm-acc a { display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 10px; font-size: 12px; font-weight: 700; border: 1px solid var(--border); color: var(--text) !important; text-decoration: none !important; background: var(--surface); white-space: nowrap; }
	.pm-acc a:hover { border-color: var(--c); color: var(--c) !important; }
	.pm-acc a .fa-file-pdf { color: #c8343a; } .pm-acc a .fa-file-excel { color: #1f8a4c; }
	.pm-aviso { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border-radius: 14px; margin-bottom: 16px; background: color-mix(in srgb, var(--warning, #b7791f) 10%, var(--surface)); border: 1px solid color-mix(in srgb, var(--warning, #b7791f) 35%, transparent); color: var(--text); font-size: 13px; }
	.pm-aviso i { color: var(--warning, #b7791f); font-size: 18px; margin-top: 1px; }
	.pm-nota { margin: 10px 2px 0; font-size: 12px; color: var(--muted); }
	@media (max-width: 760px) {
		.pm-tabla thead { display: none; }
		.pm-tabla tr { display: block; padding: 10px 12px; border-bottom: 1px solid var(--border); }
		.pm-tabla td { display: block; padding: 5px 0; border: 0; text-align: right; overflow: hidden; }
		.pm-tabla td::before { content: attr(data-t); float: left; margin-right: 12px; font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--muted); }
		.pm-tabla td small { text-align: right; }
		.pm-tabla td.num { text-align: right; }
		.pm-acc { justify-content: flex-end; }
	}
	/* Configurar portal */
	.pm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; }
	.pm-opc { position: relative; display: flex; gap: 12px; align-items: flex-start; padding: 14px; border-radius: 16px; border: 1.5px solid var(--border); background: var(--surface); cursor: pointer; transition: border-color .2s, box-shadow .2s; margin: 0; font-weight: 400; }
	.pm-opc:hover { border-color: color-mix(in srgb, var(--c) 45%, var(--border)); }
	.pm-opc input { position: absolute; opacity: 0; pointer-events: none; }
	.pm-opc__ico { width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; flex: none; background: color-mix(in srgb, var(--c) 12%, transparent); color: var(--c); font-size: 16px; }
	.pm-opc strong { display: block; font-size: 13.5px; color: var(--text); }
	.pm-opc small { display: block; font-size: 12px; color: var(--muted); margin-top: 2px; line-height: 1.4; }
	.pm-opc__check { margin-left: auto; width: 22px; height: 22px; border-radius: 7px; border: 1.5px solid var(--border-2, var(--border)); display: grid; place-items: center; color: transparent; flex: none; transition: all .2s; }
	.pm-opc:has(input:checked) { border-color: var(--c); box-shadow: 0 0 0 4px color-mix(in srgb, var(--c) 12%, transparent); }
	.pm-opc:has(input:checked) .pm-opc__check { background: var(--c); border-color: var(--c); color: #fff; }
	.pm-opc:has(input:focus-visible) { outline: 2px solid var(--c); outline-offset: 2px; }
	.pm-sec { margin-bottom: 22px; }
	.pm-sec h2 { font: 800 15px/1.3 var(--font-display, inherit); margin: 0 0 4px; color: var(--text); }
	.pm-sec > p { margin: 0 0 12px; color: var(--muted); font-size: 13px; }
	.pm-buscar { width: 100%; max-width: 380px; margin-bottom: 10px; }
	.pm-lista-cli { max-height: 300px; overflow: auto; padding: 4px; border: 1px solid var(--border); border-radius: 14px; background: var(--subtle); }
	.pm-lista-cli label { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 10px; margin: 0; font-weight: 500; font-size: 13px; cursor: pointer; color: var(--text); }
	.pm-lista-cli label:hover { background: var(--surface); }
	.pm-lista-cli label small { color: var(--muted); margin-left: auto; font-size: 11.5px; }
	.pm-barra { display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap; padding-top: 6px; }
</style>
@endpush
@endonce
