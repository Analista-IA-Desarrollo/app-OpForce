{{--
    Control Fluvial · App de campo (PWA). Cascarón SIN datos del usuario: el service worker lo
    guarda tal cual y lo abre sin red. Los datos salen de IndexedDB (CFAlmacen) y de la API con token.
    Pantallas: cargando · entrar · consentimiento · bloqueo · inicio (mapa) + hojas: registrar zona y menú.
--}}
<!doctype html>
<html lang="es" class="cfc">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ $color }}">
    <meta name="color-scheme" content="light dark">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Control Fluvial">
    <title>Control Fluvial · Campo</title>
    <link rel="manifest" href="{{ route('cf.campo.manifest') }}">
    <link rel="icon" type="image/png" href="{{ route('cf.campo.icono', '192') }}?v=2">
    <link rel="apple-touch-icon" href="{{ route('cf.campo.icono', '192') }}?v=2">
    <script>
        // Tema antes de pintar (sin parpadeo): preferencia guardada o la del sistema.
        (function () {
            var t = null;
            try { t = localStorage.getItem('cf.tema'); } catch (e) {}
            var osc = t ? t === 'oscuro' : (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
            if (osc) document.documentElement.classList.add('cf-oscuro', 'sui-dark');
            window.CF_T0 = performance.now();
        })();
    </script>
    @foreach (['leaflet.css', 'mapa.css'] as $a)
        @isset($urls['mapa'][$a])<link rel="stylesheet" href="{{ $urls['mapa'][$a] }}">@endisset
    @endforeach
    <link rel="stylesheet" href="{{ $urls['propias']['app.css'] }}">
</head>
<body>
<div id="cfc-app" aria-live="polite">

    {{-- Cargando --}}
    <section class="cfc-pantalla cfc-centro" id="p-cargando">
        <img class="cfc-logo" src="{{ route('cf.campo.icono', '192') }}?v=2" alt="" width="96" height="96">
    </section>

    {{-- Entrar (primera vez o sesión vencida con red) --}}
    <section class="cfc-pantalla cfc-centro" id="p-entrar" hidden>
        <img class="cfc-logo" src="{{ route('cf.campo.icono', '192') }}?v=2" alt="" width="96" height="96">
        <h1 class="cfc-titulo">Control Fluvial</h1>
        <p class="cfc-sub">Embalse de Salvajina</p>
        <button class="cfc-boton cfc-primario cfc-grande" data-accion="entrar" type="button">
            <i data-ico="usuario"></i><span>Entrar</span>
        </button>
        <p class="cfc-nota" data-sin-red hidden><i data-ico="sinred"></i> Necesitas señal para entrar la primera vez.</p>
        <p class="cfc-nota cfc-alerta" id="entrar-msg" hidden></p>
    </section>

    {{-- Consentimiento explícito (D5: celular personal) --}}
    <section class="cfc-pantalla" id="p-consentimiento" hidden>
        <div class="cfc-scroll">
            <h1 class="cfc-titulo">Antes de empezar</h1>
            <p class="cfc-sub" id="consent-nombre"></p>
            <ul class="cfc-consent">
                <li><i data-ico="gps"></i><div><b>Tu ubicación</b><span>Solo con la jornada abierta (para detectar las paradas y el recorrido) y mientras registras una zona. Al cerrar la jornada el GPS se apaga.</span></div></li>
                <li><i data-ico="reloj"></i><div><b>Solo en tu trabajo</b><span>No se registra nada fuera de la jornada ni de tus registros.</span></div></li>
                <li><i data-ico="camara"></i><div><b>Fotos</b><span>Solo las que tomes tú, del sitio.</span></div></li>
                <li><i data-ico="nube"></i><div><b>Se sube a {{ config('areas.brand.name', 'OpForce') }}</b><span>Lo que registres se guarda en el celular y se sube cuando haya señal, con tu nombre y la hora.</span></div></li>
                <li><i data-ico="candado"></i><div><b>Sesión de <span id="consent-horas">48</span> horas</b><span>Funciona sin señal. Si pasan más horas sin sincronizar, entras de nuevo.</span></div></li>
            </ul>
        </div>
        <div class="cfc-pie">
            <button class="cfc-boton cfc-grande" data-accion="no-acepto" type="button"><i data-ico="cerrar"></i><span>No acepto</span></button>
            <button class="cfc-boton cfc-primario cfc-grande" data-accion="acepto" type="button"><i data-ico="ok"></i><span>Acepto</span></button>
        </div>
    </section>

    {{-- Sesión vencida / revocada --}}
    <section class="cfc-pantalla cfc-centro" id="p-bloqueo" hidden>
        <i class="cfc-ico-grande" data-ico="candado"></i>
        <h1 class="cfc-titulo" id="bloqueo-titulo">Entra de nuevo</h1>
        <p class="cfc-sub" id="bloqueo-msg">Tu sesión de campo venció.</p>
        <p class="cfc-chip cfc-chip-pend" id="bloqueo-pend" hidden></p>
        <button class="cfc-boton cfc-primario cfc-grande" data-accion="entrar" type="button"><i data-ico="usuario"></i><span>Entrar</span></button>
        <p class="cfc-nota" data-sin-red hidden><i data-ico="sinred"></i> Cuando tengas señal.</p>
    </section>

    {{-- Inicio: mapa a pantalla completa --}}
    <section class="cfc-pantalla" id="p-inicio" hidden>
        <div id="cfc-mapa"></div>
        <header class="cfc-arriba">
            <button class="cfc-chip" id="chip" type="button" data-accion="subir" aria-label="Estado de subida">
                <span class="cfc-punto"></span><span id="chip-txt">…</span>
            </button>
            <button class="cfc-redondo" type="button" data-accion="menu" aria-label="Menú"><i data-ico="menu"></i></button>
        </header>
        {{-- Sin jornada abierta --}}
        <div class="cfc-abajo" id="abajo-libre">
            <button class="cfc-registrar" type="button" data-accion="abrir-jornada"><i data-ico="barco"></i><span>Abrir jornada</span></button>
            <button class="cfc-mini" type="button" data-accion="registrar"><i data-ico="pinmas"></i><span>Registrar esta zona</span></button>
        </div>
        {{-- Jornada en curso --}}
        <section class="cfc-panel" id="panel-jornada" hidden aria-label="Jornada en curso">
            <button class="cfc-panel__cab" type="button" data-accion="ver-jornada">
                <span class="cfc-gps" id="pj-gps" title="GPS"></span>
                <b id="pj-titulo">Viaje 1</b>
                <small id="pj-sub"></small>
                <i data-ico="arriba"></i>
            </button>
            <div class="cfc-panel__cifras">
                <div><b id="pj-paradas">0</b><small>paradas</small></div>
                <div><b id="pj-suben">0</b><small>suben</small></div>
                <div><b id="pj-bajan">0</b><small>bajan</small></div>
                <div><b id="pj-bordo">0</b><small>a bordo</small></div>
            </div>
            <p class="cfc-panel__prox" id="pj-prox" hidden></p>
            <div class="cfc-panel__parada" id="pj-parada" hidden>
                <div><small id="pj-parada-estado">En parada</small><b id="pj-parada-zona"></b></div>
                <button class="cfc-boton cfc-primario" type="button" data-accion="abrir-parada"><i data-ico="contar"></i><span>Contar</span></button>
            </div>
            <div class="cfc-panel__botones">
                <button class="cfc-boton" type="button" data-accion="parada-manual"><i data-ico="ancla"></i><span>Parada</span></button>
                <button class="cfc-boton" type="button" data-accion="novedad"><i data-ico="alerta"></i><span>Novedad</span></button>
                <button class="cfc-boton" type="button" data-accion="ver-jornada"><i data-ico="lista"></i><span>Jornada</span></button>
            </div>
        </section>
    </section>

    {{-- Hoja: abrir jornada --}}
    <section class="cfc-hoja cfc-hoja-alta" id="h-abrir" hidden role="dialog" aria-label="Abrir jornada">
        <form id="f-abrir" class="cfc-paso" autocomplete="off" novalidate>
            <div class="cfc-scroll">
                <h2 class="cfc-titulo"><i data-ico="barco"></i> Abrir jornada</h2>
                <fieldset class="cfc-campo"><legend><i data-ico="barco"></i> Lancha *</legend><div class="cfc-opciones" id="o-lancha"></div></fieldset>
                <fieldset class="cfc-campo"><legend><i data-ico="ruta"></i> Ruta / servicio</legend><div class="cfc-opciones cfc-opciones-1" id="o-ruta"></div></fieldset>
                <fieldset class="cfc-campo"><legend><i data-ico="usuario"></i> Tripulación a bordo</legend><div class="cfc-opciones" id="o-trip"></div></fieldset>
                <label class="cfc-campo">
                    <span><i data-ico="horometro"></i> Horómetro al salir *</span>
                    <input name="horometro" type="text" inputmode="decimal" data-decimal autocomplete="off" placeholder="Ej.: 1234,5" required>
                    <small class="cfc-ayuda" id="abrir-horo-ayuda"></small>
                </label>
                <div class="cfc-campo">
                    <span><i data-ico="camara"></i> Foto del horómetro *</span>
                    <label class="cfc-foto"><input type="file" accept="image/*" capture="environment" id="i-foto-abrir" hidden><img id="abrir-foto-prev" alt="" hidden><span id="abrir-foto-txt"><i data-ico="camara"></i> Tomar foto</span></label>
                    <button type="button" class="cfc-enlace" data-accion="sin-foto-abrir">No puedo tomar la foto</button>
                    <input name="sin_foto" class="cfc-input" maxlength="200" placeholder="¿Por qué? (p. ej. cámara dañada)" hidden>
                </div>
                <p class="cfc-nota cfc-alerta" id="abrir-msg" hidden></p>
            </div>
            <div class="cfc-pie">
                <button class="cfc-boton cfc-grande" data-accion="cerrar-hoja" type="button"><i data-ico="cerrar"></i><span>Cancelar</span></button>
                <button class="cfc-boton cfc-primario cfc-grande" type="submit"><i data-ico="ok"></i><span>Abrir</span></button>
            </div>
        </form>
    </section>

    {{-- Hoja: parada propuesta por la geocerca --}}
    <section class="cfc-hoja" id="h-propuesta" hidden role="dialog" aria-label="Parada detectada">
        <div class="cfc-paso cfc-centro">
            <i class="cfc-ico-grande" data-ico="ancla"></i>
            <h2 class="cfc-titulo">¿Parada en <span id="prop-zona"></span>?</h2>
            <p class="cfc-sub" id="prop-sub"></p>
            <div class="cfc-pie cfc-pie-col">
                <button class="cfc-boton cfc-primario cfc-grande" data-accion="prop-si" type="button"><i data-ico="ok"></i><span>Sí, contar</span></button>
                <button class="cfc-boton cfc-grande" data-accion="prop-no" type="button"><i data-ico="cerrar"></i><span>No era parada</span></button>
                <button class="cfc-enlace" data-accion="prop-otra" type="button" id="prop-otra">Es otra zona</button>
            </div>
        </div>
    </section>

    {{-- Hoja: contar en la parada --}}
    <section class="cfc-hoja cfc-hoja-alta" id="h-parada" hidden role="dialog" aria-label="Parada">
        <div class="cfc-paso">
            <header class="cfc-parada-cab">
                <div><small id="par-estado"></small><h2 id="par-zona"></h2><small id="par-hora"></small></div>
                <div class="cfc-bordo"><b id="par-bordo">0</b><small>a bordo</small></div>
            </header>
            <div class="cfc-sube-baja" role="tablist">
                <button type="button" data-accion="tab-sube" class="cfc-sel" role="tab"><i data-ico="subir"></i> SUBEN</button>
                <button type="button" data-accion="tab-baja" role="tab"><i data-ico="bajar"></i> BAJAN</button>
            </div>
            <div class="cfc-scroll cfc-contadores" id="par-contadores"></div>
            <div class="cfc-correccion" id="par-correccion" hidden>
                <label class="cfc-campo"><span><i data-ico="nota"></i> Motivo de la corrección *</span><input id="par-motivo" maxlength="300" placeholder="Ej.: conté mal los bultos"></label>
            </div>
            <div class="cfc-pie" id="par-pie-abierta">
                <button class="cfc-boton" data-accion="novedad" type="button" aria-label="Novedad" title="Novedad"><i data-ico="alerta"></i><span>Novedad</span></button>
                <button class="cfc-boton" data-accion="cerrar-hoja" type="button" aria-label="Ver el mapa" title="Mapa"><i data-ico="mapa"></i><span>Mapa</span></button>
                <button class="cfc-boton cfc-primario cfc-grande" data-accion="zarpar" type="button"><i data-ico="zarpar"></i><span>Zarpar</span></button>
            </div>
            <div class="cfc-pie" id="par-pie-pasada" hidden>
                <button class="cfc-boton cfc-grande" data-accion="cancelar-correccion" type="button"><i data-ico="cerrar"></i><span>Cancelar</span></button>
                <button class="cfc-boton cfc-primario cfc-grande" data-accion="guardar-correccion" type="button"><i data-ico="guardar"></i><span>Guardar</span></button>
            </div>
        </div>
    </section>

    {{-- Hoja: parada a mano / elegir zona --}}
    <section class="cfc-hoja" id="h-manual" hidden role="dialog" aria-label="Parada">
        <div class="cfc-paso">
            <div class="cfc-scroll">
                <h2 class="cfc-titulo" id="man-titulo"><i data-ico="ancla"></i> ¿Dónde paraste?</h2>
                <p class="cfc-sub" id="man-sub">Las zonas más cercanas primero.</p>
                <div class="cfc-lista-zonas" id="man-zonas"></div>
                <label class="cfc-campo" id="man-sitio-campo"><span><i data-ico="pin"></i> Sitio sin zona</span>
                    <input id="man-sitio" maxlength="120" placeholder="Nombre del sitio"></label>
                <button class="cfc-boton" data-accion="man-sitio" type="button"><i data-ico="ok"></i><span>Parada en este sitio</span></button>
            </div>
            <div class="cfc-pie"><button class="cfc-boton cfc-grande" data-accion="cerrar-hoja" type="button"><i data-ico="cerrar"></i><span>Cancelar</span></button></div>
        </div>
    </section>

    {{-- Hoja: novedad --}}
    <section class="cfc-hoja cfc-hoja-alta" id="h-novedad" hidden role="dialog" aria-label="Novedad">
        <form id="f-novedad" class="cfc-paso" autocomplete="off" novalidate>
            <div class="cfc-scroll">
                <h2 class="cfc-titulo"><i data-ico="alerta"></i> Novedad</h2>
                <fieldset class="cfc-campo"><legend>¿Qué pasó? *</legend><div class="cfc-opciones" id="o-nov-tipo"></div></fieldset>
                <fieldset class="cfc-campo"><legend>¿Qué tan grave?</legend><div class="cfc-opciones cfc-opciones-3" id="o-nov-grav"></div></fieldset>
                <label class="cfc-campo"><span><i data-ico="nota"></i> Cuéntalo corto</span><textarea name="descripcion" rows="2" maxlength="500"></textarea></label>
                <div class="cfc-campo"><span><i data-ico="camara"></i> Foto</span>
                    <label class="cfc-foto"><input type="file" accept="image/*" capture="environment" id="i-foto-nov" hidden><img id="nov-foto-prev" alt="" hidden><span id="nov-foto-txt"><i data-ico="camara"></i> Tomar foto</span></label></div>
                <p class="cfc-nota cfc-alerta" id="nov-msg" hidden></p>
            </div>
            <div class="cfc-pie">
                <button class="cfc-boton cfc-grande" data-accion="cerrar-hoja" type="button"><i data-ico="cerrar"></i><span>Cancelar</span></button>
                <button class="cfc-boton cfc-primario cfc-grande" type="submit"><i data-ico="guardar"></i><span>Guardar</span></button>
            </div>
        </form>
    </section>

    {{-- Hoja: la jornada (línea de tiempo) --}}
    <section class="cfc-hoja cfc-hoja-alta" id="h-jornada" hidden role="dialog" aria-label="Jornada">
        <div class="cfc-paso">
            <div class="cfc-scroll" id="jor-cuerpo"></div>
            <div class="cfc-pie">
                <button class="cfc-boton" data-accion="cerrar-hoja" type="button"><i data-ico="mapa"></i><span>Mapa</span></button>
                <button class="cfc-boton" data-accion="fin-viaje" type="button" id="b-fin-viaje"><i data-ico="bandera"></i><span>Fin del viaje</span></button>
                <button class="cfc-boton cfc-peligro" data-accion="cerrar-jornada" type="button"><i data-ico="candado"></i><span>Cerrar jornada</span></button>
            </div>
        </div>
    </section>

    {{-- Hoja: cerrar jornada --}}
    <section class="cfc-hoja cfc-hoja-alta" id="h-cierre" hidden role="dialog" aria-label="Cerrar jornada">
        <form id="f-cierre" class="cfc-paso" autocomplete="off" novalidate>
            <div class="cfc-scroll">
                <h2 class="cfc-titulo"><i data-ico="candado"></i> Cerrar jornada</h2>
                <div id="cie-resumen"></div>
                <label class="cfc-campo">
                    <span><i data-ico="horometro"></i> Horómetro al llegar *</span>
                    <input name="horometro" type="text" inputmode="decimal" data-decimal autocomplete="off" placeholder="Ej.: 1240,8" required>
                    <small class="cfc-ayuda" id="cie-horo-ayuda"></small>
                </label>
                <div class="cfc-campo">
                    <span><i data-ico="camara"></i> Foto del horómetro *</span>
                    <label class="cfc-foto"><input type="file" accept="image/*" capture="environment" id="i-foto-cierre" hidden><img id="cie-foto-prev" alt="" hidden><span id="cie-foto-txt"><i data-ico="camara"></i> Tomar foto</span></label>
                    <button type="button" class="cfc-enlace" data-accion="sin-foto-cierre">No puedo tomar la foto</button>
                    <input name="sin_foto" class="cfc-input" maxlength="200" placeholder="¿Por qué?" hidden>
                </div>
                <p class="cfc-nota cfc-alerta" id="cie-msg" hidden></p>
            </div>
            <div class="cfc-pie">
                <button class="cfc-boton cfc-grande" data-accion="cerrar-hoja" type="button"><i data-ico="cerrar"></i><span>Volver</span></button>
                <button class="cfc-boton cfc-primario cfc-grande" type="submit"><i data-ico="ok"></i><span>Cerrar</span></button>
            </div>
        </form>
        <div class="cfc-paso cfc-centro" id="cie-listo" hidden>
            <i class="cfc-ico-grande cfc-verde" data-ico="ok"></i>
            <h2 class="cfc-titulo">Jornada cerrada</h2>
            <div id="cie-final"></div>
            <p class="cfc-sub" id="cie-listo-msg"></p>
            <div class="cfc-pie"><button class="cfc-boton cfc-primario cfc-grande" data-accion="cerrar-hoja" type="button"><i data-ico="mapa"></i><span>Volver al mapa</span></button></div>
        </div>
    </section>

    {{-- Hoja: aviso de ubicación durante la jornada (consentimiento de la Fase 2) --}}
    <section class="cfc-hoja" id="h-consent-jornada" hidden role="dialog" aria-label="Ubicación durante la jornada">
        <div class="cfc-paso cfc-centro">
            <i class="cfc-ico-grande" data-ico="gps"></i>
            <h2 class="cfc-titulo">Ubicación durante la jornada</h2>
            <p class="cfc-sub">Mientras la jornada esté abierta la app usa el GPS para detectar las paradas y guardar el recorrido de la lancha. Al cerrar la jornada se apaga. La pantalla se mantiene encendida: lleva el celular cargando si puedes.</p>
            <div class="cfc-pie">
                <button class="cfc-boton cfc-grande" data-accion="cerrar-hoja" type="button"><i data-ico="cerrar"></i><span>No</span></button>
                <button class="cfc-boton cfc-primario cfc-grande" data-accion="consent-jornada" type="button"><i data-ico="ok"></i><span>Acepto</span></button>
            </div>
        </div>
    </section>

    {{-- Hoja: registrar esta zona --}}
    <section class="cfc-hoja" id="h-captura" hidden role="dialog" aria-label="Registrar esta zona">
        <div class="cfc-paso" data-paso="gps">
            <div class="cfc-anillo" id="gps-anillo" style="--p:0">
                <div><b id="gps-seg">30</b><small>segundos</small></div>
            </div>
            <p class="cfc-grande-txt"><i data-ico="quieto"></i> Quédate quieto en el sitio</p>
            <div class="cfc-medidas">
                <div><i data-ico="gps"></i><b id="gps-prec">—</b><small>precisión</small></div>
                <div><i data-ico="lista"></i><b id="gps-n">0</b><small>lecturas</small></div>
            </div>
            <p class="cfc-nota cfc-alerta" id="gps-msg" hidden></p>
            <div class="cfc-pie">
                <button class="cfc-boton cfc-grande" data-accion="cancelar-captura" type="button"><i data-ico="cerrar"></i><span>Cancelar</span></button>
                <button class="cfc-boton cfc-primario cfc-grande" data-accion="gps-listo" type="button" disabled><i data-ico="ok"></i><span>Listo</span></button>
            </div>
        </div>

        <div class="cfc-paso" data-paso="misma" hidden>
            <i class="cfc-ico-grande cfc-ambar" data-ico="pin"></i>
            <h2 class="cfc-titulo">¿Es la misma que <span id="misma-nombre"></span>?</h2>
            <p class="cfc-sub">Está a <b id="misma-dist"></b> de aquí.</p>
            <div class="cfc-pie cfc-pie-col">
                <button class="cfc-boton cfc-primario cfc-grande" data-accion="misma-si" type="button"><i data-ico="ok"></i><span>Sí, es esa</span></button>
                <button class="cfc-boton cfc-grande" data-accion="misma-no" type="button"><i data-ico="pinmas"></i><span>No, es otra</span></button>
            </div>
        </div>

        <form class="cfc-paso" data-paso="ficha" hidden id="f-zona" autocomplete="off" novalidate>
            <div class="cfc-scroll">
                <p class="cfc-prec-ok"><i data-ico="gps"></i> <span id="ficha-prec"></span></p>
                <label class="cfc-campo">
                    <span><i data-ico="pin"></i> Nombre del sitio *</span>
                    <input name="nombre_local" required maxlength="120" placeholder="Como lo llama la gente" enterkeyhint="next">
                </label>
                <label class="cfc-campo">
                    <span><i data-ico="casa"></i> Vereda</span>
                    <input name="vereda" maxlength="120" list="l-veredas" enterkeyhint="done">
                    <datalist id="l-veredas"></datalist>
                </label>
                <fieldset class="cfc-campo">
                    <legend><i data-ico="orilla"></i> Margen</legend>
                    <div class="cfc-opciones" id="o-margen">
                        <button type="button" data-valor="ORIENTAL">Oriental</button>
                        <button type="button" data-valor="OCCIDENTAL">Occidental</button>
                        <button type="button" data-valor="ISLA">Isla</button>
                        <button type="button" data-valor="CABECERA">Cabecera</button>
                    </div>
                </fieldset>
                <div class="cfc-campo">
                    <span><i data-ico="camara"></i> Foto</span>
                    <label class="cfc-foto" id="foto-zona">
                        <input type="file" accept="image/*" capture="environment" id="i-foto" hidden>
                        <img id="foto-prev" alt="" hidden>
                        <span id="foto-txt"><i data-ico="camara"></i> Tomar foto</span>
                    </label>
                </div>
                <label class="cfc-campo">
                    <span><i data-ico="nota"></i> Nota</span>
                    <textarea name="nota" rows="2" maxlength="400"></textarea>
                </label>
                <p class="cfc-nota cfc-alerta" id="ficha-msg" hidden></p>
            </div>
            <div class="cfc-pie">
                <button class="cfc-boton cfc-grande" data-accion="cancelar-captura" type="button"><i data-ico="cerrar"></i><span>Cancelar</span></button>
                <button class="cfc-boton cfc-primario cfc-grande" type="submit"><i data-ico="guardar"></i><span>Guardar</span></button>
            </div>
        </form>

        <div class="cfc-paso cfc-centro" data-paso="listo" hidden>
            <i class="cfc-ico-grande cfc-verde" data-ico="ok"></i>
            <h2 class="cfc-titulo">Guardado en el celular</h2>
            <p class="cfc-sub" id="listo-msg">Se sube solo cuando haya señal.</p>
            <div class="cfc-pie">
                <button class="cfc-boton cfc-primario cfc-grande" data-accion="cerrar-captura" type="button"><i data-ico="mapa"></i><span>Volver al mapa</span></button>
            </div>
        </div>
    </section>

    {{-- Hoja: menú --}}
    <section class="cfc-hoja" id="h-menu" hidden role="dialog" aria-label="Menú">
        <div class="cfc-scroll">
            <div class="cfc-usuario"><i data-ico="usuario"></i><div><b id="m-nombre"></b><small id="m-expira"></small></div></div>

            <button class="cfc-fila" data-accion="subir" type="button"><i data-ico="nube"></i><span><b>Subir ahora</b><small id="m-pend"></small></span></button>
            <button class="cfc-fila" data-accion="registrar" type="button" id="m-registrar"><i data-ico="pinmas"></i><span><b>Registrar esta zona</b><small>30 s de GPS en el sitio</small></span></button>

            <div class="cfc-bloque">
                <h3><i data-ico="barco"></i> Mis jornadas</h3>
                <ul class="cfc-registros" id="m-jornadas"></ul>
            </div>

            <div class="cfc-bloque">
                <h3><i data-ico="lista"></i> Mis registros</h3>
                <ul class="cfc-registros" id="m-registros"></ul>
            </div>

            <div class="cfc-bloque" id="b-teselas">
                <h3><i data-ico="descargar"></i> Mapa satelital sin señal</h3>
                <p class="cfc-nota" id="t-estado"></p>
                <div class="cfc-barra" hidden id="t-barra"><span></span></div>
                <div class="cfc-fila-botones">
                    <button class="cfc-boton cfc-primario" data-accion="descargar-mapa" type="button"><i data-ico="descargar"></i><span>Descargar mapa del embalse</span></button>
                    <button class="cfc-boton" data-accion="cancelar-descarga" type="button" hidden><i data-ico="cerrar"></i><span>Cancelar</span></button>
                    <button class="cfc-boton" data-accion="borrar-mapa" type="button"><i data-ico="borrar"></i><span>Borrar mapa</span></button>
                </div>
            </div>

            <button class="cfc-fila" data-accion="tema" type="button"><i data-ico="luna"></i><span><b>Claro / oscuro</b></span></button>
            <button class="cfc-fila" data-accion="salir" type="button"><i data-ico="salir"></i><span><b>Salir de este celular</b><small>Lo pendiente no se borra</small></span></button>
            <p class="cfc-version">v{{ $version }}</p>
        </div>
        <div class="cfc-pie">
            <button class="cfc-boton cfc-grande" data-accion="cerrar-menu" type="button"><i data-ico="cerrar"></i><span>Cerrar</span></button>
        </div>
    </section>

    <div class="cfc-aviso" id="aviso" hidden></div>
</div>

<script>window.CF_CAMPO = @json($config);</script>
@isset($urls['mapa']['leaflet.js'])<script src="{{ $urls['mapa']['leaflet.js'] }}"></script>@endisset
@isset($urls['mapa']['mapa.js'])<script src="{{ $urls['mapa']['mapa.js'] }}"></script>@endisset
@foreach (['almacen.js', 'cola.js', 'captura.js', 'teselas.js', 'geocerca.js', 'jornada.js', 'app.js'] as $a)
<script src="{{ $urls['propias'][$a] }}"></script>
@endforeach
</body>
</html>
