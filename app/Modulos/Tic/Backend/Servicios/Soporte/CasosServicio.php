<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use App\Models\User;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Eventos\AdjuntosAgregados;
use App\Modulos\Tic\Backend\Eventos\CasoAsignado;
use App\Modulos\Tic\Backend\Eventos\CasoCerrado;
use App\Modulos\Tic\Backend\Eventos\CasoCreado;
use App\Modulos\Tic\Backend\Eventos\CasoEstadoCambiado;
use App\Modulos\Tic\Backend\Eventos\CasoReabierto;
use App\Modulos\Tic\Backend\Eventos\CasoResuelto;
use App\Modulos\Tic\Backend\Eventos\ComentarioAgregado;
use App\Modulos\Tic\Backend\Modelos\Adjunto;
use App\Modulos\Tic\Backend\Modelos\Nota;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\CostoCasoServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\LimitesSlaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mesa de ayuda de la Plataforma TI (frente A, §3.2): crear, editar, tomar, comentar, adjuntar, cerrar, reabrir y
 * calificar casos con las reglas de saveCaso_ (gs:611-733), solicitanteActualiza_ (gs:742-774), tomarCaso_
 * (gs:1103-1115), api_addComentario (gs:789-818), api_adjuntar (gs:2195-2225) y elegirTecnico_ (gs:4997-5020).
 * SLA y costos con el motor (LimitesSlaServicio, CostoCasoServicio). Los errores se lanzan como ValidationException
 * con los textos del original. Los avisos se dejan como eventos de dominio (Backend/Eventos) para la fase 3.
 */
class CasosServicio
{
    protected array $cfg;

    protected CalendarioLaboralServicio $cal;

    protected LimitesSlaServicio $lim;

    protected CostoCasoServicio $costo;

    protected PlataformaTiPermisos $perm;

    protected DateTimeImmutable $ahora;

    /** Columnas que crear() acepta en $extra (las fija otro módulo, no el formulario). */
    public const CAMPOS_EXTRA = ['TERC_ID', 'TISO_DATOS', 'TISO_TIPO', 'USER_ID', 'TISO_SOLICITANTENOMBRE', 'TISO_SOLICITANTECORREO', 'TISO_VENCESOLUCION'];

    /** Eventos pendientes de disparar cuando se confirme la transacción. */
    protected array $eventos = [];

    public function __construct(protected ?User $actor = null, ?array $cfg = null, ?DateTimeImmutable $ahora = null)
    {
        $this->actor ??= auth()->user();
        $this->cfg = $cfg ?? ConfiguracionTiServicio::todo();
        $y = (int) date('Y');
        $this->cal = new CalendarioLaboralServicio($this->cfg, ConfiguracionTiServicio::festivos([$y - 1, $y, $y + 1], $this->cfg));
        $this->lim = new LimitesSlaServicio($this->cal, $this->cfg);
        $this->costo = new CostoCasoServicio($this->cal, $this->cfg);
        $this->perm = new PlataformaTiPermisos($this->actor);
        $a = $ahora ?? Fecha::ahora();
        $this->ahora = $a->setTime((int) $a->format('G'), (int) $a->format('i'), (int) $a->format('s')); // sin microsegundos
    }

    public function calendario(): CalendarioLaboralServicio
    {
        return $this->cal;
    }

    public function permisos(): PlataformaTiPermisos
    {
        return $this->perm;
    }

    /* ================================================================ permisos */

    public function esEquipo(): bool
    {
        return $this->perm->esEquipo();
    }

    public function esAdmin(): bool
    {
        return $this->perm->esAdmin();
    }

    public function esGerencia(): bool
    {
        return $this->perm->tiene('tic-gerencia');
    }

    /** ¿El usuario es quien pidió el caso? Por usuario o por correo (los importados y los externos quedan por correo). */
    public function esSolicitanteDe(Solicitud $s): bool
    {
        if (! $this->actor) {
            return false;
        }
        if ($s->USER_ID && (int) $s->USER_ID === (int) $this->actor->id) {
            return true;
        }
        $c = mb_strtolower(trim((string) $s->TISO_SOLICITANTECORREO));

        return $c !== '' && $c === mb_strtolower(trim((string) $this->actor->email));
    }

    public function puedeVer(Solicitud $s): bool
    {
        return $this->esEquipo() || $this->esGerencia() || $this->esSolicitanteDe($s) || $this->veGestionUsuarios($s);
    }

    /** Gestión Humana (gh-solicitudes-ti-crear) ve, en solo lectura, todos los casos de gestión de usuarios, no solo los que pidió. */
    protected function veGestionUsuarios(Solicitud $s): bool
    {
        return MesaCatalogo::esGestionUsuarios($s->TISO_LINEA) && $this->perm->tiene('gh-solicitudes-ti-crear');
    }

    /** Rol con el que la persona actúa sobre el caso: Admin, Equipo, Gerencia (solo lectura) o Solicitante. */
    public function rolEn(?Solicitud $s = null): string
    {
        if ($this->esAdmin()) {
            return 'Admin';
        }
        if ($this->esEquipo()) {
            return 'Equipo';
        }
        if ($s && $this->esSolicitanteDe($s)) {
            return 'Solicitante';
        }

        return $this->esGerencia() ? 'Gerencia' : 'Solicitante';
    }

    /* ================================================================ crear */

