{{-- Plataforma TI · inventario y mantenimientos: estilos propios (prefijo pti-), sobre los tokens de ecogestion.css --}}
<style>
	.pti { --ok: var(--success, #008358); --warn: var(--warning, #996b00); --bad: var(--danger, #be222a); }
	.pti-head { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; margin-bottom: 14px; }
	.pti-head__acts { display: flex; flex-wrap: wrap; gap: 8px; }
	.pti .eg-btn { --c: var(--area); height: 38px; }
	.pti .eg-btn--sm { height: 32px; padding: 0 11px; font-size: 12.5px; border-radius: 10px; }
	.pti .eg-btn--peligro { background: var(--surface); color: var(--bad) !important; border-color: color-mix(in srgb, var(--bad) 40%, var(--border)); }
	.pti-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
	.pti-fams { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-bottom: 14px; }
	.pti-fam { text-align: left; padding: 12px 14px; border-radius: 16px; border: 1.5px solid var(--border); background: var(--surface); cursor: pointer; transition: border-color .2s, transform .2s; color: var(--text); }
	.pti-fam:hover { transform: translateY(-2px); border-color: color-mix(in srgb, var(--area) 45%, var(--border)); }
	.pti-fam.is-on { border-color: var(--area); box-shadow: 0 0 0 3px color-mix(in srgb, var(--area) 15%, transparent); }
	.pti-fam small { display: block; color: var(--muted); font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
	.pti-fam b { display: block; font: 800 26px var(--font-display, inherit); margin: 2px 0; }
	.pti-fam span { color: var(--muted); font-size: 12px; }
	.pti-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-bottom: 14px; }
	.pti-kpi { padding: 12px 14px; border-radius: 16px; background: var(--surface); border: 1px solid var(--border); border-top: 3px solid var(--k, var(--border)); }
	.pti-kpi small { display: block; color: var(--muted); font-size: 12px; font-weight: 650; }
	.pti-kpi b { display: block; font: 800 24px var(--font-display, inherit); color: var(--k, var(--text)); margin: 2px 0; }
	.pti-kpi span { color: var(--muted); font-size: 11.5px; }
	.pti-kpi.is-ok { --k: var(--ok); } .pti-kpi.is-warn { --k: var(--warn); } .pti-kpi.is-bad { --k: var(--bad); }
	.pti-tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px; border-bottom: 1px solid var(--border); padding-bottom: 8px; }
	.pti-tabs button, .pti-tabs a { border: 0; background: none; padding: 7px 12px; border-radius: 10px; font-weight: 700; font-size: 13px; color: var(--muted) !important; text-decoration: none !important; }
	.pti-tabs .is-on { background: color-mix(in srgb, var(--area) 12%, transparent); color: var(--area) !important; }
	.pti-filtros { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 10px; }
	.pti-filtros input, .pti-filtros select, .pti-in { height: 38px; padding: 0 10px; border-radius: 11px; border: 1px solid var(--border-2, var(--border)); background: var(--surface); color: var(--text); font-size: 13px; max-width: 100%; }
	.pti-filtros input[type=search] { min-width: 240px; flex: 1 1 240px; }
	.pti-card { background: var(--surface); border: 1px solid var(--border); border-radius: 18px; padding: 14px 16px; margin-bottom: 14px; }
	.pti-card h3 { margin: 0 0 4px; font-size: 15px; font-weight: 800; }
	.pti-card > p.pti-mu { margin-top: 0; }
	.pti-grid2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 14px; }
	.pti-grid4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; }
	.pti-tw { overflow-x: auto; -webkit-overflow-scrolling: touch; }
	.pti-t { width: 100%; border-collapse: collapse; font-size: 13px; }
	.pti-t th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); padding: 8px 10px; border-bottom: 2px solid var(--border); white-space: nowrap; }
	.pti-t td { padding: 8px 10px; border-bottom: 1px solid var(--border); vertical-align: top; }
	.pti-t tr.is-link { cursor: pointer; } .pti-t tr.is-link:hover td { background: var(--hover, var(--subtle)); }
	.pti-t tr.is-sel td { background: color-mix(in srgb, var(--area) 8%, transparent); }
	.pti-t td.n, .pti-t th.n { text-align: right; white-space: nowrap; }
	.pti-mu { color: var(--muted); font-size: 12px; }
	.pti-tag { display: inline-flex; align-items: center; gap: 4px; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 750; color: var(--c, var(--text-2)); background: color-mix(in srgb, var(--c, var(--muted)) 12%, transparent); margin: 0 3px 3px 0; white-space: nowrap; }
	.pti-tag.ok { --c: var(--ok); } .pti-tag.warn { --c: var(--warn); } .pti-tag.bad { --c: var(--bad); } .pti-tag.info { --c: var(--info, #2f63c9); }
	.pti-bar { display: grid; grid-template-columns: minmax(90px, 40%) 1fr 40px; gap: 8px; align-items: center; font-size: 12.5px; margin: 5px 0; }
	.pti-bar i { display: block; height: 8px; border-radius: 99px; background: var(--c, var(--area)); width: var(--w); min-width: 2px; }
	.pti-bar em { font-style: normal; text-align: right; font-weight: 700; }
	.pti-prog { height: 6px; border-radius: 99px; background: var(--subtle); overflow: hidden; margin: 6px 0; } .pti-prog i { display: block; height: 100%; width: var(--w); background: var(--c, var(--area)); }
	.pti-alerta { cursor: pointer; } .pti-alerta b { font: 800 28px var(--font-display, inherit); color: var(--c, var(--ok)); }
	.pti-pie { display: flex; align-items: center; gap: 8px; justify-content: space-between; margin-top: 8px; flex-wrap: wrap; }
	.pti-datos { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 8px; }
	.pti-datos > div { padding: 8px 11px; border-radius: 12px; background: var(--subtle); min-width: 0; }
	.pti-datos > div.full { grid-column: 1 / -1; }
	.pti-datos dt { font-size: 11px; color: var(--muted); font-weight: 650; } .pti-datos dd { margin: 1px 0 0; font-weight: 650; font-size: 13px; word-break: break-word; white-space: pre-line; }
	.pti-hist { list-style: none; padding: 0; margin: 0; } .pti-hist li { padding: 8px 0; border-bottom: 1px solid var(--border); font-size: 13px; }
	.pti-hist li b { margin-right: 6px; }
	.pti-modal { border: 0; border-radius: 20px; padding: 0; width: min(640px, calc(100vw - 24px)); max-height: calc(100vh - 32px); background: var(--surface); color: var(--text); box-shadow: 0 30px 60px -20px rgba(0,0,0,.45); }
	.pti-modal.is-w { width: min(980px, calc(100vw - 24px)); }
	.pti-modal::backdrop { background: rgba(15, 23, 42, .45); }
	.pti-modal__b { padding: 18px 20px; }
	.pti-modal h3 { margin: 0 0 12px; font-size: 17px; font-weight: 800; }
	.pti-acts { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; margin-top: 14px; }
	.pti-chk { display: flex; gap: 8px; align-items: flex-start; font-weight: 500 !important; font-size: 13px; margin: 4px 0 !important; cursor: pointer; }
	.pti-chk input { margin-top: 3px; }
	.pti-barra { position: sticky; bottom: 8px; z-index: 5; margin-top: 10px; padding: 10px 12px; border-radius: 16px; background: var(--surface); border: 1.5px solid var(--area); box-shadow: 0 6px 24px rgba(0,0,0,.18); }
	.pti-barra .pti-filtros { margin: 0; }
	.pti-cal { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px; }
	.pti-cal__h { font-size: 11px; font-weight: 800; color: var(--muted); text-align: center; padding: 4px; }
	.pti-cal__d { min-height: 86px; border: 1px solid var(--border); border-radius: 10px; padding: 4px; font-size: 11px; background: var(--surface); overflow: hidden; }
	.pti-cal__d.vac { background: transparent; border-style: dashed; } .pti-cal__d.nolab { background: var(--subtle); } .pti-cal__d.hoy { border-color: var(--area); border-width: 2px; }
	.pti-cal__d.cl { cursor: pointer; } .pti-cal__n { font-weight: 800; }
	.pti-cal__e { margin-top: 2px; padding: 1px 4px; border-radius: 5px; background: var(--subtle); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; border-left: 3px solid var(--c, var(--border)); }
	.pti-cal__e.bad { --c: var(--bad); } .pti-cal__e.warn { --c: var(--warn); } .pti-cal__e.ok { --c: var(--ok); }
	.pti-toast { position: fixed; left: 50%; bottom: 22px; transform: translateX(-50%); z-index: 3000; padding: 10px 16px; border-radius: 12px; background: #111827; color: #fff; font-size: 13px; box-shadow: 0 10px 30px rgba(0,0,0,.3); max-width: calc(100vw - 32px); }
	.pti-toast.is-err { background: var(--bad); }
	.pti-qr { text-align: center; } .pti-qr svg { width: 220px; height: 220px; max-width: 100%; }
	.pti-hero { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
	.pti-hero__ico { width: 56px; height: 56px; border-radius: 16px; display: grid; place-items: center; font-size: 24px; color: #fff; background: var(--area); flex: none; }
	.pti-hero h2 { margin: 2px 0; font-size: 21px; font-weight: 800; }
	.pti-form .tic-fields { grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
	.pti-form .tic-fields .full { grid-column: 1 / -1; }
	.pti-errores { border-left: 4px solid var(--bad); background: color-mix(in srgb, var(--bad) 8%, var(--surface)); padding: 10px 14px; border-radius: 12px; margin-bottom: 12px; font-size: 13px; }
	.pti-visor { width: 100%; height: 70vh; border: 1px solid var(--border); border-radius: 12px; background: #fff; }
	@media (max-width: 767px) {
		.pti-filtros input[type=search] { min-width: 0; }
		.pti-filtros > * { flex: 1 1 140px; }
		.pti-cal__d { min-height: 56px; } .pti-cal__e { display: none; } .pti-cal__d.cl::after { content: attr(data-n); display: block; font-weight: 800; color: var(--area); }
		.pti-t.pti-t--movil thead { display: none; }
		.pti-t.pti-t--movil tr { display: block; border-bottom: 1px solid var(--border); padding: 6px 0; }
		.pti-t.pti-t--movil td { display: block; border: 0; padding: 2px 8px; }
		.pti-t.pti-t--movil td[data-l]::before { content: attr(data-l) ': '; color: var(--muted); font-size: 11px; }
		.pti-visor { height: 60vh; }
	}
</style>
