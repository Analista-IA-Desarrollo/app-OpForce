<?php

namespace App\Modulos\Tic\Backend\Servicios\Proyectos;

use App\Models\User;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Documento;
use App\Modulos\Tic\Backend\Modelos\Proyecto;
use App\Modulos\Tic\Backend\Modelos\Requerimiento;
use App\Modulos\Tic\Backend\Modelos\Tarea;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use App\Modulos\Tic\Backend\Servicios\Proyectos\Eventos\ProyectoCreadoDesdeRequerimientos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * «Cargar requerimientos» (§3.5, gs:4485-4655): la persona pega la plantilla (o sube el CSV), revisa la vista previa y con un
 * clic se crea el proyecto Planeado, una tarea por requerimiento (más las estándar) y los requerimientos enlazados a su tarea.
 */
class RequerimientosServicio
{
    public const MAXIMO = 150;

    public const CATEGORIA_FASE = ['seguridad' => 'Pruebas', 'rendimiento' => 'Pruebas', 'disponibilidad' => 'Pruebas', 'compatibilidad' => 'Pruebas', 'integracion' => 'Pruebas',
        'usabilidad' => 'Diseño', 'accesibilidad' => 'Diseño', 'documentacion' => 'Documentación', 'mantenibilidad' => 'Documentación', 'capacitacion' => 'Documentación'];

    public const ESTANDAR = [
        ['Fase' => 'Análisis', 'Titulo' => 'Validar los requerimientos con el solicitante y dejar acta de aprobación', 'Horas' => 8],
        ['Fase' => 'Diseño', 'Titulo' => 'Diseño técnico y de pantallas', 'Horas' => 8],
        ['Fase' => 'Pruebas', 'Titulo' => 'Pruebas integrales y aceptación del usuario', 'Horas' => 8],
        ['Fase' => 'Implementación', 'Titulo' => 'Despliegue a producción y seguimiento inicial', 'Horas' => 4],
        ['Fase' => 'Documentación', 'Titulo' => 'Documentación técnica y manual de usuario', 'Horas' => 6],
    ];

    protected const COLUMNAS = [['tipo', '/^tipo/'], ['codigo', '/^(codigo|cod|id|numero|no)$/'], ['titulo', '/^(requerimiento|titulo|nombre|resumen)/'], ['descripcion', '/^(descripcion|detalle)/'],
        ['criterio', '/(criterio|aceptacion)/'], ['prioridad', '/^prioridad/'], ['categoria', '/^(categoria|atributo|area)/'], ['horas', '/^(horas|esfuerzo|estimacion)/']];

    protected const META = [['Nombre', '/^(proyecto|nombre|nombre del proyecto)$/'], ['Empresa', '/^(compania|empresa)$/'], ['Linea', '/^linea$/'], ['Prioridad', '/^prioridad$/'],
        ['Responsable', '/^responsable$/'], ['Compromiso', '/^(compromiso|fecha|fecha compromiso|fecha de compromiso)$/'], ['Descripcion', '/^descripcion$/'], ['Enlace', '/^enlace$/']];

    protected const NO_NOMBRE = '/^(permitir|debe|deben|poder|plataforma|sistema|usuario|usuarios|solicitar|enviar|registrar|generar|consultar|recibir|desde|cuando|cada|minutos|horas|correo|empleado|empleados|tener|contar|realizar|hacer|mediante|para|como|todos|todas|datos|informacion|solicitud|solicitudes|proceso)$/';

