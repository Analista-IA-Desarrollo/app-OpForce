<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UploadDataControlador extends Controller
{
    protected $route = 'app.upload';

    protected $vista = 'nucleo::configuracion.carga-datos';

    private $logs = [];

    public function __construct()
    {
        // parent::__construct();
        $this->middleware('auth');
        $this->middleware('permission:app-upload');
    }

    /**
     * Muestra formulario para carga de archivo al servidor.
     *
     * @return Response
     */
    public function upload()
    {
        $this->validate(request(), [
            'archivo' => ['required', 'file'],
        ]);

        if (request()->file('archivo')->isValid()) {
            $file = request()->file('archivo');
            $book = IOFactory::load($file->getRealPath());

            for ($i = 0; $i < $book->getSheetCount(); $i++) {
                $sheet = $book->getSheet($i);
                $table = strtoupper($sheet->getTitle());
                if ($motivo = $this->tablaNoPermitida($table)) {
                    $this->logs['error'][] = 'Hoja «'.$sheet->getTitle().'» omitida: '.$motivo;

                    continue;
                }
                $this->crearRegistros($table, $sheet->toArray());
            }
        }

        return redirect()->back()->with($this->logs)->withInput()->send();
    }

    /**
     * Auditoría 2026-12: el título de la hoja decide la tabla del insert. Se rechazan nombres que no sean
     * identificadores simples (sin esquema ni comillas) y las tablas de seguridad (usuarios, roles, permisos,
     * sesiones, tokens, auditoría, colas, migraciones, caché). Si config('seguridad.carga_datos.tablas_permitidas')
     * tiene valores, solo se aceptan esas. Devuelve el motivo del rechazo o null.
     */
    protected function tablaNoPermitida(string $table): ?string
    {
        if (! preg_match('/^[A-Za-z][A-Za-z0-9_]{0,62}$/', $table)) {
            return 'el nombre de la hoja debe ser el nombre de una tabla (letras, números y _).';
        }
        $t = strtolower($table);

        $bloqueadas = array_merge(
            ['users', 'sessions', 'roles', 'permissions', 'personal_access_tokens', 'audits', 'jobs', 'job_batches', 'failed_jobs', 'migrations', 'reports', 'report_role'],
            array_map('strtolower', array_values((array) config('permission.table_names', []))),
            [strtolower((string) config('audit.drivers.database.table', 'audits'))]
        );
        $prefijos = ['password_reset', 'model_has_', 'role_has_', 'cache', 'oauth_', 'telescope_'];
        if (in_array($t, $bloqueadas, true) || Str::startsWith($t, $prefijos)) {
            return 'la tabla '.$table.' es de seguridad y no se puede cargar desde Excel.';
        }

        $permitidas = array_map('strtolower', (array) config('seguridad.carga_datos.tablas_permitidas', []));
        if ($permitidas && ! in_array($t, $permitidas, true)) {
            return 'la tabla '.$table.' no está en la lista de tablas permitidas para carga (SEGURIDAD_CARGA_TABLAS).';
        }

        return null;
    }

    /**
     * Crea registros en la tabla masivamente. Almacena el log en la variable $logs
     *
     * @param  string  $table
     * @param  array  $rows
     * @return void
     */
    protected function crearRegistros($table, $rows)
    {
        $encabezados = array_shift($rows);
        // Auditoría 2026-12: los encabezados son nombres de columna: solo identificadores simples.
        foreach ((array) $encabezados as $col) {
            if (! is_string($col) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,62}$/', $col)) {
                $this->logs['error'][] = 'Tabla '.$table.' > encabezado de columna no válido: «'.mb_substr((string) $col, 0, 64).'».';

                return;
            }
        }
        foreach (array_chunk($rows, 100) as $rows_chunk) {
            try {
                foreach ($rows_chunk as &$row) {
                    $row = array_combine($encabezados, $row);
                }
                \DB::table($table)->insert($rows_chunk);
                $this->logs['success'][] = count($rows_chunk).' registros creados en '.$table.'.';
            } catch (\Exception $e) {
                $strErr = 'Tabla '.$table.' > ';
                if ($e instanceof QueryException or $e instanceof \PDOException) {
                    $strErr = $strErr.$e->getPrevious()->errorInfo[2];
                } else {
                    $strErr = $strErr.$e->getMessage();
                }

                $this->logs['error'][] = $strErr;
            }
        }
    }
}
