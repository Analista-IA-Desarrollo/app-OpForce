<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use App\Models\User;
use App\Modulos\Tic\Backend\Correos\CorreoTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Entrada con código de un solo uso al correo (D4; api_loginPedir / api_loginVerificar gs:2040-2106, §3.14).
 * - El código (6 dígitos) vence a los 10 minutos y admite 5 intentos.
 * - Espera de codigo_espera_min entre envíos, 5 solicitudes por hora por correo y 150 códigos al día en total.
 * - Mensaje neutro: no revela si el correo está autorizado.
 * Quién puede entrar (rolPorCodigo_ gs:2046): acceso_codigo = SI y
 *   a) un usuario de OpForce con alguno de los roles TI de acceso_codigo_roles (Solicitante → ti-solicitante…), o
 *   b) si Solicitante está permitido: un correo que pidió casos (TISO_SOLICITANTECORREO) o cuyo dominio está en
 *      dominios_clientes. Si no tiene usuario, se crea el usuario liviano (§9.1 punto 3) con ti-solicitante.
 * El código solo se guarda como hash en la caché.
 */
class AccesoCodigoServicio
{
    public const VENCE_MIN = 10;

    public const INTENTOS = 5;

    public const POR_HORA = 5;

    public const POR_DIA = 150;

    public const AUTOR = 'PLATAFORMA-TI-CODIGO';

    public const MENSAJE = 'Si tu correo está autorizado, te enviamos un código de 6 dígitos. Vence en 10 minutos.';

    /** Rol de la Plataforma TI → rol de OpForce. */
    public const ROLES = ['Solicitante' => 'ti-solicitante', 'Equipo' => 'ti-equipo', 'Admin' => 'ti-admin', 'Gerencia' => 'ti-gerencia'];

    public function __construct(protected ?array $cfg = null)
    {
        $this->cfg ??= ConfiguracionTiServicio::todo();
    }

    public function habilitado(): bool
    {
        return strtoupper(trim((string) ($this->cfg['acceso_codigo'] ?? 'NO'))) === 'SI';
    }

    /** Roles de la Plataforma TI que pueden entrar por código. */
    public function rolesPermitidos(): array
    {
        return array_values(array_filter(preg_split('/[,;\s]+/', (string) ($this->cfg['acceso_codigo_roles'] ?? 'Solicitante')) ?: []));
    }

    public static function correo(mixed $v): string
    {
        $e = mb_strtolower(trim((string) $v));
        if ($e === '' || mb_strlen($e) > 120 || ! filter_var($e, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['correo' => 'Escribe un correo válido.']);
        }

        return $e;
    }

    /**
     * ¿Puede entrar por código? null = no; si sí: ['usuario' => User|null (null = hay que crearlo), 'rol' => rol TI].
     */
    public function autorizacion(string $correo): ?array
    {
        if (! $this->habilitado()) {
            return null;
        }
        $permitidos = $this->rolesPermitidos();
        $u = User::query()->whereRaw('lower(email) = ?', [$correo])->first();
        if ($u) {
            foreach ($permitidos as $rol) {
                $spatie = self::ROLES[$rol] ?? null;
                if ($spatie && $u->hasRole($spatie)) {
                    return ['usuario' => $u, 'rol' => $rol];
                }
            }
            // Un usuario sin rol TI (personal de OpForce) entra con su contraseña, salvo que sea un liviano creado por la plataforma.
            if (! str_starts_with((string) $u->cedula, 'PTI-') || ! in_array('Solicitante', $permitidos, true)) {
                return null;
            }

            return $this->esSolicitanteConocido($correo) ? ['usuario' => $u, 'rol' => 'Solicitante'] : null;
        }
        if (! in_array('Solicitante', $permitidos, true)) {
            return null;
        }

        return $this->esSolicitanteConocido($correo) ? ['usuario' => null, 'rol' => 'Solicitante'] : null;
    }

    /** Pidió casos con ese correo o su dominio está en dominios_clientes. */
    protected function esSolicitanteConocido(string $correo): bool
    {
        $dom = Str::after($correo, '@');
        $doms = array_filter(preg_split('/[,;\s]+/', mb_strtolower((string) ($this->cfg['dominios_clientes'] ?? ''))) ?: []);
        if ($dom !== '' && in_array($dom, $doms, true)) {
            return true;
        }

        return DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->whereRaw('lower("TISO_SOLICITANTECORREO") = ?', [$correo])->exists();
    }

    protected static function h(string $correo): string
    {
        return hash('sha256', $correo);
    }