    /** Texto fijo para pedirle la tabla a un asistente (REQ_INSTRUCCIONES html:4709-4726). */
    public const INSTRUCCIONES = "Actúa como analista de requerimientos del área de TI. Te voy a pasar una necesidad (un correo, un acta o una idea suelta) y debes convertirla en requerimientos funcionales y no funcionales.\n\n"
        ."Reglas:\n"
        ."1. Si falta algo decisivo (quién lo usa, compañía, fecha esperada), hazme como máximo 3 preguntas cortas antes de empezar. Si no es decisivo, supón y deja el supuesto escrito.\n"
        ."2. No inventes funcionalidades que el texto no sugiera. Cada requerimiento debe ser verificable y llevar un criterio de aceptación medible (cifras, tiempos, resultados observables).\n"
        ."3. Agrega los no funcionales razonables para el caso: seguridad, rendimiento, disponibilidad, usabilidad, integración, documentación.\n"
        ."4. Estima las horas de cada uno y dime que son estimadas.\n"
        ."5. Entrégame UNA tabla dentro de un bloque de código, separada por tabulaciones, con estas columnas exactas en la primera fila:\n"
        ."Tipo | Código | Requerimiento | Descripción | Criterio de aceptación | Prioridad | Categoría | Horas\n"
        ."   - Tipo: Funcional o No funcional. Códigos RF-01, RF-02… y RNF-01…\n"
        ."   - Prioridad: Alta, Media o Baja.\n"
        ."   - Categoría: solo para los no funcionales (Seguridad, Rendimiento, Disponibilidad, Usabilidad, Integración, Compatibilidad, Documentación).\n"
        ."   - Sin saltos de línea ni tabulaciones dentro del texto de una celda.\n"
        ."6. Al final, dame de 3 a 5 puntos que conviene confirmar con quien pidió el desarrollo.\n\n"
        ."Mi necesidad:\n";

    public function __construct(protected ?User $usuario = null)
    {
        $this->usuario ??= auth()->user();
    }

    protected static function norm(mixed $s): string
    {
        return Texto::encabezado($s);
    }

    protected static function txt(mixed $v, int $max): string
    {
        return mb_substr(trim((string) $v), 0, $max);
    }

    protected static function error(string $m, string $campo = 'texto'): never
    {
        throw ValidationException::withMessages([$campo => $m]);
    }

    /** reqCsv_: CSV con comillas y separador dado. */
    public static function csv(string $t, string $sep): array
    {
        $rows = [];
        $row = [];
        $cur = '';
        $q = false;
        $n = mb_strlen($t);
        $ch = preg_split('//u', $t, -1, PREG_SPLIT_NO_EMPTY);
        for ($i = 0; $i < $n; $i++) {
            $c = $ch[$i];
            if ($q) {
                if ($c === '"') {
                    if (($ch[$i + 1] ?? '') === '"') {
                        $cur .= '"';
                        $i++;
                    } else {
                        $q = false;
                    }
                } else {
                    $cur .= $c;
                }
            } elseif ($c === '"' && $cur === '') {
                $q = true;
            } elseif ($c === $sep) {
                $row[] = $cur;
                $cur = '';
            } elseif ($c === "\n" || $c === "\r") {
                if ($c === "\r" && ($ch[$i + 1] ?? '') === "\n") {
                    $i++;
                }
                $row[] = $cur;
                $cur = '';
                $rows[] = $row;
                $row = [];
            } else {
                $cur .= $c;
            }
        }
        if ($cur !== '' || $row) {
            $row[] = $cur;
            $rows[] = $row;
        }

        return array_values(array_filter($rows, fn ($r) => (bool) array_filter($r, fn ($x) => trim((string) $x) !== '')));
    }

    /** reqSeparador_: tabulación, punto y coma o coma, según la primera línea. */
    public static function separador(string $t): string
    {
        $l = preg_split('/\r?\n/', $t)[0] ?? '';
        $tab = substr_count($l, "\t");
        $pc = substr_count($l, ';');
        $co = substr_count($l, ',');

        return $tab >= 1 && $tab >= $pc && $tab >= $co ? "\t" : ($pc >= $co ? ';' : ',');
    }

    /** reqMeta_: líneas «Proyecto: …», «Compañía: …» antes de la tabla. */
    public static function meta(string $texto): array
    {
        $lineas = preg_split('/\r?\n/', preg_replace('/^\x{FEFF}/u', '', $texto));
        $meta = [];
        $i = 0;
        for (; $i < count($lineas); $i++) {
            if (trim($lineas[$i]) === '') {
                continue;
            }
            if (! preg_match('/^\s*#?\s*([A-Za-zÁÉÍÓÚáéíóúñÑ ]{3,30}?)\s*[:=]\s*(.*)$/u', $lineas[$i], $m)) {
                break;
            }
            $k = self::norm($m[1]);
            $hallado = false;
            foreach (self::META as [$campo, $re]) {
                if (preg_match($re, $k)) {
                    $meta[$campo] = trim($m[2]);
                    $hallado = true;
                }
            }
            if (! $hallado) {
                break;
            }
        }

        return ['meta' => $meta, 'resto' => implode("\n", array_slice($lineas, $i))];
    }