    /**
     * Registra un caso. Claves de $d: empresa, linea, asunto, descripcion, prioridad (Crítica/Alta/Media/Baja) y, solo el
     * equipo: responsable (users.id), solicitante_nombre, solicitante_correo, reincidente, relacionado, cliente, negocio,
     * tipo, inicio, caida_desde, caida_hasta; solo Admin: cierre. equipo = código del equipo (QR), origen = 'qr'.
     *
     * $extra son columnas que fija otro módulo y nunca llegan del formulario (solo las de CAMPOS_EXTRA): Gestión Humana
     * manda TERC_ID, TISO_DATOS, TISO_TIPO, el solicitante y TISO_VENCESOLUCION (fecha de ingreso o retiro; se toma la
     * más tardía entre esa y el límite del SLA).
     *
     * @param  UploadedFile[]  $archivos
     */
    public function crear(array $d, array $archivos = [], array $extra = []): Solicitud
    {
        $esSol = ! $this->esEquipo();
        if (! $this->actor || ! $this->perm->tiene('tic-solicitar') && ! $this->esEquipo()) {
            $this->falla('No tienes permiso para esta acción.');
        }
        $empresa = trim((string) ($d['empresa'] ?? ''));
        $linea = trim((string) ($d['linea'] ?? ''));
        if (! in_array($empresa, MesaCatalogo::empresasDe($linea), true)) {
            $this->falla('Selecciona una compañía válida.', 'empresa');
        }
        if (! in_array($linea, MesaCatalogo::lineasSoporte(), true)) {
            $this->falla('Selecciona la línea de soporte.', 'linea');
        }
        $asunto = trim(mb_substr((string) ($d['asunto'] ?? ''), 0, 300));
        if ($asunto === '') {
            $this->falla('Escribe el asunto del caso.', 'asunto');
        }
        $prio = isset(MesaCatalogo::PRIORIDADES[$d['prioridad'] ?? '']) ? $d['prioridad'] : 'Media';
        if ($esSol && $prio === 'Crítica') {
            $prio = 'Alta';
        }
        $this->validarArchivos($archivos, 0);

        $ahora = $this->ahora;
        $ini = $esSol ? null : $this->fecha($d['inicio'] ?? null, 'inicio', 'inicio');
        $fin = $esSol || ! $this->esAdmin() ? null : $this->fecha($d['cierre'] ?? null, 'cierre', 'cierre');
        if ($ini && $ini > $ahora) {
            $ini = $ahora;
        }
        $creado = LimitesSlaServicio::baseAlCrear($ini, $ahora);
        if ($fin && $fin < $creado) {
            $this->falla('La fecha de cierre no puede ser anterior al inicio.', 'cierre');
        }
        $l = $this->lim->limites($prio, $creado);

        $s = new Solicitud;
        $s->TISO_FECHACREADO = MesaCatalogo::db($creado);
        $s->TISO_ORIGEN = $esSol ? (($d['origen'] ?? '') === 'qr' ? 'correo-qr' : 'formulario') : 'manual';
        $s->TISO_EMPRESA = $empresa;
        $s->EMPL_ID = ConfiguracionTiServicio::emplId($empresa);
        $s->TISO_LINEA = $linea;
        $s->TISO_TITULO = $asunto;
        $s->TISO_DESCRIPCION = trim((string) ($d['descripcion'] ?? '')) ?: null;
        $s->TISO_PRIORIDAD = MesaCatalogo::codigoPrioridad($prio);
        $s->TISO_ESTADO = 'nueva';
        $s->TISO_VENCERESPUESTA = MesaCatalogo::db($l['respuesta']);
        $s->TISO_VENCESOLUCION = MesaCatalogo::db($l['resolucion']);
        $s->TISO_REINCIDENTE = ! $esSol && filter_var($d['reincidente'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $s->TISO_REAPERTURAS = 0;
        $s->ACFI_ID = $this->equipoId($d['equipo'] ?? null);
        if ($esSol) {
            $s->USER_ID = $this->actor->id;
            $s->TISO_SOLICITANTENOMBRE = mb_substr((string) $this->actor->name, 0, 150);
            $s->TISO_SOLICITANTECORREO = mb_strtolower((string) $this->actor->email);
        } else {
            // El formulario ya no pide el solicitante: si el equipo no lo indica (solo la importación y Gestión Humana
            // lo mandan), el solicitante es quien registra el caso.
            if (trim((string) ($d['solicitante_correo'] ?? '')) === '' && trim((string) ($d['solicitante_nombre'] ?? '')) === '') {
                $s->USER_ID = $this->actor->id;
                $s->TISO_SOLICITANTENOMBRE = mb_substr((string) $this->actor->name, 0, 150);
                $s->TISO_SOLICITANTECORREO = mb_strtolower((string) $this->actor->email) ?: null;
            } else {
                $this->solicitanteDesde($s, $d);
            }
            $s->TISO_RELACIONADO = $this->relacionadoId($d['relacionado'] ?? null);
            foreach (['cliente' => 'TISO_CLIENTE', 'negocio' => 'TISO_NEGOCIO', 'tipo' => 'TISO_TIPO'] as $k => $col) {
                $s->{$col} = trim(mb_substr((string) ($d[$k] ?? ''), 0, 100)) ?: null;
            }
            $s->TISO_FECHAINICIO = MesaCatalogo::db($ini);
            $this->caida($s, $d);
        }
        foreach (array_intersect_key($extra, array_flip(self::CAMPOS_EXTRA)) as $col => $v) {
            if ($col === 'TISO_VENCESOLUCION') {
                $v = $v instanceof DateTimeImmutable ? $v : $this->fecha($v, 'límite de solución', 'vence');
                if ($v && $v > $l['resolucion']) {
                    $s->TISO_VENCESOLUCION = MesaCatalogo::db($v);
                }

                continue;
            }
            $s->{$col} = $v;
        }

        $responsable = $esSol ? null : $this->responsableValido($d['responsable'] ?? null);
        if ($responsable) {
            $s->TISO_ASIGNADO = $responsable;
            $s->TISO_FECHAASIGNADO = MesaCatalogo::db($creado);
            $s->TISO_ESTADO = 'asignada';
            $s->TISO_FECHAPRIMERARESPUESTA = MesaCatalogo::db($ini ?? $ahora);
        }
        if ($fin) {
            $s->TISO_ESTADO = 'cerrada';
            $s->TISO_FECHARESOLUCION = MesaCatalogo::db($fin);
            $s->TISO_FECHACIERRE = MesaCatalogo::db($fin);
            $s->TISO_FECHAPRIMERARESPUESTA ??= MesaCatalogo::db($ini ?? $fin);
            $this->aplicarCosto($s);
        }
        $auto = null;
        if (! $responsable && ! $fin) {
            $el = $this->elegirTecnico($prio, $linea);
            if ($el) {
                $s->TISO_ASIGNADO = $el['id'];
                $s->TISO_FECHAASIGNADO = MesaCatalogo::db($ahora);
                $s->TISO_ESTADO = 'asignada';
                $s->TISO_FECHAPRIMERARESPUESTA = MesaCatalogo::db($ahora);
                $auto = $el['motivo'];
            }
        }

        DB::transaction(function () use ($s, $auto, $archivos) {
            $s->save();
            if ($auto) {
                $this->nota($s, 'Asignación automática a '.EquipoTiServicio::nombre($s->TISO_ASIGNADO).' ('.$auto.').', 'sistema', 'asignacion-auto', 'Sistema', null);
            }
            if ($archivos) {
                $this->guardarArchivos($s, $archivos);
            }
        });
        $this->eventos[] = new CasoCreado($s, $this->actor->id, $auto);
        if ($s->TISO_ASIGNADO && ! $fin) {
            $this->eventos[] = new CasoAsignado($s, $this->actor->id, $auto);
        }
        $this->disparar();

        return $s;
    }

    /* ================================================================ editar (equipo) */

    /**
     * Edición del equipo (saveCaso_ gs:664-732). Solo cambia las claves presentes en $d: empresa, linea, asunto,
     * descripcion, solicitante_nombre, solicitante_correo, relacionado, cliente, negocio, tipo, reincidente, prioridad,
     * responsable ('' = sin responsable; 'actual' = dejar el que está), estado, inicio, caida_desde, caida_hasta y
     * (solo Admin) cierre.
     */
    public function actualizar(Solicitud $s, array $d): Solicitud
    {
        if (! $this->esEquipo()) {
            $this->falla('No tienes permiso para esta acción.');
        }
        $ahora = $this->ahora;
        $antesResp = $s->TISO_ASIGNADO ? 'u'.$s->TISO_ASIGNADO : (string) $s->TISO_RESPONSABLECORREO;
        $antesEstado = MesaCatalogo::estado($s->TISO_ESTADO);
        $antesPrio = MesaCatalogo::prioridad($s->TISO_PRIORIDAD);

        if (array_key_exists('empresa', $d)) {
            $s->TISO_EMPRESA = trim((string) $d['empresa']);
            $s->EMPL_ID = ConfiguracionTiServicio::emplId($s->TISO_EMPRESA);
        }
        if (array_key_exists('linea', $d)) {
            $s->TISO_LINEA = trim((string) $d['linea']);
        }
        if (array_key_exists('asunto', $d)) {
            $s->TISO_TITULO = trim(mb_substr((string) $d['asunto'], 0, 300));
            if ($s->TISO_TITULO === '') {
                $this->falla('Escribe el asunto del caso.', 'asunto');
            }
        }
        if (array_key_exists('descripcion', $d)) {
            $s->TISO_DESCRIPCION = trim((string) $d['descripcion']) ?: null;
        }
        if (array_key_exists('solicitante_nombre', $d) || array_key_exists('solicitante_correo', $d)) {
            $this->solicitanteDesde($s, $d + ['solicitante_nombre' => $s->TISO_SOLICITANTENOMBRE, 'solicitante_correo' => $s->TISO_SOLICITANTECORREO]);
        }
        if (array_key_exists('relacionado', $d)) {
            $s->TISO_RELACIONADO = $this->relacionadoId($d['relacionado'], $s->TISO_ID);
        }
        foreach (['cliente' => 'TISO_CLIENTE', 'negocio' => 'TISO_NEGOCIO', 'tipo' => 'TISO_TIPO'] as $k => $col) {
            if (array_key_exists($k, $d)) {
                $s->{$col} = trim(mb_substr((string) $d[$k], 0, 100)) ?: null;
            }
        }
        if (array_key_exists('reincidente', $d)) {
            $s->TISO_REINCIDENTE = filter_var($d['reincidente'], FILTER_VALIDATE_BOOLEAN);
        }
        if (! in_array($s->TISO_EMPRESA, MesaCatalogo::empresasDe($s->TISO_LINEA), true)) {
            $this->falla('Selecciona una compañía válida.', 'empresa');
        }
        if (! in_array($s->TISO_LINEA, MesaCatalogo::lineasSoporte(), true)) {
            $this->falla('Selecciona la línea de soporte.', 'linea');
        }

        if (isset(MesaCatalogo::PRIORIDADES[$d['prioridad'] ?? ''])) {
            $s->TISO_PRIORIDAD = MesaCatalogo::codigoPrioridad($d['prioridad']);
        }
        if (array_key_exists('responsable', $d) && $d['responsable'] !== 'actual') {
            $r = $this->responsableValido($d['responsable']);
            $s->TISO_ASIGNADO = $r;
            $s->TISO_RESPONSABLECORREO = null;
        }
        $nuevoEstado = $d['estado'] ?? null;
        if (! $this->esAdmin() && $nuevoEstado === 'Cerrado' && $antesEstado !== 'Cerrado') {
            $this->falla('El cierre lo confirma quien pidió el caso o un administrador. Marca el caso como Resuelto.', 'estado');
        }
        if ($nuevoEstado && MesaCatalogo::codigoEstado($nuevoEstado)) {
            $s->TISO_ESTADO = MesaCatalogo::codigoEstado($nuevoEstado);
        }
        if (array_key_exists('inicio', $d)) {
            $s->TISO_FECHAINICIO = MesaCatalogo::db($this->fecha($d['inicio'], 'inicio', 'inicio'));
        }
        // El inicio de la atención ya no se escribe: arranca solo cuando el caso pasa a En proceso (al tomarlo o responder).
        // Si se resuelve sin pasar por ahí se deja vacío: las horas se cuentan desde la asignación, como siempre.
        if (! $s->TISO_FECHAINICIO && $s->TISO_ESTADO === 'en_curso') {
            $s->TISO_FECHAINICIO = MesaCatalogo::db($ahora);
        }
        $this->caida($s, $d, true);

        $resp = $s->TISO_ASIGNADO ? 'u'.$s->TISO_ASIGNADO : (string) $s->TISO_RESPONSABLECORREO;
        if ($resp !== '' && $resp !== $antesResp) {
            $s->TISO_FECHAASIGNADO = MesaCatalogo::db($ahora);
            if ($s->TISO_ESTADO === 'nueva') {
                $s->TISO_ESTADO = 'asignada';
            }
        }
        if ($resp === '' && $antesResp !== '' && $s->TISO_ESTADO === 'asignada') {
            $s->TISO_ESTADO = 'nueva';
        }
        if ($s->TISO_ESTADO !== 'nueva' && ! $s->TISO_FECHAPRIMERARESPUESTA) {
            $s->TISO_FECHAPRIMERARESPUESTA = $s->TISO_FECHAINICIO ?: MesaCatalogo::db($ahora);
        }

        $cierra = in_array($s->TISO_ESTADO, ['resuelta', 'cerrada'], true);
        $cierreManual = $this->esAdmin() && ($d['cierre'] ?? '') !== '' ? $this->fecha($d['cierre'], 'cierre', 'cierre') : null;
        if ($cierra) {
            if ($cierreManual) {
                $s->TISO_FECHARESOLUCION = MesaCatalogo::db($cierreManual);
            } elseif (! $s->TISO_FECHARESOLUCION) {
                $s->TISO_FECHARESOLUCION = MesaCatalogo::db($ahora);
            }
            $base = MesaCatalogo::f($s->TISO_FECHAINICIO) ?? MesaCatalogo::f($s->TISO_FECHACREADO);
            if ($base && MesaCatalogo::f($s->TISO_FECHARESOLUCION) < $base) {
                $this->falla('La fecha de cierre no puede ser anterior al inicio.', 'cierre');
            }
            $s->TISO_FECHAPRIMERARESPUESTA ??= $s->TISO_FECHAINICIO ?: $s->TISO_FECHARESOLUCION;
        }
        if (! $cierra && $s->TISO_FECHARESOLUCION) {
            // reapertura por el equipo: se reinicia el reloj de solución y sus alertas (gs:704-708)
            $s->TISO_FECHARESOLUCION = null;
            $s->TISO_FECHACIERRE = null;
            $s->TISO_ALERTASLA = null;
            $s->TISO_ALERTAPREVSLA = null;
            $s->TISO_VENCESOLUCION = MesaCatalogo::db($this->lim->limites(MesaCatalogo::prioridad($s->TISO_PRIORIDAD), $ahora)['resolucion']);
        }
        if ($s->TISO_ESTADO === 'cerrada' && $antesEstado !== 'Cerrado' && ! $s->TISO_FECHACIERRE) {
            $s->TISO_FECHACIERRE = MesaCatalogo::db($ahora);
        }
        if ($s->TISO_ESTADO !== 'cerrada') {
            $s->TISO_FECHACIERRE = null;
        }
        $this->aplicarCosto($s);

        $prio = MesaCatalogo::prioridad($s->TISO_PRIORIDAD);
        if ($prio !== $antesPrio) {
            $l = $this->lim->limites($prio, MesaCatalogo::f($s->TISO_FECHACREADO) ?? $ahora);
            $s->TISO_VENCERESPUESTA = MesaCatalogo::db($l['respuesta']);
            $s->TISO_VENCESOLUCION = MesaCatalogo::db($l['resolucion']);
            $s->TISO_ALERTARESP = $s->TISO_ALERTASLA = $s->TISO_ALERTAPREVRESP = $s->TISO_ALERTAPREVSLA = null;
        }
        $s->TISO_FECHAMODIFICADO = MesaCatalogo::db($ahora);
        $s->save();

        $despues = MesaCatalogo::estado($s->TISO_ESTADO);
        $asigno = $resp !== '' && $resp !== $antesResp;
        if ($asigno) {
            $this->eventos[] = new CasoAsignado($s, $this->actor->id);
        }
        if ($despues !== $antesEstado) {
            if ($despues === 'Resuelto') {
                $this->eventos[] = new CasoResuelto($s, $this->actor->id);
            } elseif ($despues === 'Cerrado') {
                $this->eventos[] = $antesEstado === 'Resuelto' ? new CasoCerrado($s, $this->actor->id, (string) $this->actor->name) : new CasoResuelto($s, $this->actor->id, true);
            } elseif (! ($asigno && in_array($despues, ['Asignado', 'En proceso'], true) && in_array($antesEstado, ['Nuevo', 'Asignado'], true))) {
                // (al tomarlo o asignarlo basta el aviso de asignación: no se manda además el de cambio de estado)
                $this->eventos[] = new CasoEstadoCambiado($s, $antesEstado, $despues, $this->actor->id);
            }
        }
        $this->disparar();

        return $s;
    }

    /** El técnico toma un caso sin responsable (tomarCaso_ gs:1103-1115). Con bloqueo de la fila: si dos lo toman a la vez, solo uno se lo queda. */
    public function tomar(Solicitud $s): Solicitud
    {
        if (! $this->esEquipo()) {
            $this->falla('No tienes permiso para tomar casos.');
        }

        return DB::transaction(function () use ($s) {
            $x = Solicitud::query()->whereKey($s->TISO_ID)->lockForUpdate()->firstOrFail();
            $cod = $x->codigo;
            if (in_array($x->TISO_ESTADO, ['resuelta', 'cerrada'], true)) {
                $this->falla('El caso '.$cod.' ya está '.mb_strtolower(MesaCatalogo::estado($x->TISO_ESTADO)).'.');
            }
            if ((int) $x->TISO_ASIGNADO === (int) $this->actor->id) {
                $this->falla('El caso '.$cod.' ya está a tu cargo.');
            }
            if ($x->TISO_ASIGNADO || $x->TISO_RESPONSABLECORREO) {
                $f = MesaCatalogo::f($x->TISO_FECHAASIGNADO);
                $this->falla('El caso '.$cod.' ya lo tomó '.EquipoTiServicio::nombre($x->TISO_ASIGNADO, $x->TISO_RESPONSABLECORREO).($f ? ' ('.$f->format('d/m/Y H:i').')' : '').'. Si hace falta cambiarlo, reasígnalo desde la plataforma.');
            }

            // Tomarlo es empezar a atenderlo: queda En proceso y arranca el inicio de la atención.
            return $this->actualizar($x, ['responsable' => $this->actor->id, 'estado' => 'En proceso']);
        });
    }

    /* ================================================================ solicitante */

    /**
     * Confirmar el cierre, con calificación opcional (1 a 5). Además del caso Resuelto, quien pidió el soporte puede decir
     * «Ya quedó» en un caso todavía abierto (se le arregló solo o ya le respondieron): queda resuelto y cerrado en un clic.
     */
    public function cerrarPorSolicitante(Solicitud $s, mixed $calificacion = null, ?string $comentario = null): Solicitud
    {
        $this->soloSolicitante($s);
        $cal = $this->calificacion($calificacion);
        if ($s->TISO_ESTADO !== 'resuelta' && ! $s->abierta) {
            $this->falla('El caso '.$s->codigo.' ya está cerrado.');
        }
        if ($s->abierta && $s->TISO_LINEA === PlataformaTiCatalogo::LINEA_USUARIOS) {
            $this->falla('Las solicitudes de usuario las completa el equipo de TI: espera a que la marquen resuelta.');
        }
        if ($s->abierta) {
            $s->TISO_FECHARESOLUCION = MesaCatalogo::db($this->ahora);
            $s->TISO_FECHAPRIMERARESPUESTA ??= $s->TISO_FECHARESOLUCION;
            $this->nota($s, 'El solicitante indicó que ya quedó solucionado y cerró el caso.', 'sistema', null, (string) $this->actor->name, $this->actor->id);
            $this->aplicarCosto($s);
        }
        $s->TISO_ESTADO = 'cerrada';
        $s->TISO_FECHACIERRE = MesaCatalogo::db($this->ahora);
        if ($cal && ! $s->TISO_CALIFICACION) {
            $s->TISO_CALIFICACION = $cal;
            $s->TISO_COMENTARIOCALIFICACION = $comentario ? mb_substr(trim($comentario), 0, 500) : null;
        }
        $s->TISO_FECHAMODIFICADO = MesaCatalogo::db($this->ahora);
        $s->save();
        $this->eventos[] = new CasoCerrado($s, $this->actor->id, (string) $this->actor->name);
        $this->disparar();

        return $s;
    }

    /**
     * Cierre automático (lo corre tic:cerrar-resueltos cada día): los casos Resueltos que el solicitante no confirmó ni
     * reabrió en «cierre_auto_dias» días (configuración de la mesa; 0 = nunca) quedan Cerrados. Devuelve cuántos cerró.
     */
    public function cerrarSinConfirmar(): int
    {
        $dias = (int) ConfiguracionTiServicio::get('cierre_auto_dias', 10);
        if ($dias <= 0) {
            return 0;
        }
        $limite = MesaCatalogo::db($this->ahora->modify('-'.$dias.' days'));
        $n = 0;
        Solicitud::query()->where('TISO_ESTADO', 'resuelta')->whereNotNull('TISO_FECHARESOLUCION')->where('TISO_FECHARESOLUCION', '<=', $limite)
            ->orderBy('TISO_ID')->each(function (Solicitud $s) use ($dias, &$n) {
                DB::transaction(function () use ($s, $dias) {
                    $s->TISO_ESTADO = 'cerrada';
                    $s->TISO_FECHACIERRE = MesaCatalogo::db($this->ahora);
                    $s->TISO_FECHAMODIFICADO = MesaCatalogo::db($this->ahora);
                    $s->save();
                    $this->nota($s, 'Cierre automático: el solicitante no confirmó en '.$dias.' días.', 'sistema', 'cierre-auto', 'OpForce', null);
                });
                $this->eventos[] = new CasoCerrado($s, null, 'cierre automático');
                $n++;
            });
        $this->disparar();

        return $n;
    }

    /** «No quedó resuelto»: vuelve a En proceso, reinicia el reloj de solución y suma una reapertura (gs:756-771). */
    public function reabrir(Solicitud $s, ?string $motivo): Solicitud
    {
        $this->soloSolicitante($s);
        if ($s->TISO_ESTADO !== 'resuelta') {
            $this->falla('Solo puedes cerrar o reabrir un caso que esté en estado Resuelto.');
        }
        $motivo = trim(mb_substr((string) $motivo, 0, 1000));
        if ($motivo === '') {
            $this->falla('Cuéntanos por qué el caso no quedó resuelto.', 'motivo');
        }
        $s->TISO_ESTADO = 'en_curso';
        $s->TISO_FECHARESOLUCION = null;
        $s->TISO_FECHACIERRE = null;
        $s->TISO_ALERTASLA = null;
        $s->TISO_ALERTAPREVSLA = null;
        $s->TISO_REAPERTURAS = (int) $s->TISO_REAPERTURAS + 1;
        $s->TISO_VENCESOLUCION = MesaCatalogo::db($this->lim->limites(MesaCatalogo::prioridad($s->TISO_PRIORIDAD), $this->ahora)['resolucion']);
        $this->aplicarCosto($s);
        $s->TISO_FECHAMODIFICADO = MesaCatalogo::db($this->ahora);
        DB::transaction(function () use ($s, $motivo) {
            $s->save();
            $this->nota($s, 'Reabierto: '.$motivo, 'comentario', 'reapertura', (string) $this->actor->name, $this->actor->id);
        });
        $veces = Nota::query()->where('TISO_ID', $s->TISO_ID)->where('TISN_EVENTO', 'reapertura')->count();
        $this->eventos[] = new CasoReabierto($s, $motivo, max(1, $veces), $this->actor->id);
        $this->disparar();

        return $s;
    }

    /** Calificar un caso Resuelto o Cerrado (una sola vez). */
    public function calificar(Solicitud $s, mixed $calificacion, ?string $comentario = null): Solicitud
    {
        $this->soloSolicitante($s);
        $cal = $this->calificacion($calificacion);
        if (! $cal) {
            $this->falla('La calificación va de 1 a 5.', 'calificacion');
        }
        if (! in_array($s->TISO_ESTADO, ['resuelta', 'cerrada'], true)) {
            $this->falla('Puedes calificar el caso cuando ya esté resuelto.');
        }
        if ((int) $s->TISO_CALIFICACION > 0) {
            $this->falla('Ya calificaste este caso. ¡Gracias!');
        }
        $s->TISO_CALIFICACION = $cal;
        $s->TISO_COMENTARIOCALIFICACION = $comentario ? mb_substr(trim($comentario), 0, 500) : null;
        $s->TISO_FECHAMODIFICADO = MesaCatalogo::db($this->ahora);
        $s->save();

        return $s;
    }

    /* ================================================================ comentarios y adjuntos */

    /** Comentario público o nota interna (api_addComentario gs:789-818). El primer comentario del equipo fija la primera respuesta. */
    /**
     * Responder solo mueve el caso, sin llenar nada más:
     *  · respuesta pública del equipo en un caso Nuevo / Asignado / En espera → En proceso (arranca el inicio de la atención
     *    y, si no tenía responsable, queda a cargo de quien respondió);
     *  · $resolver: «Responder y marcar resuelto» → la respuesta queda como la solución y el caso pasa a Resuelto
     *    (el solicitante confirma o reabre; si no contesta, se cierra solo a los días configurados);
     *  · respuesta del solicitante en un caso En espera → vuelve a En proceso.
     */
    public function comentar(Solicitud $s, ?string $texto, bool $publico = true, bool $resolver = false): Nota
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            $this->falla('Escribe el comentario.', 'texto');
        }
        $equipo = $this->esEquipo();
        $sol = ! $equipo && $this->esSolicitanteDe($s);
        if (! $equipo && ! $sol) {
            $this->falla($this->esGerencia() ? 'Tu rol es de solo lectura.' : 'No tienes permiso para comentar este caso.');
        }
        $publico = $sol ? true : $publico;
        $resolver = $resolver && $equipo && $s->abierta;
        $antes = MesaCatalogo::estado($s->TISO_ESTADO);
        $nota = DB::transaction(function () use ($s, $texto, $publico, $equipo, $sol, $resolver) {
            $n = $this->nota($s, mb_substr($texto, 0, 10000), ($publico || $resolver) ? 'comentario' : 'interna', $resolver ? 'solucion' : null, (string) $this->actor->name, $this->actor->id);
            if ($equipo && ! $s->TISO_FECHAPRIMERARESPUESTA) {
                $s->TISO_FECHAPRIMERARESPUESTA = MesaCatalogo::db($this->ahora);
            }
            if ($equipo && $publico && in_array($s->TISO_ESTADO, ['nueva', 'asignada', 'en_espera'], true)) {
                $s->TISO_ESTADO = 'en_curso';
                if (! $s->TISO_ASIGNADO && ! $s->TISO_RESPONSABLECORREO) {
                    $s->TISO_ASIGNADO = $this->actor->id;
                    $s->TISO_FECHAASIGNADO = MesaCatalogo::db($this->ahora);
                }
            } elseif ($sol && $s->TISO_ESTADO === 'en_espera') {
                $s->TISO_ESTADO = 'en_curso';
            }
            if (! $s->TISO_FECHAINICIO && $s->TISO_ESTADO === 'en_curso') {
                $s->TISO_FECHAINICIO = MesaCatalogo::db($this->ahora);
            }
            $s->TISO_FECHAMODIFICADO = MesaCatalogo::db($this->ahora);
            $s->save();

            return $n;
        });
        $despues = MesaCatalogo::estado($s->TISO_ESTADO);
        if ($despues !== $antes) {
            $this->nota($s, $antes.' → '.$despues.' ('.($sol ? 'respondió el solicitante' : 'respondió '.$this->actor->name).')', 'estado', null, (string) $this->actor->name, $this->actor->id);
        }
        if ($resolver) {
            // El aviso de «resuelto» lleva la respuesta como solución: no se manda además el de comentario.
            $this->disparar();
            $this->actualizar($s->fresh(), ['estado' => 'Resuelto']);

            return $nota;
        }
        $this->eventos[] = new ComentarioAgregado($s, $nota, $this->actor->id, $sol);
        $this->disparar();

        return $nota;
    }

