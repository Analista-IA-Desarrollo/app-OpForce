{{-- Plataforma TI · Proyectos: estilos propios de las pantallas del frente B (prefijo pp-). Se apoyan en las variables de ecogestion.css. --}}
@once
@push('head')
<style>
.pp [hidden] { display: none !important; }
.pp { --c: #2f63c9; --pp-ok: #008358; --pp-warn: #996b00; --pp-bad: #be222a; }
.pp-nav { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0 0 16px; }
.pp-nav__tabs { display: flex; gap: 4px; padding: 4px; border-radius: 14px; background: var(--surface-2, #f3f5f8); border: 1px solid var(--border, #e3e7ee); overflow-x: auto; max-width: 100%; }
.pp-nav__tabs a { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 10px; font-size: 13px; font-weight: 650; color: var(--text-2, #45526a); white-space: nowrap; text-decoration: none; }
.pp-nav__tabs a:hover { color: var(--c); }
.pp-nav__tabs a.is-on { background: var(--surface, #fff); color: var(--c); box-shadow: 0 4px 12px -8px rgba(0,0,0,.35); }
.pp-nav__sp { flex: 1; }
.pp-nav select, .pp-filtros select { height: 36px; border-radius: 10px; border: 1px solid var(--border-2, #d5dbe5); background: var(--surface, #fff); padding: 0 10px; font-size: 13px; max-width: 100%; color: var(--text, #1f2937); }
.pp-filtros { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0 0 12px; }
.pp-tag { display: inline-flex; align-items: center; gap: 5px; padding: 2px 9px; border-radius: 99px; font-size: 11.5px; font-weight: 700; color: var(--c); background: color-mix(in srgb, var(--c) 12%, transparent); white-space: nowrap; }
.pp-tag--bad { --c: var(--pp-bad); } .pp-tag--warn { --c: var(--pp-warn); } .pp-tag--ok { --c: var(--pp-ok); } .pp-tag--mu { --c: #566577; }
.pp-muted { color: var(--muted, #6b7280); } .pp-small { font-size: 12px; } .pp-bad { color: var(--pp-bad); font-weight: 700; }
.pp-card { margin-bottom: 16px; }
.pp-card > h3, .pp-h3 { display: flex; align-items: center; gap: 8px; margin: 0 0 10px; font-size: 15px; font-weight: 750; }
.pp-card > h3 .pp-sp { flex: 1; }
.pp-table { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.pp-table table { width: 100%; border-collapse: collapse; font-size: 13px; }
.pp-table th { text-align: left; font-size: 11.5px; font-weight: 700; color: var(--muted, #6b7280); text-transform: uppercase; letter-spacing: .03em; padding: 8px 10px; border-bottom: 1px solid var(--border, #e3e7ee); white-space: nowrap; }
.pp-table td { padding: 9px 10px; border-bottom: 1px solid var(--border, #eef1f5); vertical-align: top; }
.pp-table tr.is-link { cursor: pointer; } .pp-table tr.is-link:hover td { background: color-mix(in srgb, var(--c) 5%, transparent); }
.pp-table td.n, .pp-table th.n { text-align: right; white-space: nowrap; }
.pp-table td b a { color: inherit; }
.pp-bar { display: flex; align-items: center; gap: 8px; min-width: 110px; }
.pp-bar__t { flex: 1; height: 8px; border-radius: 99px; background: var(--border, #e8ecf2); overflow: hidden; }
.pp-bar__t i { display: block; height: 100%; width: var(--w, 0); background: var(--c); border-radius: 99px; }
.pp-bar--w .pp-bar__t i { background: var(--pp-warn); } .pp-bar--b .pp-bar__t i { background: var(--pp-bad); }
.pp-bar em { font-style: normal; font-size: 11.5px; color: var(--muted, #6b7280); white-space: nowrap; }
.pp-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; }
.pp-stat { border: 1px solid var(--border, #e3e7ee); border-radius: 12px; padding: 10px 12px; background: var(--surface, #fff); }
.pp-stat small { display: block; color: var(--muted, #6b7280); font-size: 11.5px; font-weight: 650; }
.pp-stat b { display: block; font-size: 18px; margin: 2px 0; }
.pp-stat span { display: block; color: var(--muted, #6b7280); font-size: 11.5px; line-height: 1.35; }
.pp-roi__head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; }
.pp-roi__head .pp-sp { flex: 1; }
.pp-roi__h { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
.pp-roi__h span { border: 1px solid var(--border, #e3e7ee); border-radius: 10px; padding: 5px 10px; font-size: 12.5px; }
.pp-roi__h span.is-on { border-color: var(--c); color: var(--c); font-weight: 700; }
.pp-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; }
.pp-form .pp-full { grid-column: 1 / -1; }
.pp-form label { display: block; font-size: 12.5px; font-weight: 650; color: var(--text-2, #45526a); margin: 0 0 4px; }
.pp-form input, .pp-form select, .pp-form textarea { width: 100%; border-radius: 10px; border: 1px solid var(--border-2, #d5dbe5); background: var(--surface, #fff); padding: 8px 10px; font-size: 13.5px; color: var(--text, #1f2937); }
.pp-form textarea { min-height: 80px; resize: vertical; }
.pp-form .has-error input, .pp-form .has-error select, .pp-form .has-error textarea { border-color: var(--pp-bad); }
.pp-form .pp-err { color: var(--pp-bad); font-size: 12px; margin-top: 3px; }
.pp-sec { grid-column: 1 / -1; border-top: 1px solid var(--border, #e3e7ee); padding-top: 12px; margin-top: 4px; }
.pp-sec b { font-size: 14px; } .pp-sec p { margin: 2px 0 0; color: var(--muted, #6b7280); font-size: 12.5px; }
.pp-acts { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; margin-top: 14px; }
.pp-acts .pp-sp { flex: 1; }
.eg-btn.pp-btn--bad { background: var(--pp-bad); color: #fff !important; }
.pp-kan { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(240px, 1fr); gap: 12px; overflow-x: auto; padding-bottom: 10px; scroll-snap-type: x proximity; }
.pp-kan__col { background: color-mix(in srgb, var(--c) 5%, var(--surface-2, #f6f8fb)); border: 1px solid color-mix(in srgb, var(--c) 16%, var(--border, #e3e7ee)); border-radius: 16px; padding: 10px; min-height: 200px; scroll-snap-align: start; }
.pp-kan__col.is-drop { outline: 2px dashed var(--c); outline-offset: -4px; }
.pp-kan__col > header { display: flex; align-items: center; gap: 8px; padding: 2px 2px 10px; font-weight: 750; font-size: 13.5px; }
.pp-kan__col > header i { color: var(--c); } .pp-kan__col > header .pp-sp { flex: 1; }
.pp-kan__n { font-size: 12px; color: var(--c); background: color-mix(in srgb, var(--c) 14%, transparent); padding: 3px 8px; border-radius: 99px; }
.pp-kan__list { display: flex; flex-direction: column; gap: 8px; min-height: 60px; max-height: 70vh; overflow-y: auto; padding: 2px; }
.pp-tk { display: block; text-align: left; width: 100%; padding: 10px 11px; border-radius: 12px; background: var(--surface, #fff); border: 1px solid var(--border, #e3e7ee); border-left: 3px solid var(--c); cursor: pointer; font: inherit; color: inherit; }
.pp-tk:hover { box-shadow: 0 12px 22px -18px var(--c); }
.pp-tk.is-late { border-left-color: var(--pp-bad); }
.pp-tk.is-dragging { opacity: .45; }
.pp-tk b { display: block; font-size: 13px; line-height: 1.35; font-weight: 650; }
.pp-tk__meta { display: block; font-size: 11.5px; color: var(--muted, #6b7280); margin-top: 3px; }
.pp-tk__foot { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-top: 6px; font-size: 11.5px; }
.pp-empty { text-align: center; color: var(--muted, #6b7280); font-size: 12.5px; padding: 20px 0; border: 1.5px dashed var(--border, #e3e7ee); border-radius: 12px; }
.pp-dialog { border: 0; border-radius: 18px; padding: 0; width: min(680px, calc(100vw - 24px)); max-height: calc(100vh - 24px); box-shadow: 0 30px 60px -20px rgba(0,0,0,.45); background: var(--surface, #fff); color: var(--text, #1f2937); }
.pp-dialog::backdrop { background: rgba(15, 23, 42, .45); }
.pp-dialog__in { padding: 18px 18px 16px; }
.pp-dialog__head { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
.pp-dialog__head h3 { margin: 0; font-size: 16px; flex: 1; }
.pp-x { border: 0; background: transparent; font-size: 18px; color: var(--muted, #6b7280); cursor: pointer; }
.pp-note { border: 1px solid var(--border, #e3e7ee); border-radius: 12px; padding: 9px 12px; margin-bottom: 8px; }
.pp-note.is-int { border-style: dashed; }
.pp-note.is-evt { background: color-mix(in srgb, var(--pp-warn) 7%, transparent); }
.pp-note header { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; font-size: 12px; color: var(--muted, #6b7280); margin-bottom: 4px; }
.pp-note header b { color: var(--text, #1f2937); }
.pp-note p { margin: 0; white-space: pre-wrap; font-size: 13px; }
.pp-show { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 16px; align-items: start; }
.pp-show__main, .pp-show__side { display: grid; gap: 16px; min-width: 0; }
.pp-show .eg-card { margin: 0; }
.pp-head { border-top: 4px solid var(--c); }
.pp-head h2 { margin: 8px 0 6px; font-size: 20px; }
.pp-head__tags { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
.pp-desc { white-space: pre-wrap; font-size: 13.5px; color: var(--text-2, #45526a); margin: 6px 0 0; }
.pp-aviso { border: 1px solid var(--pp-warn); background: color-mix(in srgb, var(--pp-warn) 7%, var(--surface, #fff)); border-radius: 12px; padding: 10px 12px; margin-bottom: 14px; font-size: 13px; }
.pp-aviso--bad { border-color: var(--pp-bad); background: color-mix(in srgb, var(--pp-bad) 6%, var(--surface, #fff)); }
.pp-grid2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.pp-hb { margin-bottom: 9px; }
.pp-hb__l { display: flex; justify-content: space-between; gap: 8px; font-size: 12.5px; margin-bottom: 3px; }
.pp-hb__l b { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pp-hb__t { display: flex; height: 14px; border-radius: 5px; overflow: hidden; background: var(--border, #e8ecf2); }
.pp-hb__t > i { display: block; height: 100%; }
.pp-leg { display: flex; flex-wrap: wrap; gap: 6px 12px; font-size: 12px; margin-top: 8px; }
.pp-leg i { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 5px; vertical-align: -1px; }
.pp-donut { width: 150px; height: 150px; border-radius: 50%; position: relative; flex: none; }
.pp-donut > span { position: absolute; inset: 34px; border-radius: 50%; background: var(--surface, #fff); display: flex; align-items: center; justify-content: center; font-weight: 750; }
.pp-gantt { position: relative; min-width: 640px; }
.pp-gantt__h, .pp-gantt__r { display: grid; grid-template-columns: 200px 1fr; align-items: center; }
.pp-gantt__ms { position: relative; height: 22px; border-bottom: 1px solid var(--border, #e3e7ee); }
.pp-gantt__ms span { position: absolute; top: 2px; font-size: 11px; color: var(--muted, #6b7280); border-left: 1px solid var(--border, #e3e7ee); padding-left: 4px; white-space: nowrap; }
.pp-gantt__r { border-bottom: 1px solid var(--border, #f0f2f6); min-height: 32px; }
.pp-gantt__n { font-size: 12.5px; padding-right: 10px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pp-gantt__t { position: relative; height: 32px; }
.pp-gantt__b { position: absolute; top: 9px; height: 14px; border-radius: 5px; opacity: .85; }
.pp-gantt__b.is-bad { outline: 2px solid var(--pp-bad); }
.pp-gantt__m { position: absolute; top: 4px; bottom: 4px; border-left: 2px dashed var(--pp-bad); }
.pp-gantt__hoy { position: absolute; top: 0; bottom: 0; border-left: 2px solid var(--c); opacity: .5; pointer-events: none; }
.pp-seg { display: inline-flex; gap: 4px; padding: 3px; border-radius: 10px; border: 1px solid var(--border, #e3e7ee); }
.pp-seg button { border: 0; background: transparent; border-radius: 8px; padding: 4px 10px; font-size: 12.5px; font-weight: 650; color: var(--text-2, #45526a); cursor: pointer; }
.pp-seg button.is-on { background: var(--c); color: #fff; }
.pp-tec { border: 1px solid var(--border, #e3e7ee); border-radius: 12px; padding: 10px 12px; border-top: 3px solid var(--c); }
.pp-tec div { display: flex; justify-content: space-between; gap: 8px; font-size: 12.5px; padding: 3px 0; border-bottom: 1px solid var(--border, #f0f2f6); }
.pp-chips { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px; }
.pp-chips a { padding: 4px 11px; border-radius: 99px; border: 1px solid var(--border, #e3e7ee); font-size: 12.5px; color: var(--text-2, #45526a); text-decoration: none; background: var(--surface, #fff); }
.pp-chips a.is-on { border-color: var(--c); color: var(--c); font-weight: 700; }
.pp-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
@media (max-width: 991px) { .pp-show { grid-template-columns: 1fr; } .pp-grid2 { grid-template-columns: 1fr; } }
@media (max-width: 640px) {
	.pp-form { grid-template-columns: 1fr; }
	.pp-hide-sm { display: none; }
	.pp-kan { grid-auto-columns: 82%; }
	.pp-nav__sp { display: none; }
	.pp-nav select { flex: 1; }
	.pp-head h2 { font-size: 17px; }
}
</style>
@endpush
@endonce