    /** docsFechaIso_ (gs:4875). */
    protected static function fechaIso(string $s): string
    {
        if (preg_match('/(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})/', $s, $m)) {
            [$d, $mes] = [(int) $m[1], (int) $m[2]];
            if ($mes > 12 && $d <= 12) {
                [$d, $mes] = [$mes, $d];
            }
            if ($mes >= 1 && $mes <= 12 && $d >= 1 && $d <= 31) {
                return sprintf('%s-%02d-%02d', $m[3], $mes, $d);
            }
        }

        return preg_match('/(\d{4})-(\d{2})-(\d{2})/', $s, $m) ? $m[0] : '';
    }

    /** reqSugerido_: valores para el formulario (lo declarado en el encabezado manda). */
    public static function sugerido(array $meta, array $reqs, string $texto): array
    {
        $s = [];
        $n = self::norm($texto);
        if (! empty($meta['Nombre'])) {
            $s['Nombre'] = self::txt($meta['Nombre'], 120);
        } else { // las dos palabras más repetidas en los títulos
            $cuenta = $orig = [];
            foreach ($reqs as $q) {
                if ($q['Tipo'] !== 'Funcional') {
                    continue;
                }
                foreach (preg_split('/[^A-Za-zÁÉÍÓÚáéíóúñÑ]+/u', $q['Titulo'], -1, PREG_SPLIT_NO_EMPTY) as $w) {
                    $k = self::norm($w);
                    if (mb_strlen($k) < 5 || preg_match(self::NO_NOMBRE, $k)) {
                        continue;
                    }
                    $cuenta[$k] = ($cuenta[$k] ?? 0) + 1;
                    $orig[$k] ??= mb_strtolower($w);
                }
            }
            $keys = array_keys($cuenta);
            usort($keys, fn ($a, $b) => $cuenta[$b] <=> $cuenta[$a]); // usort es estable: a igual cuenta, el orden de aparición
            $top = array_slice($keys, 0, 2);
            if ($top) {
                $nom = implode(' ', array_map(fn ($k) => $orig[$k], $top));
                $s['Nombre'] = mb_strtoupper(mb_substr($nom, 0, 1)).mb_substr($nom, 1);
                $s['NombreSugerido'] = true;
            }
        }
        $emp = '';
        foreach (PlataformaTiCatalogo::EMPRESAS as $e) {
            if (str_contains(self::norm($meta['Empresa'] ?? ''), self::norm(explode(' ', $e)[0]))) {
                $emp = $e;
            }
        }
        if (! $emp && empty($meta['Empresa'])) {
            $mejor = 0;
            foreach (PlataformaTiCatalogo::EMPRESAS as $e) {
                $c = substr_count($n, self::norm(explode(' ', $e)[0]));
                if ($c > $mejor) {
                    [$mejor, $emp] = [$c, $e];
                }
            }
        }
        if ($emp) {
            $s['Empresa'] = $emp;
        }
        foreach (PlataformaTiCatalogo::LINEAS_PROYECTO as $l) {
            if (self::norm($l) === self::norm($meta['Linea'] ?? '')) {
                $s['Linea'] = $l;
            }
        }
        foreach (PlataformaTiCatalogo::PRIORIDADES as $l) {
            if (self::norm($l) === self::norm($meta['Prioridad'] ?? '')) {
                $s['Prioridad'] = $l;
            }
        }
        if (! empty($meta['Responsable'])) {
            $s['Responsable'] = $meta['Responsable'];
        }
        $fc = ! empty($meta['Compromiso']) ? self::fechaIso($meta['Compromiso']) : '';
        if ($fc) {
            $s['Compromiso'] = $fc;
        }
        if (! empty($meta['Descripcion'])) {
            $s['Descripcion'] = self::txt($meta['Descripcion'], 300);
        }
        if (! empty($meta['Enlace'])) {
            $s['Enlace'] = $meta['Enlace'];
        }

        return $s;
    }