    /** @param UploadedFile[] $archivos */
    public function adjuntar(Solicitud $s, array $archivos): array
    {
        $sol = $this->esSolicitanteDe($s);
        if (! $this->esEquipo() && ! $sol) {
            $this->falla($this->esGerencia() ? 'Tu rol es de solo lectura.' : 'No tienes permiso para adjuntar en este caso.');
        }
        $existentes = Adjunto::query()->where('TISO_ID', $s->TISO_ID)->count();
        $this->validarArchivos($archivos, $existentes, true);
        $nombres = DB::transaction(function () use ($s, $archivos) {
            $n = $this->guardarArchivos($s, $archivos);
            $s->TISO_FECHAMODIFICADO = MesaCatalogo::db($this->ahora);
            $s->save();

            return $n;
        });
        $this->eventos[] = new AdjuntosAgregados($s, $nombres, $this->actor->id, $sol && ! $this->esEquipo());
        $this->disparar();

        return $nombres;
    }

    /** Admin: elimina (borrado lógico) el caso y sus comentarios. */
    public function eliminar(Solicitud $s): void
    {
        if (! $this->esAdmin()) {
            $this->falla('No tienes permiso para esta acción.');
        }
        DB::transaction(function () use ($s) {
            foreach (Nota::query()->where('TISO_ID', $s->TISO_ID)->get() as $n) {
                $n->delete();
            }
            $s->delete();
        });
    }

