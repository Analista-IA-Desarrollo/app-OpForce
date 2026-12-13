<style>
/* ───────── Mi asistente de correo (ca-*) · usa los tokens de EcoGestion ───────── */
.ca {
	--ca-bg: var(--surface, #fff); --ca-sub: var(--subtle, #f6f8fb); --ca-bd: var(--border, #e3e8ee);
	--ca-tx: var(--text, #141b26); --ca-tx2: var(--text-2, #404855); --ca-mu: var(--muted, #6d7580);
	--ca-pri: #0b7fab; --ca-ok: var(--success, #1f8a4c); --ca-warn: var(--warning, #b7791f); --ca-bad: var(--danger, #c8343a);
	--ca-r: var(--radius, 12px); --ca-sh: var(--shadow, 0 4px 16px -6px rgba(20,27,38,.1));
	--ca-accion: #c8343a; --ca-esperando: #b7791f; --ca-leer: #0b7fab; --ca-archivo: #6d7580;
	color: var(--ca-tx); font-size: 14px; position: relative; max-width: 1480px; margin: 0 auto 40px;
}
html.sui-dark .ca { --ca-pri: #3aa9d6; --ca-accion: #ec5d61; --ca-esperando: #e0a443; --ca-leer: #3aa9d6; --ca-archivo: #8f97a3; }
.ca *, .ca *::before, .ca *::after { box-sizing: border-box; }
.ca h1, .ca h2 { font-family: var(--font-display, inherit); margin: 0; color: var(--ca-tx); }
.ca button { font: inherit; }
.ca input, .ca select, .ca textarea {
	font: inherit; color: var(--ca-tx); background: var(--input, #fff); border: 1px solid var(--ca-bd);
	border-radius: 9px; padding: 8px 11px; width: 100%; outline: none; transition: border-color .15s, box-shadow .15s;
}
.ca input:focus, .ca select:focus, .ca textarea:focus { border-color: var(--ca-pri); box-shadow: 0 0 0 3px color-mix(in srgb, var(--ca-pri) 20%, transparent); }
.ca textarea { resize: vertical; line-height: 1.5; }
.ca [hidden] { display: none !important; }

/* Botones */
.ca-btn {
	display: inline-flex; align-items: center; gap: 7px; padding: 7px 13px; border-radius: 9px; cursor: pointer;
	border: 1px solid var(--ca-bd); background: var(--ca-bg); color: var(--ca-tx2); font-weight: 600; font-size: 13px;
	line-height: 1.2; text-decoration: none !important; white-space: nowrap; transition: background .15s, border-color .15s, transform .1s;
}
.ca-btn:hover { background: var(--hover, #eff3f7); color: var(--ca-tx); }
.ca-btn:active { transform: translateY(1px); }
.ca-btn:disabled { opacity: .55; cursor: default; }
.ca-btn--pri { background: var(--ca-pri); border-color: var(--ca-pri); color: #fff !important; }
.ca-btn--pri:hover { background: color-mix(in srgb, var(--ca-pri) 85%, #000); }
.ca-btn--ok { background: color-mix(in srgb, var(--ca-ok) 12%, var(--ca-bg)); border-color: color-mix(in srgb, var(--ca-ok) 35%, transparent); color: var(--ca-ok); }
.ca-btn--peligro { color: var(--ca-bad); border-color: color-mix(in srgb, var(--ca-bad) 40%, transparent); }
.ca-btn--peligro:hover { background: color-mix(in srgb, var(--ca-bad) 10%, var(--ca-bg)); color: var(--ca-bad); }
.ca-btn--grande { padding: 12px 22px; font-size: 15px; border-radius: 12px; }
.ca-btn.is-confirmar { background: var(--ca-ok); border-color: var(--ca-ok); }
.ca-x { border: 0; background: transparent; color: var(--ca-mu); width: 28px; height: 28px; border-radius: 8px; cursor: pointer; flex: none; }
.ca-x:hover { background: var(--hover, #eff3f7); color: var(--ca-tx); }
.ca-link { border: 0; background: none; padding: 0; color: var(--ca-pri); font-weight: 600; cursor: pointer; }
.ca-link:hover { text-decoration: underline; }
.ca-fila-acc { display: flex; flex-wrap: wrap; gap: 7px; align-items: center; }

/* Estados */
.ca-cargando { padding: 70px 20px; text-align: center; color: var(--ca-mu); font-size: 15px; }
.ca-cargando i { margin-right: 6px; color: var(--ca-pri); }
.ca-vacio { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 48px 20px; text-align: center; color: var(--ca-mu); }
.ca-vacio > i { font-size: 34px; color: color-mix(in srgb, var(--ca-ok) 70%, var(--ca-mu)); margin-bottom: 4px; }
.ca-vacio strong { color: var(--ca-tx); font-size: 16px; }
.ca-vacio--error > i { color: var(--ca-bad); }
.ca-nota { display: flex; gap: 9px; align-items: flex-start; margin: 10px 0; padding: 10px 13px; border-radius: 10px; background: var(--ca-sub); color: var(--ca-tx2); border: 1px solid var(--ca-bd); }
.ca-nota i { margin-top: 3px; }
.ca-nota--alerta { background: color-mix(in srgb, var(--ca-warn) 10%, var(--ca-bg)); border-color: color-mix(in srgb, var(--ca-warn) 35%, transparent); color: var(--ca-tx); }
.ca-nota--alerta i { color: var(--ca-warn); }
.ca-error { margin: 4px 0 0; padding: 9px 12px; border-radius: 9px; background: color-mix(in srgb, var(--ca-bad) 9%, var(--ca-bg)); color: var(--ca-bad); font-weight: 600; }
.ca-muted { color: var(--ca-mu); }

/* Orbe del asistente */
.ca-orbe {
	--o: var(--ca-pri); position: relative; flex: none; width: 54px; height: 54px; border-radius: 50%; border: 0; cursor: pointer;
	display: grid; place-items: center; color: #fff; font-size: 20px;
	background: radial-gradient(circle at 30% 28%, color-mix(in srgb, var(--o) 55%, #fff), var(--o) 62%, color-mix(in srgb, var(--o) 70%, #000));
	box-shadow: 0 8px 22px -8px var(--o); transition: transform .2s var(--spring, ease);
}
.ca-orbe:hover { transform: scale(1.06); }
.ca-orbe__pulso { position: absolute; inset: -5px; border-radius: 50%; border: 2px solid var(--o); opacity: .0; animation: caPulso 2.8s ease-out infinite; pointer-events: none; }
@keyframes caPulso { 0% { transform: scale(.9); opacity: .55; } 100% { transform: scale(1.35); opacity: 0; } }
.ca-orbe--s { width: 30px; height: 30px; font-size: 13px; cursor: default; box-shadow: none; }
.ca-orbe--xl { width: 92px; height: 92px; font-size: 36px; cursor: default; margin: 0 auto 18px; }
@media (prefers-reduced-motion: reduce) { .ca-orbe__pulso { animation: none; } }

/* Pantalla de conexión */
.ca-conectar { max-width: 620px; margin: 30px auto; padding: 40px 34px; text-align: center; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: var(--radius-xl, 24px); box-shadow: var(--ca-sh); }
.ca-conectar h1 { font-size: 26px; margin-bottom: 10px; }
.ca-conectar > p { color: var(--ca-tx2); font-size: 15px; line-height: 1.6; }
.ca-promesas { list-style: none; padding: 0; margin: 22px auto 26px; text-align: left; display: grid; gap: 9px; max-width: 460px; }
.ca-promesas li { display: flex; gap: 10px; align-items: center; color: var(--ca-tx2); }
.ca-promesas i { width: 28px; height: 28px; border-radius: 8px; display: grid; place-items: center; background: color-mix(in srgb, var(--ca-pri) 12%, transparent); color: var(--ca-pri); flex: none; font-size: 13px; }

/* Cabecera */
.ca-cab { display: flex; align-items: center; gap: 16px; padding: 18px 20px; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: var(--radius-lg, 18px); box-shadow: var(--ca-sh); }
.ca-cab__txt { flex: 1; min-width: 0; }
.ca-cab__txt small { color: var(--ca-mu); font-weight: 600; }
.ca-cab__txt h1 { font-size: 21px; line-height: 1.3; margin: 2px 0; }
.ca-cab__txt p { margin: 0; color: var(--ca-tx2); }
.ca-cab__acc { display: flex; flex-direction: column; align-items: flex-end; gap: 7px; }
.ca-cuenta { font-size: 12px; color: var(--ca-mu); max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.ca-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; margin: 12px 0; }
.ca-kpi {
	--k: var(--ca-pri); text-align: left; display: flex; flex-direction: column; gap: 2px; padding: 12px 15px; border-radius: 14px;
	border: 1px solid var(--ca-bd); background: var(--ca-bg); cursor: pointer; position: relative; overflow: hidden; transition: border-color .15s, transform .15s;
}
.ca-kpi::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--k); }
.ca-kpi:hover { transform: translateY(-1px); border-color: color-mix(in srgb, var(--k) 45%, var(--ca-bd)); }
.ca-kpi.is-on { border-color: var(--k); background: color-mix(in srgb, var(--k) 7%, var(--ca-bg)); }
.ca-kpi b { font-size: 24px; line-height: 1.1; color: var(--k); font-family: var(--font-display, inherit); }
.ca-kpi span { font-size: 12px; color: var(--ca-tx2); font-weight: 600; }
.ca-kpi--accion { --k: var(--ca-accion); } .ca-kpi--esperando { --k: var(--ca-esperando); }
.ca-kpi--leer { --k: var(--ca-leer); } .ca-kpi--archivo { --k: var(--ca-archivo); }
.ca-kpi--prog { --k: var(--ca-ok); cursor: default; background: color-mix(in srgb, var(--ca-ok) 6%, var(--ca-bg)); }
.ca-kpi--prog:hover { transform: none; }

.ca-tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--ca-bd); margin-bottom: 16px; }
.ca-tabs button { border: 0; background: none; padding: 10px 14px; color: var(--ca-mu); font-weight: 600; cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.ca-tabs button:hover { color: var(--ca-tx); }
.ca-tabs button.is-on { color: var(--ca-pri); border-bottom-color: var(--ca-pri); }
.ca-tabs i { margin-right: 4px; }

/* Vista Hoy */
.ca-siguiente { padding: 20px 22px; border-radius: var(--radius-lg, 18px); margin-bottom: 16px; color: var(--ca-tx);
	background: linear-gradient(135deg, color-mix(in srgb, var(--ca-pri) 12%, var(--ca-bg)), var(--ca-bg) 70%); border: 1px solid color-mix(in srgb, var(--ca-pri) 30%, var(--ca-bd)); }
.ca-siguiente__et { font-size: 12px; text-transform: uppercase; letter-spacing: .06em; font-weight: 700; color: var(--ca-pri); }
.ca-siguiente h2 { font-size: 19px; margin: 6px 0 4px; }
.ca-siguiente p { color: var(--ca-tx2); margin: 0 0 14px; }
.ca-tarjetas { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 12px; }
.ca-tarjeta { --t: var(--ca-pri); display: flex; gap: 12px; align-items: flex-start; padding: 15px 14px 15px 16px; border-radius: 14px; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-left: 4px solid var(--t); }
.ca-tarjeta--alerta { --t: var(--ca-bad); } .ca-tarjeta--atento { --t: var(--ca-warn); } .ca-tarjeta--idea { --t: #7c5cc4; } .ca-tarjeta--zen { --t: var(--ca-ok); }
.ca-tarjeta__ico { width: 34px; height: 34px; border-radius: 10px; flex: none; display: grid; place-items: center; color: var(--t); background: color-mix(in srgb, var(--t) 12%, transparent); }
.ca-tarjeta__txt { flex: 1; min-width: 0; }
.ca-tarjeta__txt strong { display: block; margin-bottom: 3px; }
.ca-tarjeta__txt p { color: var(--ca-tx2); margin: 0 0 10px; line-height: 1.5; }

/* Bandeja */
.ca-bandeja { display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px; align-items: start; }
.ca-bandeja.con-lectura { grid-template-columns: minmax(330px, 420px) minmax(0, 1fr); }
.ca-bandeja:not(.con-lectura) .ca-lectura { display: none; }
.ca-lista, .ca-lectura { background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: var(--radius-lg, 18px); overflow: hidden; }
.ca-lista__cab { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 12px; border-bottom: 1px solid var(--ca-bd); }
.ca-seg { display: flex; gap: 3px; padding: 3px; background: var(--ca-sub); border-radius: 10px; flex-wrap: wrap; }
.ca-seg button { border: 0; background: none; padding: 6px 10px; border-radius: 8px; color: var(--ca-tx2); font-weight: 600; font-size: 12.5px; cursor: pointer; }
.ca-seg button b { margin-left: 3px; font-weight: 700; opacity: .7; }
.ca-seg button.is-on { background: var(--ca-bg); color: var(--ca-tx); box-shadow: var(--shadow-sm, 0 1px 2px rgba(0,0,0,.08)); }
.ca-seg--accion.is-on b { color: var(--ca-accion); opacity: 1; } .ca-seg--esperando.is-on b { color: var(--ca-esperando); opacity: 1; }
.ca-seg--leer.is-on b { color: var(--ca-leer); opacity: 1; }
.ca-buscar { flex: 1; min-width: 180px; position: relative; margin: 0; font-weight: 400; }
.ca-buscar i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--ca-mu); font-size: 12px; }
.ca-buscar input { padding-left: 31px; }
.ca-lista__desc { margin: 0; padding: 9px 14px; font-size: 12.5px; color: var(--ca-mu); border-bottom: 1px solid var(--ca-bd); }
.ca-filas { list-style: none; margin: 0; padding: 0; max-height: calc(100vh - 290px); min-height: 260px; overflow-y: auto; }
.ca-fila { display: flex; gap: 11px; align-items: flex-start; padding: 11px 14px; border-bottom: 1px solid var(--ca-bd); cursor: pointer; position: relative; outline: none; }
.ca-fila:hover, .ca-fila:focus-visible { background: var(--hover, #eff3f7); }
.ca-fila.is-on { background: color-mix(in srgb, var(--ca-pri) 9%, var(--ca-bg)); box-shadow: inset 3px 0 0 var(--ca-pri); }
.ca-fila.is-urgente { box-shadow: inset 3px 0 0 var(--ca-bad); }
.ca-fila.is-nuevo .ca-fila__l1 strong, .ca-fila.is-nuevo .ca-fila__as { font-weight: 700; color: var(--ca-tx); }
.ca-fila.is-nuevo::after { content: ''; position: absolute; left: 5px; top: 22px; width: 6px; height: 6px; border-radius: 50%; background: var(--ca-pri); }
.ca-av { --av: var(--ca-pri); width: 36px; height: 36px; border-radius: 50%; flex: none; display: grid; place-items: center; background: var(--av); color: #fff; font-weight: 700; font-size: 13px; }
.ca-av--s { width: 30px; height: 30px; font-size: 11px; }
.ca-fila__txt { flex: 1; min-width: 0; }
.ca-fila__l1 { display: flex; align-items: center; gap: 6px; }
.ca-fila__l1 strong { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--ca-tx2); }
.ca-fila__l1 time { margin-left: auto; font-size: 12px; color: var(--ca-mu); white-space: nowrap; }
.ca-vip { color: #d4a017; font-size: 11px; }
.ca-n { font-size: 11px; color: var(--ca-mu); background: var(--ca-sub); border-radius: 6px; padding: 0 5px; }
.ca-fila__as { color: var(--ca-tx2); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 1px; }
.ca-fila__mot { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 5px; align-items: center; }
.ca-mot { font-size: 12px; color: var(--ca-mu); }
.ca-fila__acc { display: none; position: absolute; right: 10px; top: 50%; transform: translateY(-50%); gap: 3px; padding: 3px; border-radius: 10px; background: var(--ca-bg); border: 1px solid var(--ca-bd); box-shadow: var(--ca-sh); }
.ca-fila:hover .ca-fila__acc { display: flex; }
.ca-fila__acc button { border: 0; background: none; width: 30px; height: 30px; border-radius: 7px; color: var(--ca-tx2); cursor: pointer; }
.ca-fila__acc button:hover { background: var(--hover, #eff3f7); color: var(--ca-pri); }
@media (hover: none) { .ca-fila:hover .ca-fila__acc { display: none; } }

.ca-chip { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 600; background: var(--ca-sub); color: var(--ca-tx2); border: 1px solid var(--ca-bd); }
.ca-chip--alerta { background: color-mix(in srgb, var(--ca-warn) 13%, var(--ca-bg)); color: var(--ca-warn); border-color: transparent; }
.ca-chip--accion { background: color-mix(in srgb, var(--ca-accion) 12%, var(--ca-bg)); color: var(--ca-accion); border-color: transparent; }
.ca-chip--esperando { background: color-mix(in srgb, var(--ca-esperando) 13%, var(--ca-bg)); color: var(--ca-esperando); border-color: transparent; }
.ca-chip--leer { background: color-mix(in srgb, var(--ca-leer) 12%, var(--ca-bg)); color: var(--ca-leer); border-color: transparent; }
.ca-chip--btn { cursor: pointer; }
.ca-chip--btn:hover { border-color: var(--ca-pri); color: var(--ca-pri); }

/* Panel de lectura */
.ca-lectura { position: sticky; top: calc(var(--hbar-h, 64px) + 12px); max-height: calc(100vh - var(--hbar-h, 64px) - 30px); display: flex; flex-direction: column; }
.ca-lectura__vacia { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 70px 20px; color: var(--ca-mu); text-align: center; }
.ca-lectura__vacia i { font-size: 30px; }
.ca-lectura__cab { padding: 16px 18px 14px; border-bottom: 1px solid var(--ca-bd); position: relative; }
.ca-lectura__cab .ca-x { position: absolute; right: 12px; top: 12px; }
.ca-lectura__cab h2 { font-size: 18px; padding-right: 36px; line-height: 1.35; }
.ca-lectura__meta { margin: 7px 0 12px; font-size: 12.5px; color: var(--ca-mu); }
.ca-mensajes { overflow-y: auto; padding: 14px 18px 22px; display: grid; gap: 12px; }
.ca-msj { border: 1px solid var(--ca-bd); border-radius: 14px; padding: 13px 15px; background: var(--ca-bg); }
.ca-msj:not(.is-ultimo) { background: var(--ca-sub); }
.ca-msj header { display: flex; gap: 10px; align-items: center; margin-bottom: 10px; }
.ca-msj header > div { flex: 1; min-width: 0; }
.ca-msj header strong { display: block; }
.ca-msj header small { display: block; color: var(--ca-mu); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ca-msj header time { font-size: 12px; color: var(--ca-mu); white-space: nowrap; }
.ca-msj__cuerpo { line-height: 1.6; color: var(--ca-tx); overflow-wrap: anywhere; }
.ca-msj__firma { margin-top: 10px; padding-top: 8px; border-top: 1px dashed var(--ca-bd); color: var(--ca-mu); font-size: 12.5px; }
.ca-adjs { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
.ca-adj { display: inline-flex; gap: 6px; align-items: center; padding: 6px 10px; border-radius: 9px; border: 1px solid var(--ca-bd); background: var(--ca-sub); color: var(--ca-tx2) !important; font-size: 12.5px; max-width: 100%; }
.ca-adj:hover { border-color: var(--ca-pri); color: var(--ca-pri) !important; }
.ca-adj small { color: var(--ca-mu); }
.ca-original { margin-top: 12px; }
.ca-original summary { cursor: pointer; color: var(--ca-pri); font-weight: 600; font-size: 12.5px; }
.ca-original iframe { width: 100%; min-height: 200px; border: 1px solid var(--ca-bd); border-radius: 10px; margin-top: 8px; background: #fff; }

/* Menú desplegable (Esperar) */
.ca-menu { position: relative; display: inline-block; }
.ca-menu__lista { display: none; position: absolute; top: calc(100% + 4px); left: 0; z-index: 20; min-width: 160px; padding: 5px; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: 10px; box-shadow: var(--shadow-md, 0 12px 28px -10px rgba(0,0,0,.2)); }
.ca-menu.is-abierto .ca-menu__lista { display: grid; }
.ca-menu__lista button { border: 0; background: none; text-align: left; padding: 8px 10px; border-radius: 7px; cursor: pointer; color: var(--ca-tx); }
.ca-menu__lista button:hover { background: var(--hover, #eff3f7); }

/* Modal */
.ca-modal { position: fixed; inset: 0; z-index: 1060; background: rgba(12, 16, 21, .5); display: grid; place-items: center; padding: 16px; animation: caFade .15s ease; }
.ca-modal__caja { width: min(680px, 100%); max-height: calc(100vh - 32px); display: flex; flex-direction: column; background: var(--ca-bg); color: var(--ca-tx); border-radius: var(--radius-lg, 18px); box-shadow: var(--shadow-lg, 0 24px 60px -20px rgba(0,0,0,.4)); overflow: hidden; }
.ca-modal__cab { display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; border-bottom: 1px solid var(--ca-bd); }
.ca-modal__cab h2 { font-size: 17px; }
.ca-modal__cab h2 i { color: var(--ca-pri); margin-right: 6px; }
.ca-modal__pie { display: flex; align-items: center; gap: 8px; justify-content: flex-end; padding: 12px 18px; border-top: 1px solid var(--ca-bd); background: var(--ca-sub); }
.ca-modal__pie small { margin-right: auto; color: var(--ca-mu); }
@keyframes caFade { from { opacity: 0; } to { opacity: 1; } }
.ca-form { padding: 16px 18px; overflow-y: auto; display: grid; gap: 11px; }
.ca-form label, .ca-config label { display: grid; gap: 5px; font-weight: 600; font-size: 12.5px; color: var(--ca-tx2); margin: 0; }
.ca-plantillas { display: flex; flex-wrap: wrap; gap: 5px; }
.ca-ia { display: flex; gap: 7px; padding: 9px; border-radius: 11px; background: color-mix(in srgb, #7c5cc4 8%, var(--ca-bg)); border: 1px dashed color-mix(in srgb, #7c5cc4 40%, transparent); }

/* Mi asistente (configuración) */
.ca-config { display: grid; gap: 14px; }
.ca-sec { background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: var(--radius-lg, 18px); padding: 18px 20px; }
.ca-sec h2 { font-size: 16px; margin-bottom: 4px; }
.ca-sec > p, .ca-sec > div > p { color: var(--ca-mu); margin: 0 0 12px; }
.ca-sec label + label { margin-top: 10px; }
.ca-sec--peligro { border-color: color-mix(in srgb, var(--ca-bad) 30%, var(--ca-bd)); }
.ca-grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
.ca-grid2 > div { display: grid; gap: 10px; align-content: start; }
.ca-grid2 h2 { margin-bottom: 2px; }
.ca-roles { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 9px; }
.ca-rol { --r: var(--ca-pri); text-align: left; display: grid; gap: 3px; padding: 12px; border-radius: 12px; border: 1px solid var(--ca-bd); background: var(--ca-bg); cursor: pointer; transition: border-color .15s; }
.ca-rol span { font-size: 20px; }
.ca-rol small { color: var(--ca-mu); line-height: 1.4; }
.ca-rol:hover { border-color: var(--r); }
.ca-rol.is-on { border-color: var(--r); background: color-mix(in srgb, var(--r) 8%, var(--ca-bg)); box-shadow: inset 0 0 0 1px var(--r); }
.ca-lbl { display: flex !important; align-items: center; gap: 6px; margin-top: 12px !important; }
.ca-tags { display: flex; flex-wrap: wrap; gap: 6px; padding: 7px; border: 1px solid var(--ca-bd); border-radius: 10px; background: var(--input, #fff); }
.ca-tags input { flex: 1; min-width: 180px; border: 0; padding: 4px 6px; box-shadow: none !important; background: transparent; }
.ca-tag { display: inline-flex; align-items: center; gap: 4px; padding: 3px 4px 3px 10px; border-radius: 999px; background: color-mix(in srgb, var(--ca-pri) 11%, var(--ca-bg)); color: var(--ca-tx); font-size: 12.5px; }
.ca-tag button { border: 0; background: none; color: var(--ca-mu); cursor: pointer; width: 20px; height: 20px; border-radius: 50%; line-height: 1; }
.ca-tag button:hover { background: color-mix(in srgb, var(--ca-bad) 15%, transparent); color: var(--ca-bad); }
.ca-etqs { display: grid; gap: 7px; margin-bottom: 10px; }
.ca-etq { display: grid; grid-template-columns: 200px 1fr auto; gap: 7px; align-items: center; }
.ca-radio { display: flex !important; grid-template-columns: none; gap: 9px !important; align-items: flex-start; font-weight: 400 !important; cursor: pointer; padding: 8px 10px; border-radius: 9px; border: 1px solid var(--ca-bd); }
.ca-radio + .ca-radio { margin-top: 0 !important; }
.ca-radio input { width: auto; margin-top: 3px; }
.ca-radio:has(input:checked) { border-color: var(--ca-pri); background: color-mix(in srgb, var(--ca-pri) 7%, var(--ca-bg)); }
.ca-memoria { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; }
.ca-memoria li { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 9px; background: var(--ca-sub); }
.ca-memoria small { margin-left: auto; color: var(--ca-mu); white-space: nowrap; }

/* Chat */
.ca-chat { position: fixed; right: 20px; bottom: 20px; z-index: 1050; width: min(400px, calc(100vw - 32px)); height: min(600px, calc(100vh - 110px)); display: flex; flex-direction: column; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: 20px; box-shadow: var(--shadow-lg, 0 24px 60px -20px rgba(0,0,0,.4)); overflow: hidden; animation: caSube .2s var(--ease, ease); }
@keyframes caSube { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
.ca-chat > header { display: flex; align-items: center; gap: 9px; padding: 12px 14px; border-bottom: 1px solid var(--ca-bd); }
.ca-chat > header small { color: var(--ca-mu); margin-right: auto; }
.ca-chat__msjs { flex: 1; overflow-y: auto; padding: 14px; display: flex; flex-direction: column; gap: 9px; background: var(--ca-sub); }
.ca-burbuja { max-width: 88%; padding: 9px 12px; border-radius: 14px; line-height: 1.5; overflow-wrap: anywhere; }
.ca-burbuja--asistente { align-self: flex-start; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-bottom-left-radius: 4px; }
.ca-burbuja--usuario { align-self: flex-end; background: var(--ca-pri); color: #fff; border-bottom-right-radius: 4px; }
.ca-escribiendo { color: var(--ca-mu); font-style: italic; }
.ca-chat__acc { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 8px; }
.ca-chat__acc .ca-btn { white-space: normal; text-align: left; }
.ca-chat__in { display: flex; gap: 7px; padding: 10px; border-top: 1px solid var(--ca-bd); margin: 0; }

/* Avisos (con «Deshacer») */
.ca-avisos { position: fixed; left: 50%; bottom: 22px; transform: translateX(-50%); z-index: 1070; display: grid; gap: 8px; width: max-content; max-width: calc(100vw - 32px); }
.ca-aviso { display: flex; align-items: center; gap: 14px; padding: 10px 14px 10px 16px; border-radius: 12px; background: #1d2530; color: #fff; box-shadow: var(--shadow-lg, 0 12px 30px -10px rgba(0,0,0,.5)); animation: caSube .2s ease; transition: opacity .25s, transform .25s; }
.ca-aviso--ok { border-left: 4px solid #43b876; } .ca-aviso--info { border-left: 4px solid #3aa9d6; } .ca-aviso--error { border-left: 4px solid #ec5d61; }
.ca-aviso button { border: 0; background: none; color: #6fd3f5; font-weight: 700; cursor: pointer; padding: 0; }
.ca-aviso.is-saliendo { opacity: 0; transform: translateY(8px); }

/* Responsive */
@media (max-width: 1100px) {
	.ca-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
	.ca-bandeja.con-lectura { grid-template-columns: minmax(0, 1fr); }
	.ca-bandeja.con-lectura .ca-lista { display: none; }
	.ca-lectura { position: static; max-height: none; }
}
@media (max-width: 720px) {
	.ca-cab { flex-wrap: wrap; padding: 14px; }
	.ca-cab__acc { flex-direction: row; align-items: center; width: 100%; justify-content: space-between; }
	.ca-cab__txt h1 { font-size: 18px; }
	.ca-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
	.ca-kpi--prog { grid-column: 1 / -1; }
	.ca-grid2 { grid-template-columns: 1fr; }
	.ca-etq { grid-template-columns: 1fr auto; } .ca-etq input:first-child { grid-column: 1 / -1; }
	.ca-tarjetas { grid-template-columns: 1fr; }
	.ca-filas { max-height: none; }
	.ca-conectar { padding: 28px 18px; }
	.ca-tabs { overflow-x: auto; }
	.ca-modal__pie { flex-wrap: wrap; }
}

/* ───────── Fase 2: tareas, calendario, reglas, enfoque, estadísticas ───────── */
.ca { --ev-vence: #c47a12; --ev-urgente: var(--ca-bad); --ev-seguimiento: #2f74c0; --ev-recordatorio: #c2477f; --ev-reunion: #1f8a6a; }
html.sui-dark .ca { --ev-vence: #e0a443; --ev-seguimiento: #5fa0e6; --ev-recordatorio: #e17aa8; --ev-reunion: #43b88f; }
.ca-tabs { overflow-x: auto; scrollbar-width: none; }
.ca-tabs button { white-space: nowrap; }
.ca-tabs__n { display: inline-block; min-width: 18px; padding: 0 5px; margin-left: 3px; border-radius: 999px; font-size: 11px; background: color-mix(in srgb, var(--ca-pri) 14%, transparent); color: var(--ca-pri); }
.ca-txt-mal { color: var(--ca-bad) !important; font-style: normal; } .ca-txt-ok { color: var(--ca-ok) !important; font-style: normal; }
.ca-chip--mal { background: color-mix(in srgb, var(--ca-bad) 12%, var(--ca-bg)); color: var(--ca-bad); border-color: transparent; }
.ca-chip.is-on { background: var(--ca-pri); border-color: var(--ca-pri); color: #fff; }
.ca-sep { flex: 1; }
.ca-seccab { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; margin-bottom: 14px; }
.ca-seccab h2 { font-size: 19px; margin-bottom: 2px; }
.ca-seccab p { margin: 0; }
.ca-seccab .ca-buscar { flex: 0 1 280px; }
.ca-menu--der .ca-menu__lista { left: auto; right: 0; min-width: 260px; }
.ca-menu__lista button i { width: 18px; color: var(--ca-mu); margin-right: 4px; }
.ca-grid3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; align-items: end; }
.ca-lbl2 { display: block; font-weight: 600; font-size: 12.5px; color: var(--ca-tx2); margin-bottom: 6px; }
.ca-check { display: flex !important; grid-template-columns: none !important; flex-direction: row; gap: 8px !important; align-items: center; font-weight: 500 !important; cursor: pointer; }
.ca-check input { width: auto !important; margin: 0; }
.ca-check--abajo { padding-bottom: 9px; }

/* Tu día (en Hoy) */
.ca-dia-hoy { background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: var(--radius-lg, 18px); padding: 14px 16px; margin-bottom: 16px; }
.ca-dia-hoy header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.ca-dia-hoy header i { color: var(--ca-pri); margin-right: 4px; }
.ca-dia-hoy ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; }
.ca-ev { --t: var(--ev-vence); display: flex; align-items: center; gap: 10px; padding: 7px 8px; border-radius: 10px; cursor: pointer; }
.ca-ev:hover { background: var(--hover, #eff3f7); }
.ca-ev > i { width: 4px; align-self: stretch; border-radius: 4px; background: var(--t); flex: none; }
.ca-ev--urgente { --t: var(--ev-urgente); } .ca-ev--seguimiento { --t: var(--ev-seguimiento); } .ca-ev--recordatorio { --t: var(--ev-recordatorio); } .ca-ev--reunion { --t: var(--ev-reunion); }
.ca-ev__hora { width: 64px; font-size: 12px; font-weight: 700; color: var(--ca-tx2); flex: none; }
.ca-ev__txt { flex: 1; min-width: 0; display: grid; }
.ca-ev__txt b, .ca-ev__txt small { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ca-ev__txt small { color: var(--ca-mu); }

/* Tablero de tareas */
.ca-kanban { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; align-items: start; }
.ca-col { background: var(--ca-sub); border: 1px solid var(--ca-bd); border-radius: var(--radius-lg, 18px); padding: 10px; min-height: 240px; }
.ca-col > header { display: flex; align-items: center; gap: 8px; font-weight: 700; padding: 4px 6px 10px; color: var(--ca-tx2); }
.ca-col > header b { margin-left: auto; font-size: 12px; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: 999px; padding: 0 8px; }
.ca-col--pendiente > header i { color: var(--ev-vence); } .ca-col--en_curso > header i { color: var(--ca-pri); } .ca-col--completado > header i { color: var(--ca-ok); }
.ca-col__lista { display: grid; align-content: start; gap: 8px; min-height: 160px; border-radius: 12px; transition: background .15s, box-shadow .15s; }
.ca-col__lista.is-sobre { background: color-mix(in srgb, var(--ca-pri) 8%, transparent); box-shadow: inset 0 0 0 2px color-mix(in srgb, var(--ca-pri) 40%, transparent); }
.ca-col__vacia { color: var(--ca-mu); text-align: center; padding: 30px 10px; margin: 0; font-size: 13px; }
.ca-tarea { --p: var(--ca-bd); position: relative; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-left: 4px solid var(--p); border-radius: 12px; padding: 11px 40px 11px 12px; cursor: grab; transition: box-shadow .15s, transform .15s; }
.ca-tarea:hover { box-shadow: var(--ca-sh); }
.ca-tarea:active { cursor: grabbing; }
.ca-tarea.is-arrastrando { opacity: .5; transform: rotate(1deg); }
.ca-tarea--critica { --p: var(--ca-bad); } .ca-tarea--alta { --p: var(--ev-vence); } .ca-tarea--media { --p: var(--ca-pri); } .ca-tarea--baja { --p: var(--ca-archivo); }
.ca-tarea strong { display: block; line-height: 1.35; }
.ca-tarea.is-hecha strong { text-decoration: line-through; color: var(--ca-mu); }
.ca-tarea__meta { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 7px; }
.ca-tarea__ok { position: absolute; right: 8px; top: 9px; width: 26px; height: 26px; border-radius: 50%; border: 1.5px solid var(--ca-bd); background: var(--ca-bg); color: transparent; cursor: pointer; font-size: 11px; transition: all .15s; }
.ca-tarea__ok:hover { border-color: var(--ca-ok); color: var(--ca-ok); }
.ca-subs { display: grid; gap: 6px; margin-bottom: 8px; }
.ca-sub { display: flex; align-items: center; gap: 8px; }
.ca-sub input[type=checkbox] { width: 16px; height: 16px; flex: none; accent-color: var(--ca-ok); }

/* Calendario */
.ca-calres { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 10px; }
.ca-calres > * { flex: 1 1 140px; display: flex; flex-direction: column; gap: 2px; padding: 10px 14px; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: 12px; text-align: left; font: inherit; }
.ca-calres b { font-size: 20px; font-family: var(--font-display, inherit); }
.ca-calres span { font-size: 12px; color: var(--ca-mu); }
.ca-calres .is-mal { border-color: color-mix(in srgb, var(--ca-bad) 40%, transparent); background: color-mix(in srgb, var(--ca-bad) 6%, var(--ca-bg)); color: var(--ca-bad); cursor: pointer; }
.ca-calley { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-bottom: 12px; font-size: 12.5px; }
.ca-calley button { border: 1px solid var(--ca-bd); background: var(--ca-bg); color: var(--ca-mu); border-radius: 999px; padding: 4px 11px; cursor: pointer; text-decoration: line-through; }
.ca-calley button.is-on { color: var(--ca-tx); text-decoration: none; }
.ca-calley span { color: var(--ca-mu); margin-left: 6px; }
.ca-pt { --t: var(--ev-vence); display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: var(--t); flex: none; }
.ca-pt--urgente { --t: var(--ev-urgente); } .ca-pt--seguimiento { --t: var(--ev-seguimiento); } .ca-pt--recordatorio { --t: var(--ev-recordatorio); } .ca-pt--reunion { --t: var(--ev-reunion); }
.ca-cal { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 14px; align-items: start; }
.ca-mes, .ca-agenda, .ca-dia { background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: var(--radius-lg, 18px); padding: 12px; }
.ca-mes__nav { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
.ca-mes__nav b { font-size: 16px; min-width: 150px; text-align: center; }
.ca-mes__nav .ca-btn { margin-left: auto; }
.ca-mes__grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px; }
.ca-mes__dias div { text-align: center; font-size: 11px; font-weight: 700; color: var(--ca-mu); text-transform: uppercase; padding: 4px 0; }
.ca-celda { position: relative; display: flex; flex-direction: column; gap: 2px; min-height: 96px; padding: 5px; border: 1px solid var(--ca-bd); border-radius: 10px; background: var(--ca-bg); text-align: left; cursor: pointer; overflow: hidden; font: inherit; }
.ca-celda:hover { border-color: color-mix(in srgb, var(--ca-pri) 50%, var(--ca-bd)); }
.ca-celda.is-finde { background: var(--ca-sub); }
.ca-celda.is-fuera { opacity: .45; }
.ca-celda.is-sel { box-shadow: inset 0 0 0 2px var(--ca-pri); }
.ca-celda.is-tarde { background: color-mix(in srgb, var(--ca-bad) 5%, var(--ca-bg)); }
.ca-celda__n { font-size: 12px; font-weight: 700; color: var(--ca-tx2); width: 22px; height: 22px; display: grid; place-items: center; border-radius: 50%; }
.ca-celda.is-hoy .ca-celda__n { background: var(--ca-pri); color: #fff; }
.ca-cev { --t: var(--ev-vence); display: block; font-size: 11px; line-height: 1.3; padding: 1px 5px; border-radius: 5px; background: color-mix(in srgb, var(--t) 13%, transparent); color: color-mix(in srgb, var(--t) 80%, var(--ca-tx)); border-left: 2px solid var(--t); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ca-cev em { font-style: normal; font-weight: 700; }
.ca-cev--urgente { --t: var(--ev-urgente); } .ca-cev--seguimiento { --t: var(--ev-seguimiento); } .ca-cev--recordatorio { --t: var(--ev-recordatorio); } .ca-cev--reunion { --t: var(--ev-reunion); }
.ca-celda__mas { font-size: 10.5px; color: var(--ca-mu); padding-left: 4px; }
.ca-celda__pts { display: none; gap: 3px; margin-top: auto; }
.ca-agdia + .ca-agdia { margin-top: 12px; }
.ca-agdia__f { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--ca-mu); padding: 4px 6px; }
.ca-agdia__f.is-hoy { color: var(--ca-pri); } .ca-agdia__f.is-mal { color: var(--ca-bad); }
.ca-ag { display: flex; width: 100%; align-items: center; gap: 10px; padding: 8px; border: 0; background: none; border-radius: 10px; text-align: left; cursor: pointer; font: inherit; color: var(--ca-tx); }
.ca-ag:hover { background: var(--hover, #eff3f7); }
.ca-ag__h { width: 52px; font-size: 12px; font-weight: 700; color: var(--ca-tx2); flex: none; }
.ca-ag__t { flex: 1; min-width: 0; display: grid; }
.ca-ag__t b, .ca-ag__t small { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ca-ag__t small { color: var(--ca-mu); }
.ca-dia { position: sticky; top: calc(var(--hbar-h, 64px) + 12px); }
.ca-dia__cab small { color: var(--ca-pri); font-weight: 700; text-transform: uppercase; font-size: 11px; letter-spacing: .05em; }
.ca-dia__cab h3 { margin: 2px 0; font-size: 17px; font-family: var(--font-display, inherit); }
.ca-dia__cab span { color: var(--ca-mu); font-size: 12.5px; }
.ca-dia__mas { margin: 10px 0; }
.ca-dia__mas .ca-btn { padding: 6px 10px; font-size: 12px; }
.ca-dia__lista { display: grid; gap: 8px; margin-bottom: 8px; }
.ca-item { --t: var(--ev-vence); border: 1px solid var(--ca-bd); border-left: 4px solid var(--t); border-radius: 12px; padding: 10px 12px; display: grid; gap: 4px; }
.ca-item--urgente { --t: var(--ev-urgente); } .ca-item--seguimiento { --t: var(--ev-seguimiento); } .ca-item--recordatorio { --t: var(--ev-recordatorio); } .ca-item--reunion { --t: var(--ev-reunion); }
.ca-item__top { display: flex; align-items: center; gap: 6px; font-size: 11.5px; color: var(--ca-mu); font-weight: 600; }
.ca-item small { color: var(--ca-mu); }
.ca-item .ca-fila-acc { margin-top: 4px; }
.ca-item .ca-btn { padding: 5px 9px; font-size: 12px; }
.ca-dia__prox > span { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--ca-mu); margin: 6px 4px; }

/* Crear regla */
.ca-regla__ej { display: grid; padding: 10px 12px; border-radius: 10px; background: var(--ca-sub); }
.ca-regla__ej span { color: var(--ca-tx2); }
.ca-paso { display: grid; gap: 8px; padding-left: 34px; position: relative; }
.ca-paso__n { position: absolute; left: 0; top: -1px; width: 24px; height: 24px; border-radius: 50%; background: var(--ca-pri); color: #fff; display: grid; place-items: center; font-size: 12px; font-weight: 700; }
.ca-paso > p { margin: 0; font-size: 12.5px; }
.ca-paso__ops { display: grid; gap: 6px; }
.ca-op { display: grid !important; grid-template-columns: auto 1fr; gap: 6px 8px !important; align-items: center; padding: 8px 10px; border: 1px solid var(--ca-bd); border-radius: 10px; cursor: pointer; font-weight: 500 !important; }
.ca-op input[type=radio] { width: auto; margin: 0; }
.ca-op input[type=text] { grid-column: 1 / -1; display: none; }
.ca-op:has(input[type=radio]:checked) { border-color: var(--ca-pri); background: color-mix(in srgb, var(--ca-pri) 6%, var(--ca-bg)); }
.ca-op:has(input[type=radio]:checked) input[type=text] { display: block; }
.ca-accs { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 7px; }
.ca-acc { display: grid; gap: 2px; text-align: left; padding: 10px; border: 1px solid var(--ca-bd); border-radius: 11px; background: var(--ca-bg); cursor: pointer; color: var(--ca-tx); }
.ca-acc i { color: var(--ca-pri); }
.ca-acc small { color: var(--ca-mu); line-height: 1.35; }
.ca-acc.is-on { border-color: var(--ca-pri); box-shadow: inset 0 0 0 1px var(--ca-pri); background: color-mix(in srgb, var(--ca-pri) 7%, var(--ca-bg)); }
.ca-etq-nueva { width: 170px !important; padding: 3px 10px !important; border-radius: 999px !important; font-size: 12px !important; border-style: dashed !important; }
.ca-regla__res { padding: 10px 12px; border-radius: 10px; background: color-mix(in srgb, var(--ca-ok) 8%, var(--ca-bg)); border: 1px solid color-mix(in srgb, var(--ca-ok) 30%, transparent); }

/* Reglas en Mi asistente */
.ca-reglas { list-style: none; margin: 0; padding: 0; display: grid; gap: 6px; }
.ca-reglas li { display: flex; align-items: center; gap: 12px; padding: 9px 12px; border: 1px solid var(--ca-bd); border-radius: 11px; }
.ca-reglas li.is-off { opacity: .55; }
.ca-reglas__txt { flex: 1; min-width: 0; }
.ca-reglas__txt small { display: block; color: var(--ca-mu); font-size: 12px; }
.ca-switch { position: relative; display: inline-block !important; width: 36px; height: 20px; flex: none; margin: 0 !important; }
.ca-switch input { position: absolute; opacity: 0; width: 100%; height: 100%; margin: 0; cursor: pointer; z-index: 1; }
.ca-switch span { position: absolute; inset: 0; border-radius: 999px; background: var(--ca-bd); transition: background .15s; }
.ca-switch span::after { content: ''; position: absolute; left: 3px; top: 3px; width: 14px; height: 14px; border-radius: 50%; background: #fff; transition: transform .15s; box-shadow: 0 1px 2px rgba(0,0,0,.2); }
.ca-switch input:checked + span { background: var(--ca-ok); }
.ca-switch input:checked + span::after { transform: translateX(16px); }

/* Modo enfoque */
html.ca-sin-scroll, html.ca-sin-scroll body { overflow: hidden; }
.ca-enfoque { position: fixed; inset: 0; z-index: 1055; background: var(--bg, #f3f5f8); overflow-y: auto; padding: 0 16px 40px; animation: caFade .15s ease; }
.ca-enfoque__top { position: sticky; top: 0; display: flex; align-items: center; gap: 14px; max-width: 820px; margin: 0 auto; padding: 16px 0; background: var(--bg, #f3f5f8); z-index: 1; color: var(--ca-mu); font-weight: 600; font-size: 13px; }
.ca-enfoque__barra { flex: 1; height: 6px; border-radius: 999px; background: var(--ca-bd); overflow: hidden; }
.ca-enfoque__barra span { display: block; height: 100%; background: var(--ca-ok); border-radius: 999px; transition: width .3s; }
.ca-enfoque__card { max-width: 820px; margin: 0 auto; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: var(--radius-xl, 24px); box-shadow: var(--ca-sh); padding: 26px 28px; animation: caSube .2s ease; }
.ca-enfoque__de { display: flex; align-items: center; gap: 12px; }
.ca-enfoque__de > div { flex: 1; display: grid; }
.ca-enfoque__de small { color: var(--ca-mu); }
.ca-enfoque__card h2 { font-size: 22px; margin: 16px 0 10px; line-height: 1.3; }
.ca-enfoque__porque { display: flex; gap: 8px; padding: 10px 12px; border-radius: 10px; background: color-mix(in srgb, var(--ca-pri) 7%, var(--ca-bg)); color: var(--ca-tx2); margin: 0 0 14px; }
.ca-enfoque__porque i { color: var(--ca-pri); margin-top: 3px; }
.ca-enfoque__txt { max-height: 38vh; overflow-y: auto; line-height: 1.6; padding: 4px 2px 10px; overflow-wrap: anywhere; }
.ca-decisiones { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 18px; }
.ca-dec { position: relative; display: grid; gap: 2px; justify-items: start; text-align: left; padding: 14px; border: 1px solid var(--ca-bd); border-radius: 14px; background: var(--ca-bg); cursor: pointer; color: var(--ca-tx); transition: border-color .15s, transform .1s; }
.ca-dec:hover { border-color: var(--ca-pri); transform: translateY(-1px); }
.ca-dec i { font-size: 17px; color: var(--ca-pri); margin-bottom: 4px; }
.ca-dec small { color: var(--ca-mu); }
.ca-dec kbd, .ca-enfoque__saltar kbd { position: absolute; right: 10px; top: 10px; font: 600 11px/1 var(--font, inherit); padding: 3px 6px; border-radius: 5px; border: 1px solid var(--ca-bd); background: var(--ca-sub); color: var(--ca-mu); }
.ca-enfoque__saltar kbd { position: static; margin-left: 4px; }
.ca-dec--pri { background: var(--ca-pri); border-color: var(--ca-pri); color: #fff; }
.ca-dec--pri i, .ca-dec--pri small { color: rgba(255,255,255,.85); }
.ca-dec--ok i { color: var(--ca-ok); }
.ca-enfoque__saltar { display: block; margin: 16px auto 0; }
.ca-enfoque__fin { max-width: 520px; margin: 60px auto; text-align: center; }
.ca-enfoque__fin h2 { font-size: 28px; margin-bottom: 8px; }
.ca-enfoque__fin p { color: var(--ca-tx2); margin-bottom: 22px; }

/* Estadísticas */
.ca-stats-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
.ca-stats-kpis > div { padding: 14px 16px; background: var(--ca-bg); border: 1px solid var(--ca-bd); border-radius: 14px; display: grid; gap: 2px; }
.ca-stats-kpis b { font-size: 26px; font-family: var(--font-display, inherit); color: var(--ca-pri); }
.ca-stats-kpis span { font-size: 12px; color: var(--ca-tx2); }
.ca-stats-kpis em { font-style: normal; font-weight: 700; }
.ca-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.ca-stats h3 { font-size: 14px; margin: 16px 0 6px; }
.ca-vbar { display: flex; align-items: flex-end; gap: 6px; height: 140px; padding-top: 10px; }
.ca-vbar > div { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 4px; height: 100%; }
.ca-vbar b { font-size: 11px; }
.ca-vbar i { width: 100%; max-width: 26px; border-radius: 5px 5px 2px 2px; background: var(--ca-pri); }
.ca-vbar i.is-cero { background: var(--ca-bd); }
.ca-vbar i.is-hoy { background: var(--ca-ok); }
.ca-vbar span { font-size: 10.5px; color: var(--ca-mu); white-space: nowrap; }
.ca-apilada { display: flex; height: 16px; border-radius: 999px; overflow: hidden; background: var(--ca-sub); gap: 2px; margin: 12px 0 10px; }
.ca-apilada i { display: block; min-width: 4px; }
.ca-leyenda { list-style: none; padding: 0; margin: 0; display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: 12.5px; color: var(--ca-tx2); }
.ca-leyenda i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; }
.ca-hbar { display: grid; gap: 9px; }
.ca-hbar__f { display: grid; grid-template-columns: 150px 1fr 34px; gap: 10px; align-items: center; font-size: 12.5px; }
.ca-hbar__f span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--ca-tx2); font-weight: 600; }
.ca-hbar__f > i { height: 8px; border-radius: 999px; background: var(--ca-sub); overflow: hidden; }
.ca-hbar__f em { display: block; height: 100%; border-radius: 999px; }
.ca-hbar__f b { text-align: right; }
.ca-espera { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; }
.ca-espera li { display: flex; gap: 10px; align-items: center; padding: 8px 10px; border-radius: 10px; background: var(--ca-sub); cursor: pointer; }
.ca-espera li:hover { background: var(--hover, #eff3f7); }
.ca-espera b { min-width: 56px; color: var(--ev-vence); }
.ca-espera span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

@media (max-width: 1100px) {
	.ca-cal { grid-template-columns: minmax(0, 1fr); }
	.ca-dia { position: static; }
	.ca-stats-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 900px) {
	.ca-kanban { grid-template-columns: minmax(0, 1fr); }
	.ca-stats { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 720px) {
	.ca-celda { min-height: 54px; }
	.ca-celda .ca-cev, .ca-celda__mas { display: none; }
	.ca-celda__pts { display: flex; }
	.ca-grid3 { grid-template-columns: minmax(0, 1fr); }
	.ca-decisiones { grid-template-columns: repeat(2, minmax(0, 1fr)); }
	.ca-enfoque__card { padding: 18px; }
	.ca-stats-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
	.ca-hbar__f { grid-template-columns: 100px 1fr 30px; }
	.ca-seccab .ca-buscar { flex: 1 1 100%; }
}
</style>
