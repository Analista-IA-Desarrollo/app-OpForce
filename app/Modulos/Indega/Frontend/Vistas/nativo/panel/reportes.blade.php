{{-- INDEGA nativo · reportes (port de mod-reportes.tsx; datos de PostgreSQL vía analisis/reporte) --}}
@extends('indega::nativo.panel.base')

@section('idg')
	<style>
		/* Reportes · tarjetas de tipo, botones y vista previa (como mod-reportes.tsx). Llevan «html .trazo» delante porque
		   el reset de indega.css (html .trazo *{padding:0}) pesa más que «.rp-*» y dejaba todo sin relleno. */
		html .trazo .rp-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
		html .trazo .rp-card{position:relative;text-align:left;border:1px solid var(--line);background:var(--panel);color:var(--tx);font:inherit;border-radius:16px;padding:16px;cursor:pointer;overflow:hidden;transition:transform .2s cubic-bezier(.22,1,.36,1),box-shadow .2s,border-color .2s;animation:rpRise .45s cubic-bezier(.22,1,.36,1) both}
		html .trazo .rp-card:hover{transform:translateY(-3px);box-shadow:0 14px 30px -18px rgba(0,0,0,.45)}
		html .trazo .rp-card.on{border-color:var(--rc);box-shadow:0 0 0 2px color-mix(in srgb,var(--rc) 35%,transparent),0 14px 30px -18px rgba(0,0,0,.45)}
		html .trazo .rp-card::before{content:"";position:absolute;inset:0;background:radial-gradient(420px 160px at 100% 0%,color-mix(in srgb,var(--rc) 16%,transparent),transparent 70%);opacity:0;transition:opacity .25s}
		html .trazo .rp-card:hover::before,html .trazo .rp-card.on::before{opacity:1}
		html .trazo .rp-ico{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;color:#fff;font-size:16px;background:var(--rc);box-shadow:0 8px 18px -8px var(--rc);flex:none}
		html .trazo .rp-chip{font-size:10.5px;font-weight:700;padding:3px 8px;border-radius:99px;background:var(--panel2);border:1px solid var(--line);color:var(--mut)}
		html .trazo .rp-acciones{padding:14px;display:flex;gap:12px;align-items:center;flex-wrap:wrap}
		html .trazo .rp-btn{display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border-radius:11px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit;font-size:13px;font-weight:700;cursor:pointer;transition:transform .15s,box-shadow .15s}
		html .trazo .rp-btn:hover{transform:translateY(-1px);box-shadow:0 8px 16px -10px rgba(0,0,0,.4)}
		html .trazo .rp-btn.p{background:var(--accent);border-color:var(--accent);color:#fff}
		html .trazo .rp-btn:disabled{opacity:.5;cursor:not-allowed;transform:none;box-shadow:none}
		html .trazo .rp-aviso{padding:10px 14px;border-radius:12px;background:color-mix(in srgb,var(--accent) 12%,var(--panel));border:1px solid color-mix(in srgb,var(--accent) 35%,transparent);font-size:13px;font-weight:600;animation:rpRise .3s ease both}
		html .trazo .rp-vh{display:flex;align-items:center;gap:8px;padding:9px 14px;border-bottom:1px solid var(--line);background:var(--panel2)}
		html .trazo .rp-vh i{width:10px;height:10px;border-radius:99px;display:block}
		html .trazo .rp-frame{width:100%;height:78vh;min-height:560px;border:0;display:block;background:#F4F6FA}
		html .trazo .rp-velo{position:absolute;inset:0;display:grid;place-items:center;background:color-mix(in srgb,var(--bg) 55%,transparent)}
		html .trazo .rp .arm-loading{min-height:200px}
		@keyframes rpRise{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
		@media (max-width:900px){html .trazo .rp-grid{grid-template-columns:1fr 1fr}}
		@media (max-width:560px){html .trazo .rp-grid{grid-template-columns:1fr}html .trazo .rp-frame{min-height:480px}}
		@media (prefers-reduced-motion:reduce){html .trazo .rp-card,html .trazo .rp-aviso{animation:none}}
	</style>
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
	{{-- Plantillas del documento del reporte (no se ejecutan aquí: van dentro del HTML descargable). --}}
	<script type="text/plain" id="rp-doc-css">{!! file_get_contents(app_path('Modulos/Indega/Frontend/Estilos/reporte-documento.css')) !!}</script>
	<script type="text/plain" id="rp-doc-js">{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/reporte-documento.js')) !!}</script>
@endsection

@section('idg_js')
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-analisis-comun.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-reportes.js')) !!}</script>
@endsection