    /** reqParse_: texto pegado o CSV → requerimientos limpios + avisos. */
    public static function parsear(string $texto): array
    {
        $mt = self::meta($texto);
        $t = preg_replace('/^\x{FEFF}/u', '', (string) $mt['resto']);
        if (trim($t) === '') {
            self::error('Pega los requerimientos desde la plantilla (con la fila de encabezados) o sube el CSV.');
        }
        $filas = self::csv($t, self::separador($t));
        $cab = array_map(fn ($x) => self::norm($x), array_shift($filas) ?? []);
        $idx = [];
        foreach (self::COLUMNAS as [$k, $re]) {
            foreach ($cab as $i => $c) {
                if (! isset($idx[$k]) && preg_match($re, $c)) {
                    $idx[$k] = $i;
                    break;
                }
            }
        }
        if (! isset($idx['titulo'])) {
            self::error('No encontré la columna “Requerimiento”. Pega también la fila de encabezados de la plantilla.');
        }
        $avisos = $out = [];
        $cont = ['F' => 0, 'N' => 0];
        $vistos = [];
        $cel = fn ($r, $k) => isset($idx[$k]) ? trim((string) ($r[$idx[$k]] ?? '')) : '';
        foreach ($filas as $n => $r) {
            $titulo = $cel($r, 'titulo');
            if ($titulo === '' || preg_match('/^ejemplo\b/i', $titulo)) {
                continue;
            }
            $tipoTxt = self::norm($cel($r, 'tipo'));
            $cod = mb_strtoupper($cel($r, 'codigo'));
            $nf = preg_match('/^no\b|^nf|^rnf|no func/', $tipoTxt) || ($tipoTxt === '' && preg_match('/^RNF/', $cod));
            $tipo = $nf ? 'No funcional' : 'Funcional';
            if ($tipoTxt === '' && ! preg_match('/^RN?F/', $cod)) {
                $avisos[] = 'Fila '.($n + 2).': sin tipo, la tomé como Funcional.';
            }
            $pr = self::norm($cel($r, 'prioridad'));
            $prio = preg_match('/alta|high|critic|must|esencial|obligatori/', $pr) ? 'Alta' : (preg_match('/baja|low|could|deseable/', $pr) ? 'Baja' : 'Media');
            $hs = str_replace(',', '.', $cel($r, 'horas'));
            $horas = is_numeric($hs) ? (float) $hs : 0;
            $cont[$nf ? 'N' : 'F']++;
            if ($cod === '' || isset($vistos[$cod])) {
                if ($cod !== '' && isset($vistos[$cod])) {
                    $avisos[] = 'Fila '.($n + 2).': el código '.$cod.' estaba repetido, le puse uno nuevo.';
                }
                $cod = ($nf ? 'RNF-' : 'RF-').str_pad((string) $cont[$nf ? 'N' : 'F'], 2, '0', STR_PAD_LEFT);
            }
            $vistos[$cod] = 1;
            $q = ['Codigo' => self::txt($cod, 20), 'Tipo' => $tipo, 'Titulo' => self::txt($titulo, 160), 'Descripcion' => self::txt($cel($r, 'descripcion'), 600),
                'Criterio' => self::txt($cel($r, 'criterio'), 400), 'Prioridad' => $prio, 'Categoria' => self::txt($cel($r, 'categoria'), 40), 'Horas' => min(500, max(0, $horas))];
            if ($q['Descripcion'] === '' && $q['Criterio'] === '') {
                $avisos[] = $q['Codigo'].' no tiene descripción ni criterio de aceptación: conviene completarlo antes de desarrollar.';
            }
            $out[] = $q;
        }
        if (! $out) {
            self::error('No encontré requerimientos con nombre. Recuerda que las filas de ejemplo se ignoran.');
        }
        if (count($out) > self::MAXIMO) {
            self::error('Son '.count($out).' requerimientos; el máximo por carga es '.self::MAXIMO.'. Divídelos en dos cargas.');
        }
        if (! $cont['N']) {
            $avisos[] = 'No hay requerimientos no funcionales (seguridad, rendimiento, disponibilidad…). Revisa si faltan.';
        }

        return ['reqs' => $out, 'nf' => $cont['N'], 'f' => $cont['F'], 'avisos' => array_slice($avisos, 0, 30), 'meta' => $mt['meta']];
    }

