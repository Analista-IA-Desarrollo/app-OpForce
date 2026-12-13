{{-- Plataforma TI · estilos de Indicadores, Resumen y Resumen ejecutivo (frente D, prefijo ki-). Usan las variables de ecogestion.css. --}}
@once
@push('head')
<style>
.ki { --ki-ok: var(--success, #17894c); --ki-warn: var(--warning, #c77d00); --ki-bad: var(--danger, #c93a3a); --ki-none: var(--muted, #6b7685); --ki-na: #8a94a3; --area: #3F6E7D; }
.ki .ki-intro { margin: -4px 0 14px; color: var(--text-2, #45526a); font-size: 13.5px; max-width: 920px; }
.ki .ki-muted { color: var(--muted, #6b7280); } .ki .ki-small { font-size: 12px; }
.ki .ki-mb { margin-bottom: 16px; }
/* barra de filtros (filtro local mientras no exista el componente común de cabecera) */
.ki-barra { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; margin: 0 0 16px; }
.ki-barra .ki-sp { flex: 1; }
.ki-seg { display: inline-flex; gap: 3px; padding: 3px; border-radius: 12px; background: var(--surface-2, #f3f5f8); border: 1px solid var(--border, #e3e7ee); overflow-x: auto; max-width: 100%; }
.ki-seg a { display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border-radius: 9px; font-size: 12.5px; font-weight: 650; color: var(--text-2, #45526a); white-space: nowrap; text-decoration: none; }
.ki-seg a:hover { color: var(--area); text-decoration: none; }
.ki-seg a.is-on { background: var(--surface, #fff); color: var(--area); box-shadow: 0 3px 10px -7px rgba(0,0,0,.4); }
.ki-seg a .ki-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--dc, #8a94a3); }
.ki-mes { display: inline-flex; align-items: center; gap: 4px; }
.ki-mes a, .ki-mes span.is-off { display: inline-flex; width: 32px; height: 32px; align-items: center; justify-content: center; border-radius: 9px; border: 1px solid var(--border, #e3e7ee); color: var(--text-2, #45526a); text-decoration: none; }
.ki-mes span.is-off { opacity: .35; }
.ki-mes b { min-width: 130px; text-align: center; font-size: 14px; }
.ki-barra select { height: 34px; border-radius: 9px; border: 1px solid var(--border-2, #d5dbe5); background: var(--surface, #fff); padding: 0 10px; font-size: 13px; color: var(--text, #1f2937); }
/* estados */
.ki-est { display: inline-flex; align-items: center; gap: 5px; padding: 2px 9px; border-radius: 99px; font-size: 11.5px; font-weight: 750; white-space: nowrap; color: var(--ec); background: color-mix(in srgb, var(--ec) 13%, transparent); }
.ki-est--ok { --ec: var(--ki-ok); } .ki-est--warn { --ec: var(--ki-warn); } .ki-est--bad { --ec: var(--ki-bad); } .ki-est--none { --ec: var(--ki-none); } .ki-est--na { --ec: var(--ki-na); }
.ki-c-ok { color: var(--ki-ok); } .ki-c-warn { color: var(--ki-warn); } .ki-c-bad { color: var(--ki-bad); } .ki-c-none, .ki-c-na { color: var(--ki-none); }
/* resumen por estado */
.ki-estados { display: flex; height: 12px; border-radius: 99px; overflow: hidden; background: var(--border, #e8ecf2); margin: 6px 0 8px; }
.ki-estados i { display: block; height: 100%; }
.ki-estados .ok { background: var(--ki-ok); } .ki-estados .warn { background: var(--ki-warn); } .ki-estados .bad { background: var(--ki-bad); } .ki-estados .none { background: #b9c2cf; } .ki-estados .na { background: #dde2e9; }
.ki-leyenda { display: flex; flex-wrap: wrap; gap: 6px 14px; font-size: 12.5px; color: var(--text-2, #45526a); }
.ki-leyenda span::before { content: ''; display: inline-block; width: 9px; height: 9px; border-radius: 3px; margin-right: 5px; background: var(--lc); vertical-align: -1px; }
/* tarjetas de indicadores */
.ki-grupo { display: flex; align-items: baseline; gap: 8px; margin: 18px 0 10px; font-size: 15px; font-weight: 750; }
.ki-tarjetas { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
.ki-t { position: relative; display: flex; flex-direction: column; gap: 6px; padding: 12px 14px 12px 16px; border-radius: 14px; border: 1px solid var(--border, #e3e7ee); background: var(--surface, #fff); color: inherit; text-decoration: none; }
.ki-t::before { content: ''; position: absolute; left: 0; top: 10px; bottom: 10px; width: 4px; border-radius: 0 4px 4px 0; background: var(--ec, #b9c2cf); }
.ki-t:hover { text-decoration: none; color: inherit; box-shadow: 0 8px 22px -16px rgba(0,0,0,.45); border-color: color-mix(in srgb, var(--ec, #b9c2cf) 45%, var(--border, #e3e7ee)); }
.ki-t--ok { --ec: var(--ki-ok); } .ki-t--warn { --ec: var(--ki-warn); } .ki-t--bad { --ec: var(--ki-bad); } .ki-t--na { --ec: #dde2e9; opacity: .8; }
.ki-t__top { display: flex; gap: 8px; align-items: center; font-size: 11.5px; color: var(--muted, #6b7280); font-weight: 650; }
.ki-t__n { display: inline-flex; width: 22px; height: 22px; border-radius: 7px; align-items: center; justify-content: center; background: var(--surface-2, #f1f4f8); color: var(--text-2, #45526a); font-weight: 800; }
.ki-t__top .ki-sp { flex: 1; }
.ki-t__nombre { font-size: 13.5px; font-weight: 700; line-height: 1.3; min-height: 2.6em; }
.ki-t__fila { display: flex; align-items: flex-end; gap: 10px; }
.ki-t__valor { font-size: 24px; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; }
.ki-t__delta { font-size: 11.5px; font-weight: 700; }
.ki-t__spark { margin-left: auto; }
.ki-t__spark svg { display: block; }
.ki-t__txt { font-size: 12px; color: var(--muted, #6b7280); line-height: 1.35; }
.ki-t__chips { display: flex; flex-wrap: wrap; gap: 5px; margin-top: auto; }
.ki-chip { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 8px; font-size: 11.5px; font-weight: 650; background: var(--surface-2, #f1f4f8); color: var(--text-2, #45526a); }
.ki-chip--bad { background: color-mix(in srgb, var(--ki-bad) 11%, transparent); color: var(--ki-bad); }
.ki-medidor { height: 6px; border-radius: 99px; background: var(--border, #e8ecf2); position: relative; overflow: visible; }
.ki-medidor i { display: block; height: 100%; border-radius: 99px; background: var(--ec, #b9c2cf); width: var(--w, 0); }
.ki-medidor b { position: absolute; top: -3px; bottom: -3px; width: 2px; background: var(--text-2, #45526a); left: var(--m, 0); border-radius: 2px; }
/* análisis automático */
.ki-hall { margin: 0; padding: 0; list-style: none; }
.ki-hall li { padding: 8px 0 8px 12px; border-left: 3px solid var(--ec); margin-bottom: 6px; font-size: 13px; }
.ki-hall li small { display: block; color: var(--muted, #6b7280); margin-top: 2px; }
/* tablas */
.ki-tabla { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.ki-tabla table { width: 100%; border-collapse: collapse; font-size: 13px; }
.ki-tabla th { text-align: left; font-size: 11.5px; font-weight: 700; color: var(--muted, #6b7280); padding: 8px 10px; border-bottom: 1px solid var(--border, #e3e7ee); white-space: nowrap; }
.ki-tabla td { padding: 8px 10px; border-bottom: 1px solid var(--border, #eef1f5); vertical-align: top; }
.ki-tabla td.n, .ki-tabla th.n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.ki-tabla td.c, .ki-tabla th.c { text-align: center; white-space: nowrap; }
.ki-tabla td a { font-weight: 650; }
.ki-celda { display: inline-block; min-width: 64px; padding: 3px 8px; border-radius: 8px; font-weight: 750; font-variant-numeric: tabular-nums; color: var(--ec); background: color-mix(in srgb, var(--ec) 11%, transparent); }
.ki-celda--ok { --ec: var(--ki-ok); } .ki-celda--warn { --ec: var(--ki-warn); } .ki-celda--bad { --ec: var(--ki-bad); } .ki-celda--none { --ec: var(--ki-none); } .ki-celda--na { --ec: var(--ki-na); }
.ki-celda sup { font-size: 9px; margin-left: 2px; }
/* ficha */
.ki-ficha-head { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 2fr); gap: 16px; }
.ki-grande { font-size: 40px; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; margin: 6px 0; }
.ki-def dt { font-size: 12px; font-weight: 750; color: var(--muted, #6b7280); text-transform: uppercase; letter-spacing: .03em; margin-top: 12px; }
.ki-def dd { margin: 3px 0 0; font-size: 13.5px; line-height: 1.45; }
.ki-serie { width: 100%; }
.ki-serie svg { width: 100%; height: 140px; display: block; }
.ki-serie__etq { display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); font-size: 10.5px; color: var(--muted, #6b7280); text-align: center; margin-top: 4px; }
.ki-serie__etq span { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
.ki-serie__etq b { display: block; color: var(--text, #1f2937); font-size: 11px; }
.ki-barras { display: grid; gap: 8px; }
.ki-barras > div { display: grid; grid-template-columns: 150px minmax(0, 1fr) 90px; gap: 10px; align-items: center; font-size: 13px; }
.ki-barras .ki-b { height: 10px; border-radius: 99px; background: var(--border, #e8ecf2); overflow: hidden; }
.ki-barras .ki-b i { display: block; height: 100%; width: var(--w, 0); background: var(--ec, #b9c2cf); border-radius: 99px; }
.ki-nota { border: 1px solid var(--border, #e3e7ee); border-radius: 12px; padding: 9px 12px; margin-bottom: 8px; font-size: 13px; white-space: pre-line; }
.ki-nota header { display: flex; flex-wrap: wrap; gap: 6px 10px; font-size: 11.5px; color: var(--muted, #6b7280); margin-bottom: 4px; white-space: normal; }
.ki-nota header b { color: var(--text, #1f2937); }
.ki-form { display: grid; gap: 10px; }
.ki-form textarea, .ki-form input[type=text], .ki-form input[type=number] { width: 100%; border-radius: 10px; border: 1px solid var(--border-2, #d5dbe5); background: var(--surface, #fff); padding: 8px 10px; font-size: 13.5px; color: var(--text, #1f2937); }
.ki-form textarea { min-height: 90px; resize: vertical; }
.ki-form .ki-fila { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; }
.ki-form label { display: block; font-size: 12.5px; font-weight: 650; color: var(--text-2, #45526a); margin: 0 0 4px; }
.ki-aviso { border-radius: 12px; padding: 9px 12px; margin-bottom: 14px; font-size: 13px; background: color-mix(in srgb, var(--ec, #3F6E7D) 10%, transparent); color: var(--ec, #3F6E7D); border: 1px solid color-mix(in srgb, var(--ec, #3F6E7D) 25%, transparent); }
.ki-aviso--ok { --ec: var(--ki-ok); } .ki-aviso--bad { --ec: var(--ki-bad); } .ki-aviso--info { --ec: #3F6E7D; }
/* resumen */
.ki-chips-hoy { display: flex; flex-wrap: wrap; gap: 8px; }
.ki-chips-hoy a { display: inline-flex; align-items: center; gap: 7px; padding: 7px 12px; border-radius: 11px; font-size: 13px; font-weight: 700; text-decoration: none; color: var(--ec); background: color-mix(in srgb, var(--ec) 10%, transparent); border: 1px solid color-mix(in srgb, var(--ec) 25%, transparent); }
.ki-chips-hoy a b { font-size: 15px; }
.ki-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; }
.ki-stat { border: 1px solid var(--border, #e3e7ee); border-radius: 12px; padding: 10px 12px; background: var(--surface, #fff); }
.ki-stat small { display: block; color: var(--muted, #6b7280); font-size: 11.5px; font-weight: 650; }
.ki-stat b { display: block; font-size: 20px; margin: 2px 0; font-variant-numeric: tabular-nums; }
.ki-stat span { display: block; color: var(--muted, #6b7280); font-size: 11.5px; line-height: 1.35; }
.ki-cols svg { width: 100%; height: 110px; display: block; }
.ki-cols__etq { display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); text-align: center; font-size: 11px; color: var(--muted, #6b7280); margin-top: 4px; }
.ki-grid2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.ki-grid3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
.ki-pbar { display: flex; align-items: center; gap: 8px; }
.ki-pbar > span { flex: 1; height: 8px; border-radius: 99px; background: var(--border, #e8ecf2); overflow: hidden; }
.ki-pbar > span i { display: block; height: 100%; width: var(--w, 0); background: var(--ec, var(--area)); border-radius: 99px; }
.ki-pbar em { font-style: normal; font-size: 11.5px; color: var(--muted, #6b7280); white-space: nowrap; }
.ki-pie { margin-top: 10px; font-size: 12px; color: var(--muted, #6b7280); }
@media (max-width: 991px) { .ki-ficha-head, .ki-grid2, .ki-grid3 { grid-template-columns: minmax(0, 1fr); } .ki-barras > div { grid-template-columns: 110px minmax(0, 1fr) 80px; } }
@media print { .ki-barra, #btns-top, .ki-noprint { display: none !important; } }
</style>
@endpush
@endonce