    /* ================================================================ apoyo */

    /** Caso con los nombres de campo del motor (Creado, Inicio, Asignado, Resuelto, Responsable…). */
    public static function aMotor(Solicitud $s): array
    {
        $f = fn ($v) => Fecha::iso(MesaCatalogo::f($v));

        return [
            'ID' => $s->codigo, 'Creado' => $f($s->TISO_FECHACREADO), 'Inicio' => $f($s->TISO_FECHAINICIO), 'Asignado' => $f($s->TISO_FECHAASIGNADO),
            'PrimeraRespuesta' => $f($s->TISO_FECHAPRIMERARESPUESTA), 'Resuelto' => $f($s->TISO_FECHARESOLUCION), 'Cerrado' => $f($s->TISO_FECHACIERRE),
            'LimiteRespuesta' => $f($s->TISO_VENCERESPUESTA), 'LimiteResolucion' => $f($s->TISO_VENCESOLUCION),
            'Responsable' => $s->TISO_ASIGNADO ? 'u'.$s->TISO_ASIGNADO : (string) $s->TISO_RESPONSABLECORREO,
            'Prioridad' => MesaCatalogo::prioridad($s->TISO_PRIORIDAD), 'Estado' => MesaCatalogo::estado($s->TISO_ESTADO),
            'AlertaResp' => $f($s->TISO_ALERTARESP), 'AlertaSLA' => $f($s->TISO_ALERTASLA), 'AlertaPrevResp' => $f($s->TISO_ALERTAPREVRESP), 'AlertaPrevSLA' => $f($s->TISO_ALERTAPREVSLA),
        ];
    }

