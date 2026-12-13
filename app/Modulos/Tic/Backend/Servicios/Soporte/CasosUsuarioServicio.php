<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use App\Models\User;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo as Cat;
use App\Modulos\Tic\Backend\Correos\CorreoTiServicio;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Casos de la línea «Gestión de usuarios» (ingresos y retiros que pide Gestión Humana). Los datos del formulario viven
 * en TISO_DATOS: tipo (REEMPLAZO | CARGO_NUEVO | RETIRO), cedula, nombre, empresa, ciudad, cargo, fecha (ingreso o retiro),
 * reemplaza {terc_id, nombre, cargo, correo}, correo_solicitado, correo_actual, sistemas[], equipo, jefe, celular, comentario;
 * y lo que agrega TI: correo_asignado, sistemas_entregados[], respuesta, respuesta_para, respuesta_envio, resultado
 * (completada | rechazada | anulada), motivo, efecto_aplicado.
 *
 * TI completa (correo creado, sistemas entregados y respuesta con la plantilla de credenciales, decisión D4 del usuario)
 * o rechaza; en ambos casos el caso queda Resuelto con CasosServicio (o Cerrado si es un administrador quien rechaza).
 * El efecto sobre la persona (activar o inactivar el tercero, su correo y TIC_DIRECTORIO) lo aplica Gestión Humana al
 * escuchar CasoResuelto / CasoCerrado. La respuesta sale por CorreoTiServicio (forzada: no depende de «notificaciones»).
 */
class CasosUsuarioServicio
{
    public function __construct(protected ?User $actor = null)
    {
        $this->actor ??= auth()->user();
    }

    protected function casos(): CasosServicio
    {
        return new CasosServicio($this->actor);
    }

    public static function es(Solicitud $s): bool
    {
        return MesaCatalogo::esGestionUsuarios($s->TISO_LINEA) && is_array($s->TISO_DATOS);
    }

    public static function esIngreso(?string $tipo): bool
    {
        return $tipo === 'REEMPLAZO' || $tipo === 'CARGO_NUEVO';
    }

    public static function tipoTexto(?string $tipo): string
    {
        return ['REEMPLAZO' => 'Ingreso · reemplazo', 'CARGO_NUEVO' => 'Ingreso · cargo nuevo', 'RETIRO' => 'Retiro'][$tipo] ?? (string) $tipo;
    }

    /** Correo sugerido para la respuesta: el creado, el pedido o (retiro) el que se inactiva. */
    public static function correoSugerido(array $d): ?string
    {
        return ($d['correo_asignado'] ?? null) ?: (($d['correo_solicitado'] ?? null) ?: (($d['tipo'] ?? '') === 'RETIRO' ? ($d['correo_actual'] ?? null) : null));
    }

