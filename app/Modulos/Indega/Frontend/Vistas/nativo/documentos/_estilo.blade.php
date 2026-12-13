{{-- Estilo común de los documentos imprimibles de INDEGA (manifiesto): carta, blanco y negro legible. --}}
<style>
	*{box-sizing:border-box}body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#111;margin:0;background:#f4f6fa;font-size:12.5px}
	.hoja{max-width:820px;margin:20px auto;background:#fff;padding:28px 32px;box-shadow:0 2px 12px rgba(0,0,0,.08);position:relative}
	h1{font-size:20px;margin:0}h2{font-size:13px;margin:18px 0 6px;text-transform:uppercase;letter-spacing:.06em;color:#444}
	.top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:2px solid #111;padding-bottom:12px}
	.num{font-size:22px;font-weight:800}.mut{color:#555}.mono{font-family:ui-monospace,Consolas,monospace}
	.datos{display:grid;grid-template-columns:repeat(3,1fr);gap:8px 16px;margin-top:12px}.datos b{display:block;font-size:10.5px;text-transform:uppercase;color:#666;font-weight:600}
	.datos .grande{font-size:15px;font-weight:700}
	table{width:100%;border-collapse:collapse;margin-top:6px}th,td{border-bottom:1px solid #ddd;padding:6px 6px;text-align:left;vertical-align:top}th{background:#f0f0f0;font-size:11px;text-transform:uppercase}
	tr{page-break-inside:avoid}thead{display:table-header-group}tfoot td{font-weight:700;border-top:2px solid #111;border-bottom:0}
	td.r,th.r{text-align:right}.sub td{border-bottom:0;padding:1px 6px 1px 24px;color:#444;font-size:11.5px}
	.dif{font-weight:700}.tachado{text-decoration:line-through;color:#777}
	/* Estado del documento: un recuadro que se lee aunque se imprima en blanco y negro. */
	.estado{margin-top:12px;border:2px solid #111;padding:10px 12px}.estado b.t{font-size:14px;letter-spacing:.04em;display:block}
	.estado.borrador{border-style:dashed}.estado.anulado{border-width:3px}.estado ul{margin:6px 0 0 18px;padding:0}
	.estado.final{background:#f3f7f3}.parcial{margin-top:8px;border:1px solid #111;border-left-width:6px;padding:8px 12px}
	.marca{position:fixed;top:42%;left:0;right:0;text-align:center;font-size:110px;font-weight:900;color:rgba(0,0,0,.06);transform:rotate(-28deg);pointer-events:none;z-index:5}
	.lista{margin:4px 0 0 18px;padding:0}.lista li{margin:2px 0}
	.firmas{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-top:46px;page-break-inside:avoid}.firmas div{border-top:1px solid #111;padding-top:6px;text-align:center}
	.pie{margin-top:18px;font-size:10.5px;color:#666;border-top:1px solid #ddd;padding-top:6px;display:flex;justify-content:space-between;gap:12px}
	.btns{max-width:820px;margin:12px auto 0;display:flex;gap:8px}.btns button{font:inherit;padding:8px 14px;border-radius:8px;border:1px solid #bbb;background:#fff;cursor:pointer}
	@media print{body{background:#fff}.hoja{box-shadow:none;margin:0;max-width:none;padding:0}.btns{display:none}@page{size:letter;margin:12mm}}
</style>