    /** aplicaCosto_ (gs:462-470): horas laborales × costo hora del responsable; 0 si no está resuelto. */
    public function aplicarCosto(Solicitud $s): void
    {
        $ch = $s->TISO_ASIGNADO ? EquipoTiServicio::costoHora((int) $s->TISO_ASIGNADO) : ($s->TISO_RESPONSABLECORREO ? (float) $s->TISO_COSTOHORA : 0.0);
        $r = $this->costo->costo(self::aMotor($s), $ch);
        if ($r !== null) {
            $s->TISO_HORAS = $r['Horas'];
            $s->TISO_COSTOHORA = $r['CostoHora'];
            $s->TISO_COSTO = $r['Costo'];
        }
    }

    /**
     * Asignación automática (elegirTecnico_ gs:4997-5020): asigna_modo NO / CARGA / LINEA. Carga = Σ peso de la
     * prioridad de los casos abiertos; desempate por quien lleva más tiempo sin recibir un caso y luego por correo.
     *
     * @return array{id:int,motivo:string}|null
     */
    public function elegirTecnico(string $prioridad, string $linea): ?array
    {
        $modo = strtoupper((string) ($this->cfg['asigna_modo'] ?? 'NO'));
        if ($modo !== 'CARGA' && $modo !== 'LINEA') {
            return null;
        }
        $incAdmin = strtoupper((string) ($this->cfg['asigna_admin'] ?? 'NO')) === 'SI';
        $cand = array_filter(EquipoTiServicio::todos(), fn ($u) => $u['rol'] === 'Equipo' || ($incAdmin && $u['rol'] === 'Admin'));
        if (! $cand) {
            return null;
        }
        $motivo = 'menor carga';
        if ($modo === 'LINEA') {
            $porLinea = array_filter($cand, fn ($u) => self::lineaCoincide($u['linea'], $linea));
            if ($porLinea) {
                $cand = $porLinea;
                $motivo = 'línea '.$linea.', menor carga';
            } else {
                $motivo = 'ningún técnico de la línea, menor carga';
            }
        }
        $carga = [];
        foreach (DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->whereNotNull('TISO_ASIGNADO')->whereIn('TISO_ESTADO', MesaCatalogo::ABIERTOS)
            ->get(['TISO_ASIGNADO', 'TISO_PRIORIDAD']) as $x) {
            $carga[$x->TISO_ASIGNADO] = ($carga[$x->TISO_ASIGNADO] ?? 0) + (PlataformaTiCatalogo::PESO_PRIORIDAD[MesaCatalogo::prioridad($x->TISO_PRIORIDAD)] ?? 2);
        }
        $ultima = DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->whereNotNull('TISO_ASIGNADO')->groupBy('TISO_ASIGNADO')
            ->selectRaw('"TISO_ASIGNADO" as u, max("TISO_FECHAASIGNADO") as f')->pluck('f', 'u')->all();
        usort($cand, fn ($a, $b) => (($carga[$a['id']] ?? 0) <=> ($carga[$b['id']] ?? 0))
            ?: (strtotime((string) ($ultima[$a['id']] ?? '1970-01-01')) <=> strtotime((string) ($ultima[$b['id']] ?? '1970-01-01')))
            ?: strcmp($a['correo'], $b['correo']));

        return ['id' => $cand[0]['id'], 'motivo' => $motivo];
    }