    /** Envía el código (si corresponde) y devuelve el mensaje neutro. */
    public function pedir(mixed $correo): string
    {
        $correo = self::correo($correo);
        if (! $this->habilitado()) {
            $this->falla('El acceso por código no está habilitado. Pide a TI que lo active.');
        }
        $h = self::h($correo);
        $espera = min(360, max(1, (int) ($this->cfg['codigo_espera_min'] ?? 30) ?: 30));
        if (Cache::has('pti_otpc_'.$h)) {
            $this->falla('Ya te enviamos un código. Revisa tu correo (también spam); podrás pedir otro en '.$espera.' minutos.');
        }
        $n = (int) Cache::get('pti_otph_'.$h, 0);
        if ($n >= self::POR_HORA) {
            $this->falla('Demasiados códigos solicitados. Intenta más tarde.');
        }
        Cache::put('pti_otpc_'.$h, 1, now()->addMinutes($espera));
        Cache::put('pti_otph_'.$h, $n + 1, now()->addHour());
        $kDia = 'pti_otp_dia_'.now()->format('Ymd');
        $cont = (int) Cache::get($kDia, 0);
        if ($cont >= self::POR_DIA) {
            $this->falla('Se alcanzó el límite diario de códigos. Intenta mañana o contacta a TI.');
        }
        if (! $this->autorizacion($correo)) {
            return self::MENSAJE;
        }
        Cache::put($kDia, $cont + 1, now()->addDay());
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put('pti_otp_'.$h, ['h' => Hash::make($codigo), 'n' => 0], now()->addMinutes(self::VENCE_MIN));
        // Forzado (no depende de «notificaciones») y en el acto (no a la cola): el código vence en 10 minutos.
        $res = (new CorreoTiServicio($this->cfg))->enviar('Código de acceso', [$correo], 'Tu código de acceso', 'Tu código de acceso',
            '<p>Tu código para entrar a la mesa de ayuda de TI es:</p><p style="font-size:28px;font-weight:700;letter-spacing:6px;margin:12px 0;color:#ffffff">'.$codigo.'</p>'
            .'<p>Vence en '.self::VENCE_MIN.' minutos. Si no lo pediste, ignora este mensaje.</p>', true, null, route('tic.pti.acceso'), 'Ir a la entrada', null, false);
        if (str_starts_with($res, 'Error')) {
            Cache::forget('pti_otp_'.$h);
            Cache::forget('pti_otpc_'.$h);
            $this->falla('No se pudo enviar el correo. Intenta de nuevo o contacta a TI.');
        }

        return self::MENSAJE;
    }

    /** Verifica el código y devuelve el usuario (creado si hacía falta). No inicia la sesión: eso lo hace el controlador. */
    public function verificar(mixed $correo, mixed $codigo): User
    {
        $correo = self::correo($correo);
        $codigo = preg_replace('/\D/', '', (string) $codigo);
        $k = 'pti_otp_'.self::h($correo);
        $lock = Cache::lock('pti_otp_lock_'.self::h($correo), 10);

        return $lock->block(5, function () use ($k, $correo, $codigo) {
            $o = Cache::get($k);
            if (! $o) {
                $this->falla('El código venció o no existe. Pide uno nuevo.', 'codigo');
            }
            if ($o['n'] >= self::INTENTOS) {
                Cache::forget($k);
                $this->falla('Demasiados intentos. Pide un código nuevo.', 'codigo');
            }
            if (strlen($codigo) !== 6 || ! Hash::check($codigo, $o['h'])) {
                $o['n']++;
                Cache::put($k, $o, now()->addMinutes(self::VENCE_MIN));
                $this->falla('Código incorrecto.', 'codigo');
            }
            Cache::forget($k);
            $aut = $this->autorizacion($correo);
            if (! $aut) {
                $this->falla('Tu correo no está autorizado.', 'codigo');
            }
            $u = $aut['usuario'] ?? $this->crearUsuarioLiviano($correo);
            if (! $u->password_changed_at) {
                // El liviano no tiene contraseña utilizable: sin esto CheckPasswordExpiration lo mandaría a cambiarla.
                $u->forceFill(['password_changed_at' => now()])->saveQuietly();
            }
            // Los casos que pidió con ese correo quedan ligados a su usuario (§1.2).
            DB::table('TIC_SOLICITUDES')->whereNull('USER_ID')->whereRaw('lower("TISO_SOLICITANTECORREO") = ?', [$correo])->update(['USER_ID' => $u->id]);

            return $u;
        });
    }

    /** Usuario liviano (§9.1 punto 3): usuario = correo, cédula PTI-<hash>, contraseña aleatoria inutilizable, rol ti-solicitante. */
    public function crearUsuarioLiviano(string $correo): User
    {
        $nombre = DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->whereRaw('lower("TISO_SOLICITANTECORREO") = ?', [$correo])
            ->whereNotNull('TISO_SOLICITANTENOMBRE')->orderByDesc('TISO_FECHACREADO')->value('TISO_SOLICITANTENOMBRE');

        return DB::transaction(function () use ($correo, $nombre) {
            $username = $correo;
            if (DB::table('users')->where('username', $username)->exists()) {
                $username = mb_substr($correo, 0, 240).'-pti';
            }
            $u = new User;
            $u->forceFill([
                'name' => mb_substr(trim((string) $nombre) ?: Str::before($correo, '@'), 0, 150), 'username' => $username, 'email' => $correo,
                'cedula' => 'PTI-'.substr(hash('sha256', $correo), 0, 16), 'password' => Hash::make(Str::random(40)),
                'USER_CREADOPOR' => self::AUTOR, 'password_changed_at' => now(),
            ])->save();
            $u->assignRole('ti-solicitante');

            return $u;
        });
    }

    protected function falla(string $mensaje, string $campo = 'correo'): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