    /** reqTareas_: una tarea por requerimiento (+ las estándar). */
    public static function tareas(array $reqs, array $op): array
    {
        $hDef = isset($op['horas']) && is_numeric($op['horas']) ? max(0, (float) $op['horas']) : 8;
        $ts = [];
        $std = ! empty($op['estandar']);
        if ($std) {
            foreach (array_slice(self::ESTANDAR, 0, 2) as $e) {
                $ts[] = ['Fase' => $e['Fase'], 'Titulo' => $e['Titulo'], 'HorasEst' => $e['Horas'], 'Prioridad' => 'Media', 'req' => null, 'Descripcion' => ''];
            }
        }
        foreach ($reqs as $q) {
            $nf = $q['Tipo'] === 'No funcional';
            $fase = $nf ? (self::CATEGORIA_FASE[self::norm($q['Categoria'])] ?? 'Pruebas') : 'Desarrollo';
            $ts[] = ['Fase' => $fase, 'Titulo' => '['.$q['Codigo'].'] '.($nf ? 'Cumplir y validar: ' : '').$q['Titulo'], 'HorasEst' => $q['Horas'] ?: $hDef, 'Prioridad' => $q['Prioridad'], 'req' => $q,
                'Descripcion' => implode("\n", array_filter([$q['Descripcion'], $q['Criterio'] ? 'Criterio de aceptación: '.$q['Criterio'] : '', $q['Categoria'] ? 'Categoría: '.$q['Categoria'] : '']))];
        }
        if ($std) {
            foreach (array_slice(self::ESTANDAR, 2) as $e) {
                $ts[] = ['Fase' => $e['Fase'], 'Titulo' => $e['Titulo'], 'HorasEst' => $e['Horas'], 'Prioridad' => 'Media', 'req' => null, 'Descripcion' => ''];
            }
        }

        return $ts;
    }

    protected static function opciones(array $op): array
    {
        return ['estandar' => ! array_key_exists('estandar', $op) || filter_var($op['estandar'], FILTER_VALIDATE_BOOLEAN),
            'horas' => array_key_exists('horas', $op) && $op['horas'] !== '' ? $op['horas'] : 8,
            'asignar' => filter_var($op['asignar'] ?? false, FILTER_VALIDATE_BOOLEAN), 'enlace' => trim((string) ($op['enlace'] ?? ''))];
    }

    /** api_reqPrevia. */
    public function previa(string $texto, array $opciones = []): array
    {
        $p = self::parsear($texto);
        $ts = self::tareas($p['reqs'], self::opciones($opciones));
        $fases = [];
        foreach ($ts as $t) {
            $fases[$t['Fase']] = ($fases[$t['Fase']] ?? 0) + 1;
        }
        $sug = self::sugerido($p['meta'], $p['reqs'], $texto);
        if (! empty($sug['Responsable'])) { // el responsable del encabezado se busca en el equipo por correo o nombre
            $q = mb_strtolower($sug['Responsable']);
            $sug['Responsable'] = ProyectosServicio::equipo()->filter(fn ($u) => $u['email'] === $q || str_contains(mb_strtolower($u['nombre']), $q))->keys()->first();
        }

        return ['sugerido' => array_filter($sug, fn ($v) => $v !== null && $v !== ''), 'reqs' => $p['reqs'], 'f' => $p['f'], 'nf' => $p['nf'], 'avisos' => $p['avisos'],
            'tareas' => count($ts), 'horas' => array_sum(array_column($ts, 'HorasEst')), 'fases' => $fases];
    }