    /** lineaCoincide_ (gs:4985): igualdad o un fragmento (≥ 3 letras, distinto de «soporte») de la línea del técnico dentro de la del caso. */
    public static function lineaCoincide(string $lineaTec, string $lineaCaso): bool
    {
        $caso = trim(Texto::sinTildes(mb_strtolower($lineaCaso)));
        $t = trim(Texto::sinTildes(mb_strtolower($lineaTec)));
        if ($t === '' || $caso === '') {
            return false;
        }
        if ($t === $caso) {
            return true;
        }
        foreach (preg_split('/[,;\/|]+|\s+y\s+/u', $t) as $x) {
            $x = trim($x);
            if (mb_strlen($x) >= 3 && $x !== 'soporte' && str_contains($caso, $x)) {
                return true;
            }
        }

        return false;
    }

    /** Resuelve el código de un equipo (EQ-0001 o el código de Activos) a ACFI_ID. */
    public function equipoId(mixed $codigo): ?int
    {
        $c = strtoupper(trim((string) $codigo));
        if ($c === '') {
            return null;
        }
        $id = DB::table('ACTIVOS_FICHAS as a')->leftJoin('INFRA_ESPECIFICACIONES as e', 'e.ACFI_ID', '=', 'a.ACFI_ID')->whereNull('a.ACFI_FECHAELIMINADO')
            ->where(fn ($q) => $q->whereRaw('upper(e."INES_CODIGOPTI") = ?', [$c])->orWhereRaw('upper(a."ACFI_CODIGO") = ?', [$c]))
            ->value('a.ACFI_ID');

        return $id ? (int) $id : null;
    }

