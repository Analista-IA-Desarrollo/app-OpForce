{{-- Cuadro de mando: estilos propios (prefijo cm-). Usan las variables de ecogestion.css. --}}
@once
@push('head')
<style>
.cm { --cm-ok: var(--success, #17894c); --cm-warn: var(--warning, #c77d00); --cm-bad: var(--danger, #c93a3a); --cm-muted: var(--muted, #6b7685); }
.cm .eg-dot--none { background: #b8c0cc; }
.cm-flash { margin: 0 0 14px; padding: 10px 14px; border-radius: 10px; font-weight: 600; }
.cm-flash--ok { background: #e6f4ea; color: #145c32; }
.cm-flash--error { background: #fdecec; color: #8a1f1f; }
.cm-persp { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; margin: 0 0 22px; }
.cm-persp__card { display: flex; gap: 12px; align-items: center; padding: 14px; border-radius: 14px; background: var(--surface, #fff); border: 1px solid var(--border, #e3e7ee); color: inherit; text-decoration: none; }
.cm-persp__card:hover { text-decoration: none; border-color: var(--c); }
.cm-persp__card strong { display: block; font-size: 15px; }
.cm-persp__card small { display: block; color: var(--cm-muted); font-size: 12px; margin: 2px 0 6px; }
.cm-cuenta { display: inline-flex; gap: 4px; align-items: center; font-size: 12.5px; font-weight: 650; }
.cm-cuenta .eg-dot { margin-left: 6px; }
.cm-decidir { display: flex; flex-direction: column; gap: 10px; padding: 14px; margin-bottom: 22px; }
.cm-dec { display: grid; grid-template-columns: 150px 1fr auto; gap: 12px; align-items: start; padding: 10px 12px; border-radius: 10px; border-left: 4px solid var(--cm-muted); background: var(--surface-2, #f6f8fb); }
.cm-dec--dia { border-left-color: var(--cm-bad); }
.cm-dec--semana { border-left-color: var(--cm-warn); }
.cm-dec--mes { border-left-color: #4a78b5; }
.cm-nivel { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; color: var(--cm-muted); }
.cm-dec__body strong { display: block; margin: 4px 0 2px; }
.cm-dec__body p { margin: 0; font-size: 13px; }
.cm-form summary { list-style: none; cursor: pointer; }
.cm-form summary::-webkit-details-marker { display: none; }
.cm-form form { display: grid; gap: 8px; margin-top: 8px; min-width: 280px; }
.cm-form label { display: grid; gap: 3px; font-size: 12.5px; font-weight: 600; }
.cm-form input, .cm-form textarea, .cm-form select { padding: 6px 8px; border: 1px solid var(--border, #d6dbe3); border-radius: 8px; font: inherit; font-weight: 400; }
.cm-form--libre { margin: 0 0 12px; }
.cm-form--libre form { max-width: 560px; }
.cm-form--libre table input { padding: 4px 6px; }
.cm-form--mini summary { color: var(--c); font-size: 12px; font-weight: 700; }
.cm-form--mini form { min-width: 200px; }
.cm-tabla { padding: 14px; margin-bottom: 18px; }
.cm-tabla h3 { margin: 0 0 10px; font-size: 16px; }
.cm-tabla h3 small { font-weight: 400; color: var(--cm-muted); margin-left: 6px; }
.cm-scroll { overflow-x: auto; }
.cm-tabla table { width: 100%; border-collapse: collapse; font-size: 13px; }
.cm-tabla th { text-align: left; font-size: 11.5px; text-transform: uppercase; letter-spacing: .02em; color: var(--cm-muted); padding: 6px 8px; border-bottom: 1px solid var(--border, #e3e7ee); white-space: nowrap; }
.cm-tabla td { padding: 7px 8px; border-bottom: 1px solid var(--border, #eef1f5); vertical-align: top; }
.cm-tabla .n { text-align: right; white-space: nowrap; }
.cm-tabla tr.is-late td { background: #fff4f4; }
.cm-tabla em { font-style: normal; }
.cm-tabla em.is-good { color: var(--cm-ok); }
.cm-tabla em.is-bad { color: var(--cm-bad); }
.cm-marco { color: var(--cm-muted); }
.cm-foto, .cm-late { display: inline-block; padding: 0 6px; border-radius: 6px; font-size: 10.5px; font-weight: 700; background: #eef1f5; color: var(--cm-muted); }
.cm-late { background: #fdecec; color: var(--cm-bad); }
.cm-area { color: var(--c); font-weight: 600; white-space: nowrap; text-decoration: none; }
.cm-efecto { font-weight: 700; }
.cm-efecto--ok { color: var(--cm-ok); } .cm-efecto--bad { color: var(--cm-bad); } .cm-efecto--flat { color: var(--cm-muted); }
.cm-bodegas { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; margin-bottom: 22px; }
.cm-bodega { display: flex; gap: 12px; align-items: center; padding: 12px; color: inherit; text-decoration: none; }
.cm-bodega small { display: block; color: var(--cm-muted); }
.cm-reportes { display: flex; flex-direction: column; gap: 6px; padding: 14px; margin-bottom: 18px; }
.cm-reportes small { color: var(--cm-muted); margin-left: 6px; }
.cm-vacio, .cm-nota { color: var(--cm-muted); margin: 0; }
@media (max-width: 760px) { .cm-dec { grid-template-columns: 1fr; } }
@media print { .cm-form, .eg-period, .eg-hero__actions { display: none !important; } }
</style>
@endpush
@endonce