    /**
     * api_reqCrear: proyecto Planeado + tareas Por hacer + requerimientos + documento «Requerimientos · nombre» si hay enlace.
     *
     * @param  array  $proyecto  Nombre, Empresa, Linea, Responsable (users.id), Prioridad, Compromiso, Descripcion
     */
    public function crear(array $proyecto, string $texto, array $opciones = []): array
    {
        $p = self::parsear($texto);
        $op = self::opciones($opciones);
        $nombre = self::txt($proyecto['Nombre'] ?? '', 120);
        if ($nombre === '') {
            self::error('Escribe el nombre del proyecto.', 'Nombre');
        }
        $empresa = (string) ($proyecto['Empresa'] ?? '');
        if (! in_array($empresa, PlataformaTiCatalogo::EMPRESAS, true)) {
            self::error('Selecciona una compañía válida.', 'Empresa');
        }
        $enlace = $op['enlace'];
        if ($enlace !== '' && ! preg_match('/^https:\/\//i', $enlace)) {
            self::error('El enlace del documento debe empezar por https://', 'enlace');
        }

        return DB::transaction(function () use ($p, $op, $nombre, $empresa, $enlace, $proyecto) {
            $dup = Proyecto::whereRaw('lower("TIPR_NOMBRE") = ?', [mb_strtolower($nombre)])->where('TIPR_EMPRESA', $empresa)
                ->whereNotIn('TIPR_ESTADO', ['Completado', 'Cancelado'])->lockForUpdate()->first();
            if ($dup) {
                self::error('Ya existe el proyecto “'.$nombre.'” ('.$dup->codigo.') en '.$empresa.'. Cambia el nombre o cárgalo allí.', 'Nombre');
            }
            $desc = trim(self::txt($proyecto['Descripcion'] ?? '', 400).($enlace ? "\nDocumento de requerimientos: ".$enlace : ''));
            $svc = new ProyectosServicio($this->usuario);
            $yo = (int) ($this->usuario->id ?? 0);
            $proy = $svc->guardarProyecto(['Nombre' => $nombre, 'Empresa' => $empresa, 'Linea' => $proyecto['Linea'] ?? '',
                'Responsable' => ($proyecto['Responsable'] ?? '') ?: (ProyectosServicio::equipo()->has($yo) ? $yo : null),
                'Estado' => 'Planeado', 'Prioridad' => $proyecto['Prioridad'] ?? 'Media', 'Compromiso' => $proyecto['Compromiso'] ?? '', 'Descripcion' => $desc]);
            $ts = self::tareas($p['reqs'], $op);
            $guardados = 0;
            foreach ($ts as $t) {
                $tarea = $svc->guardarTarea(['ProyectoID' => $proy->TIPR_ID, 'Titulo' => self::txt($t['Titulo'], 200), 'Fase' => $t['Fase'], 'HorasEst' => $t['HorasEst'], 'Prioridad' => $t['Prioridad'],
                    'Descripcion' => $t['Descripcion'], 'Responsable' => $op['asignar'] ? $proy->TIPR_RESPONSABLE : null, 'Estado' => 'Por hacer']);
                if ($t['req']) {
                    $q = $t['req'];
                    Requerimiento::create(['TIPR_ID' => $proy->TIPR_ID, 'TIPT_ID' => $tarea->TIPT_ID, 'TIRQ_CODIGO' => $q['Codigo'], 'TIRQ_TIPO' => $q['Tipo'], 'TIRQ_TITULO' => $q['Titulo'],
                        'TIRQ_DESCRIPCION' => $q['Descripcion'] ?: null, 'TIRQ_CRITERIO' => $q['Criterio'] ?: null, 'TIRQ_PRIORIDAD' => $q['Prioridad'], 'TIRQ_CATEGORIA' => $q['Categoria'] ?: null]);
                    $guardados++;
                }
            }
            $doc = null;
            if ($enlace) {
                $doc = Documento::create(['TIDO_NOMBRE' => mb_substr('Requerimientos · '.$nombre, 0, 200), 'TIDO_TIPO' => 'Requerimientos', 'TIDO_EMPRESA' => $empresa,
                    'EMPL_ID' => ConfiguracionTiServicio::emplId($empresa), 'TIDO_TODAS' => false, 'TIDO_FECHA' => ProyectosServicio::hoy(), 'TIDO_ENLACE' => mb_substr($enlace, 0, 500),
                    'TIDO_ESTADO' => 'Vigente', 'TIDO_ETIQUETAS' => 'proyecto '.$proy->codigo, 'TIDO_RESPONSABLE' => $proy->TIPR_RESPONSABLE,
                    'TIDO_RESPONSABLECORREO' => $proy->TIPR_RESPONSABLECORREO, 'TIDO_ORIGEN' => 'manual'])->TIDO_ID;
            }
            event(new ProyectoCreadoDesdeRequerimientos($proy, count($ts), $guardados));

            return ['proyecto' => $proy->TIPR_ID, 'codigo' => $proy->codigo, 'tareas' => count($ts), 'requerimientos' => $guardados,
                'horas' => array_sum(array_column($ts, 'HorasEst')), 'documento' => $doc];
        });
    }