    /** Caso por código visible (C-0001, TIC-00012) o por número. */
    public static function buscarPorCodigo(mixed $codigo): ?Solicitud
    {
        $c = strtoupper(trim((string) $codigo));
        if ($c === '') {
            return null;
        }
        if (preg_match('/^(?:TIC-)?0*(\d+)$/', $c, $m) && ! str_starts_with($c, 'C-')) {
            $x = Solicitud::query()->find((int) $m[1]);
            if ($x) {
                return $x;
            }
        }

        return Solicitud::query()->whereRaw('upper("TISO_CODIGOPTI") = ?', [$c])->first();
    }

    protected function relacionadoId(mixed $codigo, ?int $propio = null): ?int
    {
        if (trim((string) $codigo) === '') {
            return null;
        }
        $x = self::buscarPorCodigo($codigo);
        if (! $x || ($propio && $x->TISO_ID === $propio)) {
            $this->falla('No encontré el caso relacionado '.trim((string) $codigo).'.', 'relacionado');
        }

        return $x->TISO_ID;
    }

    protected function solicitanteDesde(Solicitud $s, array $d): void
    {
        $correo = mb_strtolower(trim((string) ($d['solicitante_correo'] ?? '')));
        if ($correo !== '' && ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->falla('Escribe un correo válido para el solicitante.', 'solicitante_correo');
        }
        $u = $correo !== '' ? DB::table('users')->whereRaw('lower(email) = ?', [$correo])->whereNull('USER_FECHAELIMINADO')->first(['id', 'name']) : null;
        $s->TISO_SOLICITANTECORREO = $correo ?: null;
        $s->USER_ID = $u->id ?? null;
        $s->TISO_SOLICITANTENOMBRE = mb_substr(trim((string) ($d['solicitante_nombre'] ?? '')) ?: (string) ($u->name ?? ''), 0, 150) ?: null;
    }

