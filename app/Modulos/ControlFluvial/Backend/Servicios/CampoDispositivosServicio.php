<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Models\User;
use App\Modulos\ControlFluvial\Backend\Modelos\Dispositivo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Token offline de la app de campo (celulares personales, decisión D5).
 *
 * La primera vez el usuario entra con su sesión web normal de EcoGestion y acepta el
 * consentimiento; con eso se emite un token de dispositivo «firmado»:
 *
 *     <DISP_UUID>.<aleatorio 40>.<HMAC-SHA256(APP_KEY, uuid.aleatorio) 32 hex>
 *
 * - La firma permite descartar tokens alterados sin tocar la base.
 * - En FLU_DISPOSITIVOS solo se guarda el hash SHA-256 del token (nunca el token).
 * - Vence a las `sesion_offline_horas` (48 h por defecto) y se renueva en cada sincronización:
 *   quien sincroniza al menos cada dos días nunca tiene que volver a entrar.
 * - Revocable (DISP_REVOCADO) desde la oficina o desde el mismo celular («Salir de este celular»).
 * - Sin red, el celular decide con la fecha de vencimiento que guardó (ajustada con el desfase).
 */
class CampoDispositivosServicio
{
    public const VENCIDO = 'TOKEN_VENCIDO';

    public const REVOCADO = 'TOKEN_REVOCADO';

    public const INVALIDO = 'TOKEN_INVALIDO';

    public const SIN_TOKEN = 'SIN_TOKEN';

    public const SIN_PERMISO = 'SIN_PERMISO';

    /** Auditoría 2026-12: el celular ya es de otro usuario (emitir responde 409). */
    public const AJENO = 'DISPOSITIVO_AJENO';

    /** Auditoría 2026-12: vida máxima del token desde que se emitió, aunque se renueve en cada sync. */
    public const VIDA_MAXIMA_DIAS = 30;

    public static function horas(): int
    {
        return max(1, (int) ParametrosServicio::valor('sesion_offline_horas', 48));
    }

    /**
     * Auditoría 2026-12: ¿ya existe FLU_DISPOSITIVOS.DISP_EMITIDO? (migración 2026_12_01_000001).
     * Un registro leído de la base trae la columna en sus atributos; uno nuevo pregunta al esquema.
     */
    protected static function conEmision(Dispositivo $disp): bool
    {
        return $disp->exists ? array_key_exists('DISP_EMITIDO', $disp->getAttributes())
            : Schema::hasColumn($disp->getTable(), 'DISP_EMITIDO');
    }

    /** Auditoría 2026-12: fecha tope del token (emisión + 30 días); null = sin la columna aún. Sin fecha = «emitido ahora». */
    public static function limite(Dispositivo $disp): ?Carbon
    {
        if (! static::conEmision($disp)) {
            return null;
        }

        return (Carbon::make($disp->DISP_EMITIDO) ?? now())->copy()->addDays(self::VIDA_MAXIMA_DIAS);
    }

    /** Emite (o reemite) el token de este celular para el usuario. */
    public static function emitir(User $usuario, string $uuid, ?string $agente, ?string $consentimiento): array
    {
        $disp = Dispositivo::query()->firstOrNew(['DISP_UUID' => $uuid]);
        if ($disp->exists && (int) $disp->USER_ID !== (int) $usuario->id) {
            // Auditoría 2026-12: no se le quita el celular a otro usuario con solo conocer su uuid.
            // Solo pasa a otro usuario si el anterior lo soltó («Salir de este celular») o la oficina lo revocó.
            if (! $disp->DISP_REVOCADO) {
                Log::warning('Control Fluvial · intento de tomar el celular de otro usuario', ['disp' => $uuid, 'dueno' => $disp->USER_ID, 'pide' => $usuario->id]);

                return ['error' => self::AJENO];
            }
            Log::info('Control Fluvial · el celular cambia de usuario', ['disp' => $uuid, 'antes' => $disp->USER_ID, 'ahora' => $usuario->id]);
            $disp->DISP_CONSENTIMIENTO = null; // el consentimiento es personal
        }
        if ($consentimiento) {
            $disp->DISP_CONSENTIMIENTO = now();
        }
        if (! $disp->DISP_CONSENTIMIENTO) {
            return ['error' => 'SIN_CONSENTIMIENTO'];
        }
        $aleatorio = Str::random(40);
        $token = $uuid.'.'.$aleatorio.'.'.static::firma($uuid.'.'.$aleatorio);
        $disp->fill([
            'USER_ID' => $usuario->id,
            'DISP_NOMBRE' => static::resumirAgente($agente),
            'DISP_TOKENHASH' => hash('sha256', $token),
            'DISP_EXPIRA' => now()->addHours(static::horas()),
            'DISP_REVOCADO' => null,
        ]);
        if (static::conEmision($disp)) {
            $disp->DISP_EMITIDO = now(); // Auditoría 2026-12: aquí arranca la vida máxima
        }
        $disp->save();

        return ['token' => $token, 'dispositivo' => $disp];
    }