    /** api_reqList: requerimientos del proyecto con el estado de su tarea. */
    public static function lista(Proyecto $p): array
    {
        $tareas = Tarea::where('TIPR_ID', $p->TIPR_ID)->get()->keyBy('TIPT_ID');
        $filas = Requerimiento::where('TIPR_ID', $p->TIPR_ID)->orderBy('TIRQ_ID')->get()->map(function ($q) use ($tareas) {
            $t = $q->TIPT_ID ? $tareas->get($q->TIPT_ID) : null;

            return ['id' => $q->TIRQ_ID, 'Codigo' => $q->TIRQ_CODIGO, 'Tipo' => $q->TIRQ_TIPO, 'Titulo' => $q->TIRQ_TITULO, 'Descripcion' => $q->TIRQ_DESCRIPCION,
                'Criterio' => $q->TIRQ_CRITERIO, 'Prioridad' => $q->TIRQ_PRIORIDAD, 'Categoria' => $q->TIRQ_CATEGORIA,
                'TareaID' => $t?->codigo, 'tareaId' => $t?->TIPT_ID, 'estado' => $t ? $t->TIPT_ESTADO : 'Sin tarea', 'tareaTitulo' => $t?->TIPT_NOMBRE];
        })->all();
        $hechos = count(array_filter($filas, fn ($q) => $q['estado'] === 'Hecha'));

        return ['filas' => $filas, 'hechos' => $hechos, 'total' => count($filas), 'pct' => $filas ? (int) round($hechos / count($filas) * 100) : 0];
    }

    /** api_reqPlantilla: CSV con BOM, separado por punto y coma; las filas de ejemplo se ignoran al cargar. */
    public static function plantilla(): string
    {
        $f = [['Tipo', 'Código', 'Requerimiento', 'Descripción', 'Criterio de aceptación', 'Prioridad', 'Categoría', 'Horas'],
            ['Funcional', 'RF-01', 'EJEMPLO: Cargar novedades desde Excel', 'El usuario sube un archivo y el sistema crea las novedades.', 'Archivo con 500 filas se procesa sin error y muestra el resumen', 'Alta', '', '16'],
            ['No funcional', 'RNF-01', 'EJEMPLO: Tiempo de respuesta', 'Las consultas principales responden rápido.', 'El 95 % de las consultas responden en menos de 3 segundos', 'Media', 'Rendimiento', '8'],
            ['No funcional', 'RNF-02', 'EJEMPLO: Control de acceso', 'Solo usuarios autorizados ven la información.', 'Cada rol solo ve lo que le corresponde, con registro de accesos', 'Alta', 'Seguridad', '8']];
        $esc = fn ($v) => preg_match('/[",;\n]/', (string) $v) ? '"'.str_replace('"', '""', (string) $v).'"' : (string) $v;

        return "\u{FEFF}".implode("\r\n", array_map(fn ($r) => implode(';', array_map($esc, $r)), $f));
    }
}