    protected function caida(Solicitud $s, array $d, bool $soloPresentes = false): void
    {
        foreach (['caida_desde' => ['TISO_CAIDADESDE', 'inicio de la caída'], 'caida_hasta' => ['TISO_CAIDAHASTA', 'fin de la caída']] as $k => [$col, $etq]) {
            if (! $soloPresentes || array_key_exists($k, $d)) {
                $s->{$col} = MesaCatalogo::db($this->fecha($d[$k] ?? null, $etq, $k));
            }
        }
        $a = MesaCatalogo::f($s->TISO_CAIDADESDE);
        $b = MesaCatalogo::f($s->TISO_CAIDAHASTA);
        if ($a && $b && $b < $a) {
            $this->falla('El fin de la caída no puede ser anterior a su inicio.', 'caida_hasta');
        }
    }

    protected function responsableValido(mixed $id): ?int
    {
        if ($id === null || $id === '' || $id === '0' || $id === 0) {
            return null;
        }
        $id = (int) $id;
        if (! EquipoTiServicio::esTecnico($id)) {
            $this->falla('El responsable «'.(EquipoTiServicio::nombre($id) ?: $id).'» no es un usuario activo del equipo.', 'responsable');
        }

        return $id;
    }

    protected function fecha(mixed $v, string $etiqueta, string $campo): ?DateTimeImmutable
    {
        if ($v === null || $v === '') {
            return null;
        }
        $d = Fecha::leer(str_replace('T', ' ', (string) $v));
        if (! $d) {
            $this->falla('La fecha de "'.$etiqueta.'" no es válida.', $campo);
        }

        return $d;
    }

    protected function calificacion(mixed $v): int
    {
        if ($v === null || $v === '') {
            return 0;
        }
        $c = (int) round((float) $v);
        if ($c < 1 || $c > 5) {
            $this->falla('La calificación va de 1 a 5.', 'calificacion');
        }

        return $c;
    }

    protected function soloSolicitante(Solicitud $s): void
    {
        if (! $this->esSolicitanteDe($s)) {
            $this->falla('No tienes permiso para esta acción.');
        }
    }

    protected function nota(Solicitud $s, string $texto, string $tipo, ?string $evento, string $autor, ?int $userId): Nota
    {
        $n = new Nota;
        $n->TISO_ID = $s->TISO_ID;
        $n->USER_ID = $userId;
        $n->TISN_TIPO = $tipo;
        $n->TISN_TEXTO = $texto;
        $n->TISN_EVENTO = $evento;
        $n->TISN_AUTORNOMBRE = mb_substr($autor, 0, 150);
        $n->TISN_FECHACREADO = MesaCatalogo::db($this->ahora);
        $n->save();

        return $n;
    }

    /** @param UploadedFile[] $archivos */
    protected function validarArchivos(array $archivos, int $existentes, bool $requerido = false): void
    {
        $archivos = array_values(array_filter($archivos));
        if ($requerido && ! $archivos) {
            $this->falla('Selecciona al menos un archivo.', 'archivos');
        }
        if (count($archivos) > MesaCatalogo::ADJ_POR_VEZ) {
            $this->falla('Máximo '.MesaCatalogo::ADJ_POR_VEZ.' archivos por envío.', 'archivos');
        }
        if ($existentes + count($archivos) > MesaCatalogo::ADJ_POR_CASO) {
            $this->falla('Un caso admite máximo '.MesaCatalogo::ADJ_POR_CASO.' archivos.', 'archivos');
        }
        foreach ($archivos as $a) {
            $nombre = self::nombreSeguro($a->getClientOriginalName());
            $ext = mb_strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
            if (! $a->isValid() || ! in_array($ext, MesaCatalogo::ADJ_EXT, true)) {
                $this->falla('Tipo de archivo no permitido: '.$nombre.'. Usa imágenes, PDF, Office, texto, CSV o ZIP.', 'archivos');
            }
            if ((int) $a->getSize() === 0) {
                $this->falla('El archivo '.$nombre.' está vacío.', 'archivos');
            }
            if ((int) $a->getSize() > MesaCatalogo::ADJ_MAX_KB * 1024) {
                $this->falla('El archivo '.$nombre.' supera 4 MB.', 'archivos');
            }
        }
    }

    /** Guarda en el disco local tic/solicitudes/{id}/ (§4.12). @param UploadedFile[] $archivos */
    protected function guardarArchivos(Solicitud $s, array $archivos): array
    {
        $nombres = [];
        $usados = Adjunto::withTrashed()->where('TISO_ID', $s->TISO_ID)->pluck('TIAJ_NOMBRE')->map(fn ($n) => mb_strtolower($n))->all();
        foreach (array_filter($archivos) as $a) {
            $nombre = self::nombreSeguro($a->getClientOriginalName());
            $base = pathinfo($nombre, PATHINFO_FILENAME);
            $ext = pathinfo($nombre, PATHINFO_EXTENSION);
            for ($i = 2; in_array(mb_strtolower($nombre), $usados, true); $i++) {
                $nombre = $base.' ('.$i.').'.$ext;
            }
            $usados[] = mb_strtolower($nombre);
            $ruta = disco_archivos()->putFileAs('tic/solicitudes/'.$s->TISO_ID, $a, $nombre);
            Adjunto::query()->create([
                'TISO_ID' => $s->TISO_ID, 'TIAJ_NOMBRE' => $nombre, 'TIAJ_ARCHIVO' => $ruta, 'TIAJ_MIME' => mb_substr((string) $a->getMimeType(), 0, 100),
                'TIAJ_TAMANO' => (int) $a->getSize(), 'USER_ID' => $this->actor?->id,
            ]);
            $nombres[] = $nombre;
        }

        return $nombres;
    }

    public static function nombreSeguro(?string $n): string
    {
        $n = basename(str_replace('\\', '/', (string) $n));
        $n = preg_replace('/[^\p{L}\p{N}._\- ()]+/u', '_', $n);
        $n = trim((string) $n, ' ._') ?: 'archivo';
        if (mb_strlen($n) > 150) {
            $ext = pathinfo($n, PATHINFO_EXTENSION);
            $n = mb_substr(pathinfo($n, PATHINFO_FILENAME), 0, 140).($ext !== '' ? '.'.$ext : '');
        }

        return $n;
    }

    protected function falla(string $mensaje, string $campo = 'caso'): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }

    protected function disparar(): void
    {
        $ev = $this->eventos;
        $this->eventos = [];
        // Si hay una transacción abierta (p. ej. tomar), los eventos salen cuando se confirme.
        DB::afterCommit(function () use ($ev) {
            foreach ($ev as $e) {
                try {
                    event($e);
                } catch (\Throwable $t) {
                    report($t); // un aviso nunca debe romper la operación
                }
            }
        });
    }
}
