<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma;

use App\Modulos\Tic\Backend\Servicios\Motor\Texto;

/**
 * Contenido del acta de mantenimiento preventivo FOR-TI-002 (§3.7.1). Puro: equivale a actaCeldas_ (gs:6132-6163),
 * actaVersion_, actaCaract_ y actaRecomienda_, pero entrega datos para la vista PDF (Blade + dompdf) en lugar de celdas
 * de una hoja de Google. Corrige el error del original (gs:6149): en equipos de mesa la batería queda «No aplica».
 */
final class ActaFor002
{
    /** Lista de chequeo del acta: clave, texto del formato y texto en pantalla (ACTA_CHEQUEO gs:6095 + MANT_ACTA html:4015). */
    public const CHEQUEO = [
        'serial' => ['Serial Equipo', 'Serial del equipo verificado'],
        'historial' => ['Borrar Historial Nav.', 'Borrar historial del navegador'],
        'perifericos' => ['Validar Periféricos', 'Validar periféricos'],
        'antivirus' => ['Revisión de Antivirus', 'Revisión de antivirus'],
        'activo' => ['Activo Equipo', 'Activo del equipo verificado'],
        'limpiezaExt' => ['Limpieza externa del equipo', 'Limpieza externa del equipo'],
        'bateria' => ['Revisión batería (portátil)', 'Revisión de batería (portátil)'],
        'backup' => ['Realización Backup', 'Realización de backup'],
        'temporales' => ['Borrar archivos temporales', 'Borrar archivos temporales'],
        'limpiezaInt' => ['Limpieza interna del equipo', 'Limpieza interna del equipo'],
        'apps' => ['Limpieza apps indebidas', 'Limpieza de apps indebidas'],
        'disco' => ['Revisar espacio del disco duro', 'Revisar espacio del disco duro'],
    ];

    /** Datos del usuario y del software que se pueden corregir antes de generar (ACTA_DATOS gs:6278 + WinRAR). */
    public const DATOS = ['Correo', 'Cargo', 'Proceso', 'Etiqueta', 'Modelo', 'SO', 'Office', 'Antivirus', 'WinRAR'];

    /** Ítems de la lista que aplican a un tipo de equipo (la batería solo en portátiles). */
    public static function itemsPara(string $tipo): array
    {
        return array_filter(self::CHEQUEO, fn ($v, $k) => $k !== 'bateria' || $tipo === 'Portátil', ARRAY_FILTER_USE_BOTH);
    }

    /** Lista completa con «sí» por defecto: lo no enviado cuenta como hecho, igual que el original. */
    public static function normalizarChequeo(?array $chequeo): array
    {
        $out = [];
        foreach (array_keys(self::CHEQUEO) as $k) {
            $out[$k] = ! is_array($chequeo) || ! array_key_exists($k, $chequeo) ? true : filter_var($chequeo[$k], FILTER_VALIDATE_BOOLEAN);
        }

        return $out;
    }

    /** "Windows 11 Pro" → ['Windows', '11 Pro']; sin número, todo queda en el detalle (actaVersion_ gs:6166). */
    public static function version(?string $t): array
    {
        $t = trim((string) $t);
        if ($t === '') {
            return ['', ''];
        }
        if (preg_match('/^(.*?)\s*(\d.*)$/u', $t, $m) && trim($m[1]) !== '') {
            return [trim($m[1]), trim($m[2])];
        }

        return [$t, ''];
    }

    /** Razón social del encabezado (actaEmpresa_ gs:6123). */
    public static function empresaLegal(?string $empresa): string
    {
        $n = mb_strtolower(Texto::sinTildes((string) $empresa));
        if (str_contains($n, 'proservis')) {
            return 'PROSERVIS TEMPORALES SAS';
        }
        if (str_contains($n, 'affine')) {
            return 'AFFINE SAS';
        }

        return (string) $empresa;
    }

    public static function num(float|int|string|null $n): string
    {
        $f = (float) $n;

        return $f == (int) $f ? (string) (int) $f : rtrim(rtrim(number_format($f, 1, ',', ''), '0'), ',');
    }

    /** 'Equipo: nombre X, CPU, N GB de RAM, disco N GB tipo.' (actaCaract_ gs:6174). */
    public static function caracteristicas(array $e): string
    {
        $r = [];
        if (! empty($e['NombreEquipo'])) {
            $r[] = 'nombre '.$e['NombreEquipo'];
        }
        if (! empty($e['Procesador'])) {
            $r[] = $e['Procesador'];
        }
        if ((float) ($e['RamGB'] ?? 0) > 0) {
            $r[] = self::num($e['RamGB']).' GB de RAM';
        }
        if ((float) ($e['DiscoGB'] ?? 0) > 0) {
            $r[] = 'disco '.self::num($e['DiscoGB']).' GB'.(! empty($e['TipoDisco']) ? ' '.$e['TipoDisco'] : '');
        }

        return $r ? 'Equipo: '.implode(', ', $r).'.' : '';
    }