    /** Dispositivo del token o código de error (TOKEN_*). */
    public static function verificar(?string $token): Dispositivo|string
    {
        if (! $token) {
            return self::SIN_TOKEN;
        }
        $partes = explode('.', $token);
        if (count($partes) !== 3 || ! Str::isUuid($partes[0]) || ! hash_equals(static::firma($partes[0].'.'.$partes[1]), $partes[2])) {
            return self::INVALIDO;
        }
        $disp = Dispositivo::query()->where('DISP_UUID', $partes[0])->first();
        if (! $disp || ! $disp->DISP_TOKENHASH || ! hash_equals($disp->DISP_TOKENHASH, hash('sha256', $token))) {
            // Token viejo de un celular que volvió a entrar (o de otro usuario): ya no sirve.
            return self::REVOCADO;
        }
        if ($disp->DISP_REVOCADO) {
            return self::REVOCADO;
        }
        if (! $disp->DISP_EXPIRA || $disp->DISP_EXPIRA->isPast()) {
            return self::VENCIDO;
        }
        // Auditoría 2026-12: renovar en cada sync no puede alargarlo para siempre.
        $limite = static::limite($disp);
        if ($limite && $limite->isPast()) {
            return self::VENCIDO;
        }
        $usuario = User::query()->find($disp->USER_ID);
        if (! $usuario) {
            return self::REVOCADO;
        }
        if (! $usuario->can('cf-campo')) {
            return self::SIN_PERMISO;
        }
        $disp->setRelation('usuario', $usuario);

        return $disp;
    }

    /** Renueva el vencimiento y anota la sincronización (llamado en cada sync exitoso). */
    public static function renovar(Dispositivo $disp, ?int $desfaseMs = null): Dispositivo
    {
        $expira = now()->addHours(static::horas());
        // Auditoría 2026-12: el vencimiento no pasa de la vida máxima. Los celulares que ya tenían token
        // (sin fecha de emisión) empiezan a contar los 30 días desde su primera renovación.
        if (static::conEmision($disp)) {
            if (! $disp->DISP_EMITIDO) {
                $disp->DISP_EMITIDO = now();
            }
            $expira = $expira->min(static::limite($disp));
        }
        $disp->DISP_EXPIRA = $expira;
        $disp->DISP_ULTIMOSYNC = now();
        if ($desfaseMs !== null) {
            $disp->DISP_DESFASEMS = $desfaseMs;
        }
        $disp->save();

        return $disp;
    }

    public static function revocar(Dispositivo $disp): void
    {
        $disp->DISP_REVOCADO = now();
        $disp->save();
    }

    public static function firma(string $texto): string
    {
        return substr(hash_hmac('sha256', 'cf-campo|'.$texto, (string) config('app.key')), 0, 32);
    }

    /** «Android 14 · Chrome 130» a partir del user agent (para reconocer el celular en la lista). */
    public static function resumirAgente(?string $ua): string
    {
        $ua = (string) $ua;
        $so = match (true) {
            (bool) preg_match('/Android ([\d.]+)/', $ua, $m) => 'Android '.$m[1],
            (bool) preg_match('/(iPhone|iPad).*OS ([\d_]+)/', $ua, $m) => $m[1].' iOS '.str_replace('_', '.', $m[2]),
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Otro',
        };
        $nav = match (true) {
            (bool) preg_match('/SamsungBrowser\/([\d]+)/', $ua, $m) => 'Samsung '.$m[1],
            (bool) preg_match('/Edg\/([\d]+)/', $ua, $m) => 'Edge '.$m[1],
            (bool) preg_match('/Firefox\/([\d]+)/', $ua, $m) => 'Firefox '.$m[1],
            (bool) preg_match('/Chrome\/([\d]+)/', $ua, $m) => 'Chrome '.$m[1],
            (bool) preg_match('/Version\/([\d]+).*Safari/', $ua, $m) => 'Safari '.$m[1],
            default => 'navegador',
        };
        $modelo = preg_match('/Android [\d.]+; ([^;)]+)/', $ua, $m) && ! in_array(trim($m[1]), ['K', 'wv'], true) ? ' · '.trim($m[1]) : '';

        return Str::limit($so.$modelo.' · '.$nav, 150, '');
    }
}