    /** Filas legibles de los datos del formulario (panel del caso y correos). */
    public static function filas(array $d): array
    {
        $ingreso = self::esIngreso($d['tipo'] ?? null);
        $rem = (array) ($d['reemplaza'] ?? []);
        $f = [
            'Solicitud' => self::tipoTexto($d['tipo'] ?? null).(isset($d['codigo_gh']) ? ' · '.$d['codigo_gh'] : ''),
            'Nombre' => $d['nombre'] ?? null,
            'C.C.' => $d['cedula'] ?? null,
            'Cargo' => $d['cargo'] ?? null,
            'Empresa' => $d['empresa'] ?? null,
            'Ciudad' => $d['ciudad'] ?? null,
            ($ingreso ? 'Fecha de ingreso' : 'Fecha de retiro') => isset($d['fecha']) ? date('d/m/Y', strtotime($d['fecha'])) : null,
        ];
        if (($d['tipo'] ?? '') === 'REEMPLAZO') {
            $f['Reemplaza a'] = trim(($rem['nombre'] ?? '').(! empty($rem['cargo']) ? ' · '.$rem['cargo'] : ''));
            $f['Licencias / permisos'] = 'Los que utilizaba '.($rem['nombre'] ?? 'la persona reemplazada');
            $f['Correo anterior'] = $rem['correo'] ?? null;
        } elseif (($d['tipo'] ?? '') === 'CARGO_NUEVO') {
            $f['Licencias / permisos'] = 'Los que utiliza el cargo '.($d['cargo'] ?? '');
            $f['Correo a crear'] = ($d['correo_solicitado'] ?? null) ?: 'Lo define TI';
        } else {
            $f['Correo a inactivar'] = $d['correo_actual'] ?? null;
        }
        if (! empty($d['sistemas'])) {
            $f['Sistemas'] = implode(', ', (array) $d['sistemas']);
        }
        if (! empty($d['equipo'])) {
            $f['Equipo'] = Cat::EQUIPO_USUARIO[$d['equipo']] ?? $d['equipo'];
        }
        $f['Jefe inmediato'] = $d['jefe'] ?? null;
        $f['Celular'] = $d['celular'] ?? null;
        $f['Comentario'] = $d['comentario'] ?? null;
        if (! empty($d['correo_asignado'])) {
            $f['Correo creado'] = $d['correo_asignado'];
        }
        if (! empty($d['sistemas_entregados'])) {
            $f['Sistemas entregados'] = implode(', ', (array) $d['sistemas_entregados']);
        }

        return array_filter($f, fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Plantilla de la respuesta de TI (RespuestaSolicitud.jsx:62-79 de Gestion-Humana-TI). El usuario decidió conservarla (D4):
     * correo, HELPDESK y TR3 con la cédula como contraseña, SORTTIME con la cédula y sus últimos 4 dígitos.
     */
    public static function plantillaRespuesta(string $tipo, string $nombre, string $cedula, ?string $correo): string
    {
        $correo = $correo ?: '(correo)';
        if ($tipo === 'RETIRO') {
            return "Buen día,\n\nSe inactivaron las cuentas y accesos de {$nombre} (C.C. {$cedula}).\n\nCorreo: {$correo}\n\nCordialmente,\nÁrea de TI";
        }
        $ult4 = substr($cedula, -4);

        return "Buen día,\n\nSe crearon los accesos de {$nombre}:\n\nCORREO: {$correo}\n\nHELPDESK\nUsuario: {$correo}\nContraseña: {$cedula}\n\n"
            ."TR3\nUsuario: {$correo}\nContraseña: {$cedula}\n\nSORTTIME\nUsuario: {$cedula}\nContraseña: {$ult4}\n\nCordialmente,\nÁrea de TI";
    }

    /** Lo que la vista del caso necesita para el panel. */
    public static function panel(Solicitud $s): array
    {
        $d = (array) $s->TISO_DATOS;
        $correo = self::correoSugerido($d);

        return [
            'datos' => $d, 'filas' => self::filas($d), 'ingreso' => self::esIngreso($d['tipo'] ?? null), 'sistemas' => Cat::SISTEMAS_USUARIO,
            'correo' => $correo, 'pendiente' => $s->abierta && empty($d['resultado']),
            'plantilla' => self::plantillaRespuesta((string) ($d['tipo'] ?? ''), (string) ($d['nombre'] ?? ''), (string) ($d['cedula'] ?? ''), $correo),
            'para' => implode(', ', array_filter([$correo, self::correoReal($s->TISO_SOLICITANTECORREO)])),
        ];
    }

    /**
     * TI completa la solicitud. Claves: correo_asignado (obligatorio en un ingreso; en un retiro, el correo inactivado),
     * sistemas_entregados[], nota, enviar (bool), respuesta (texto), para (correos separados por coma).
     */
    public function completar(Solicitud $s, array $d): Solicitud
    {
        $this->exigirAbierto($s);
        $datos = (array) $s->TISO_DATOS;
        $ingreso = self::esIngreso($datos['tipo'] ?? null);
        $correo = $this->correo($d['correo_asignado'] ?? '', 'correo_asignado');
        if ($ingreso && ! $correo) {
            $this->falla('Escribe el correo que se creó para la persona.', 'correo_asignado');
        }
        $enviar = filter_var($d['enviar'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $respuesta = trim(mb_substr((string) ($d['respuesta'] ?? ''), 0, 10000));
        $para = CorreoTiServicio::limpiar([(string) ($d['para'] ?? '')]);
        if ($enviar && $respuesta === '') {
            $this->falla('Escribe la respuesta que se va a enviar.', 'respuesta');
        }
        if ($enviar && ! $para) {
            $this->falla('Escribe al menos un correo válido para enviar la respuesta.', 'para');
        }
        if ($ingreso) {
            $datos['correo_asignado'] = $correo;
            $datos['sistemas_entregados'] = array_values(array_intersect(Cat::SISTEMAS_USUARIO, (array) ($d['sistemas_entregados'] ?? [])));
        } elseif ($correo) {
            $datos['correo_actual'] = $correo;
        }
        $datos['resultado'] = 'completada';
        if ($respuesta !== '') {
            $datos['respuesta'] = $respuesta;
        }
        if ($para) {
            $datos['respuesta_para'] = implode(', ', $para);
        }
        $nota = trim(mb_substr((string) ($d['nota'] ?? ''), 0, 2000));
        $texto = $ingreso
            ? 'Usuario creado: '.$correo.'.'.($datos['sistemas_entregados'] ? ' Sistemas entregados: '.implode(', ', $datos['sistemas_entregados']).'.' : '')
            : 'Cuentas inactivadas'.($correo ? ' ('.$correo.')' : '').'.';

        $s = DB::transaction(function () use ($s, $datos, $texto, $nota) {
            $s->TISO_DATOS = $datos;
            $s->save();
            $this->casos()->comentar($s, $texto.($nota !== '' ? "\n".$nota : ''), true);

            return $this->casos()->actualizar($s->fresh(), ['estado' => 'Resuelto'] + $this->responsableSiFalta($s));
        });

        if ($enviar) {
            $res = (new CorreoTiServicio)->enviar('Respuesta de usuario', $para, 'Respuesta de TI · '.$s->codigo.' · '.($datos['nombre'] ?? ''),
                self::tipoTexto($datos['tipo'] ?? null).' · '.($datos['nombre'] ?? ''),
                '<p>El área de TI respondió la solicitud '.CorreoTiServicio::e($s->codigo).'.</p>'.CorreoTiServicio::cita($respuesta),
                true, $s->codigo, $this->enlace($s), 'Ver el caso');
            $datos = (array) $s->fresh()->TISO_DATOS;
            $datos['respuesta_envio'] = mb_substr($res, 0, 300);
            Solicitud::query()->whereKey($s->TISO_ID)->update(['TISO_DATOS' => json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            $s->TISO_DATOS = $datos;
        }

        return $s;
    }

    /** TI rechaza la solicitud con un motivo: no se toca a la persona. */
    public function rechazar(Solicitud $s, ?string $motivo): Solicitud
    {
        $this->exigirAbierto($s);
        $motivo = trim(mb_substr((string) $motivo, 0, 2000));
        if ($motivo === '') {
            $this->falla('Escribe por qué se rechaza la solicitud.', 'motivo');
        }
        $datos = (array) $s->TISO_DATOS;
        $datos['resultado'] = 'rechazada';
        $datos['motivo'] = $motivo;
        $admin = $this->casos()->esAdmin();

        return DB::transaction(function () use ($s, $datos, $motivo, $admin) {
            $s->TISO_DATOS = $datos;
            $s->save();
            $this->casos()->comentar($s, 'Solicitud rechazada: '.$motivo, true);

            return $this->casos()->actualizar($s->fresh(), ['estado' => $admin ? 'Cerrado' : 'Resuelto'] + $this->responsableSiFalta($s));
        });
    }

    /** Si el caso no tiene responsable, queda a cargo de quien lo atiende (si es del equipo). */
    protected function responsableSiFalta(Solicitud $s): array
    {
        return ! $s->TISO_ASIGNADO && ! $s->TISO_RESPONSABLECORREO && EquipoTiServicio::esTecnico((int) $this->actor->id) ? ['responsable' => $this->actor->id] : [];
    }

    protected function exigirAbierto(Solicitud $s): void
    {
        if (! $this->casos()->esEquipo()) {
            $this->falla('No tienes permiso para esta acción.');
        }
        if (! self::es($s)) {
            $this->falla('El caso '.$s->codigo.' no es una solicitud de usuario de Gestión Humana.');
        }
        if (! $s->abierta || ! empty(($s->TISO_DATOS ?? [])['resultado'])) {
            $this->falla('El caso '.$s->codigo.' ya está '.mb_strtolower(MesaCatalogo::estado($s->TISO_ESTADO)).'.');
        }
    }

    protected function enlace(Solicitud $s): ?string
    {
        try {
            return route('tic.pti.casos.show', $s->TISO_ID);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Correo «de verdad» (los usuarios creados por TerceroObserver sin correo quedan con cédula@sinemail.com). */
    public static function correoReal(?string $correo): ?string
    {
        $c = mb_strtolower(trim((string) $correo));

        return $c !== '' && ! str_ends_with($c, '@sinemail.com') && filter_var($c, FILTER_VALIDATE_EMAIL) ? $c : null;
    }

    protected function correo(mixed $v, string $campo): ?string
    {
        $c = mb_strtolower(trim((string) $v));
        if ($c === '') {
            return null;
        }
        if (! filter_var($c, FILTER_VALIDATE_EMAIL) || mb_strlen($c) > 150) {
            $this->falla('El correo «'.$c.'» no es válido.', $campo);
        }

        return $c;
    }

    protected function falla(string $mensaje, string $campo = 'caso'): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