    /** Recomendaciones sencillas tomadas de la hoja de vida (actaRecomienda_ gs:6183). */
    public static function recomendaciones(array $e, array $cfg, int $anioActual): string
    {
        $r = [];
        $ram = (float) ($e['RamGB'] ?? 0);
        $min = (float) ($cfg['inv_ram_min_gb'] ?? 0) ?: 8;
        if ($ram > 0 && $ram < $min) {
            $r[] = 'Ampliar la memoria RAM (tiene '.self::num($ram).' GB).';
        }
        $anio = (int) substr((string) (($e['FechaFactura'] ?? '') ?: ($e['FechaIngreso'] ?? '')), 0, 4);
        $vida = (int) ($cfg['inv_vida_util_anios'] ?? 0) ?: 5;
        if ($anio && $anioActual - $anio >= $vida) {
            $r[] = 'El equipo superó su vida útil ('.$vida.' años); evaluar reposición.';
        }

        return implode(' ', $r);
    }

    /**
     * Todo lo que va en el acta.
     *
     * @param  array<string,mixed>  $e  equipo con los nombres de la Plataforma TI (ya con los datos corregidos)
     * @param  array<string,bool>  $chk  lista de chequeo normalizada
     * @param  array{correo?:string, cuentaGoogle?:bool, recomendaciones?:string, winrar?:string}  $opt
     */
    public static function contenido(array $e, string $fecha, array $chk, string $obs = '', array $opt = []): array
    {
        [$anio, $mes, $dia] = array_pad(explode('-', substr($fecha, 0, 10)), 3, '');
        $tipo = (string) ($e['Tipo'] ?? '');
        $equipos = [];
        $fila = fn ($nombre, $marca, $modelo, $serial, $activo) => ['nombre' => $nombre, 'marca' => (string) $marca, 'modelo' => (string) $modelo, 'serial' => (string) $serial, 'activo' => (string) $activo];
        if ($tipo === 'Portátil') {
            $equipos['portatil'] = $fila('Portátil', $e['Marca'] ?? '', $e['Modelo'] ?? '', $e['Serial'] ?? '', $e['Etiqueta'] ?? '');
            if (! empty($e['CargadorModelo']) || ! empty($e['CargadorSerial'])) {
                $equipos['cargador'] = $fila('Cargador', $e['Marca'] ?? '', $e['CargadorModelo'] ?? '', $e['CargadorSerial'] ?? '', '');
            }
        } else {
            $equipos['escritorio'] = $fila('Equipo de escritorio (CPU)', $e['Marca'] ?? '', $e['Modelo'] ?? '', $e['Serial'] ?? '', $e['Etiqueta'] ?? '');
        }
        $instalado = fn ($v) => $v === 'Sí' ? 'Instalado' : ($v === 'No' ? 'No instalado' : '');
        $chequeo = [];
        $pendientes = [];
        foreach (self::CHEQUEO as $k => [$texto]) {
            if ($k === 'bateria' && $tipo !== 'Portátil') {
                $chequeo[$k] = ['texto' => $texto, 'valor' => 'No aplica'];

                continue;
            }
            $v = $chk[$k] ?? true;
            $chequeo[$k] = ['texto' => $texto, 'valor' => $v ? 'Si' : 'No'];
            if (! $v) {
                $pendientes[] = $texto;
            }
        }
        $nota = [];
        if (trim($obs) !== '') {
            $nota[] = trim($obs);
        }
        if ($c = self::caracteristicas($e)) {
            $nota[] = $c;
        }
        if ($pendientes) {
            $nota[] = 'Quedó pendiente: '.implode(', ', $pendientes).'.';
        }
        if (! empty($opt['recomendaciones'])) {
            $nota[] = $opt['recomendaciones'];
        }
        $winrar = $opt['winrar'] ?? '';

        return [
            'fecha' => ['dia' => $dia, 'mes' => $mes, 'anio' => $anio],
            'usuario' => (string) ($e['Usuario'] ?? ''), 'cargo' => (string) ($e['Cargo'] ?? ''), 'proceso' => (string) ($e['Proceso'] ?? ''),
            'correo' => (string) ($opt['correo'] ?? ''), 'ciudad' => (string) ($e['Ciudad'] ?? ''), 'ciudadMayus' => mb_strtoupper((string) ($e['Ciudad'] ?? '')),
            'empresa' => self::empresaLegal($e['Empresa'] ?? ''),
            'equipos' => $equipos,
            'software' => [
                'so' => self::version($e['SO'] ?? ''), 'office' => self::version($e['Office'] ?? ''),
                'antivirus' => $instalado($e['Antivirus'] ?? ''), 'winrar' => in_array($winrar, ['Sí', 'No'], true) ? $instalado($winrar) : '',
            ],
            'chequeo' => $chequeo, 'pendientes' => $pendientes,
            'cuentaGoogle' => (bool) ($opt['cuentaGoogle'] ?? false),
            'observaciones' => implode(' ', $nota),
            'firma' => ['nombre' => (string) ($e['Usuario'] ?? ''), 'cargo' => (string) ($e['Cargo'] ?? '')],
        ];
    }

    /** Nombre del archivo: «FOR-TI-002 <Etiqueta|ID> <fecha> <usuario[0..40]>» (gs:6195), sin caracteres inválidos. */
    public static function nombreArchivo(string $prefijo, array $e, string $fecha): string
    {
        $n = trim($prefijo.' '.(($e['Etiqueta'] ?? '') ?: ($e['ID'] ?? '')).' '.substr($fecha, 0, 10).' '.mb_substr((string) ($e['Usuario'] ?? ''), 0, 40));

        return trim(preg_replace('/[\\\\\/:*?"<>|]+/u', '-', preg_replace('/\s+/u', ' ', $n)));
    }
}
