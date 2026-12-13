<?php

namespace App\Http\Controllers;

use Auth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Schema;

/**
 * Base de los controladores CRUD (patrón «método plantilla»): index, create, store, edit, update y destroy
 * funcionan solos; cada módulo solo define $route, $class, $vista y, si hace falta, sobreescribe
 * getArrays(), beforeSave(), afterSave(), preDestroy()…
 * La lógica está repartida en Concerns/: GuardaRegistros, EliminaRegistros y BotonesDeAcciones.
 */
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
    use Concerns\BotonesDeAcciones, Concerns\EliminaRegistros, Concerns\GuardaRegistros;

    protected $nameClass;

    /** Carpeta de vistas del módulo (ver vista()). */
    protected $vista;

    /**
     * Permite habilitar botones sin requerir el permiso.
     *
     * @var array
     */
    protected $enableButtons = [];

    public function __construct($requireAuth = true)
    {
        if ($requireAuth) {
            $this->middleware('auth');
            // $this->middleware('auth.session');
        }

        if (property_exists($this, 'class')) {
            if (! isset($this->nameClass)) {
                $this->nameClass = strtolower(last(explode('\\', basename($this->class))));
            }
            $this->middleware('permission:'.$this->nameClass.'-index,web', ['only' => ['index', 'getData']]);
            $this->middleware('permission:'.$this->nameClass.'-create,web', ['only' => ['create', 'store']]);
            $this->middleware('permission:'.$this->nameClass.'-edit,web', ['only' => ['edit', 'update']]);
            $this->middleware('permission:'.$this->nameClass.'-delete,web', ['only' => ['destroy']]);
        }
    }

    /**
     * Obtiene datos para select2 con ajax.
     *
     * @return json
     */
    public function ajax()
    {
        $model = request()->input('model');
        $primaryKey = request()->input('key');
        $aliasPrimaryKey = request()->input('aliasKey') ?? 'id';
        $father = request()->input('father');
        $id = request()->input('id') ?? null;
        $filter = request()->input('q');
        $where = json_decode(urldecode(request()->input('w')), true);
        $order = request()->input('order');

        if (! isset($model)) {
            return response()->json(['data' => 'Modelo no definido']);
        }

        $model = class_exists($model) ? get_model($model) : get_model('App\\Models\\'.$model);

        // Seguridad (auditoría 2026-12): solo modelos Eloquent de la app, y columnas que existan en su
        // tabla y no sean secretas. Antes cualquier usuario con sesión leía cualquier columna (p. ej. los
        // hashes de users.password) e inyectaba SQL por «column» (va dentro de DB::raw en expression_concat).
        $model = ltrim((string) $model, '\\');
        abort_unless(
            str_starts_with($model, 'App\\') && class_exists($model) && is_subclass_of($model, Model::class),
            404
        );

        $primaryKey = isset($primaryKey) ? $primaryKey : $model::getPrimaryKey();
        $filterKey = $model::getFilterKey();

        $column = request()->has('column')
            ? explode(',', request()->input('column'))
            : [$filterKey];
        $aliasColumns = isset($father) ? $filterKey : 'text';

        $this->validarColumnasAjax($model, array_merge(
            $column,
            [$primaryKey, $aliasColumns],
            isset($father) ? [$father] : [],
            is_array($where) ? array_keys($where) : []
        ));
        // El alias solo nombra la columna de salida: basta con que sea un identificador simple
        abort_unless(preg_match('/^[A-Za-z0-9_]{1,64}$/', (string) $aliasPrimaryKey), 422);
        if (isset($order) && ! in_array(strtolower((string) $order), ['asc', 'desc'], true)) {
            abort(422);
        }
        $columns = expression_concat($column, $aliasColumns);

        $query = $model::select([$primaryKey.' as '.$aliasPrimaryKey, $columns]);

        if ($filter !== 'all') {
            foreach ($column as $c) {
                $query->orWhere($c, 'like', '%'.mb_strtoupper($filter).'%');
            }
        }

        if (isset($father)) {
            $query->where($father, $id);
        }

        if ($where && is_array($where)) {
            foreach ($where as $col => $value) {
                $query->where($col, '=', $value);
            }

        }

        if (isset($order)) {
            $query->orderBy($primaryKey, $order);
        }

        $data = $filter === 'all' ? $query->get() : $query->paginate(30);

        return response()->json($data);
    }

    /**
     * Comprueba los nombres de columna que llegan a ajax(): identificador simple, existente en la tabla
     * del modelo y que no sea un secreto (ocultos del modelo, contraseñas, tokens).
     */
    protected function validarColumnasAjax(string $model, array $nombres): void
    {
        $instancia = new $model;
        $existentes = array_map('strtolower', Schema::getColumnListing($instancia->getTable()));
        $ocultos = array_map('strtolower', $instancia->getHidden());

        foreach ($nombres as $nombre) {
            if ($nombre === null || $nombre === 'text') {
                continue;
            }
            $n = (string) $nombre;
            $bajo = strtolower($n);
            $valido = preg_match('/^[A-Za-z0-9_]{1,64}$/', $n)
                && ($existentes === [] || in_array($bajo, $existentes, true))
                && ! in_array($bajo, $ocultos, true)
                && ! preg_match('/pass|token|secret|clave|hash|remember/i', $n);
            abort_unless($valido, 422);
        }
    }

    /**
     * Verifica que los campos requeridos para el Datatable por ajax se encuentren definidos.
     *
     * @return json
     */
    public function initDatatable()
    {
        if (! (request()->has('length') && request()->has('start'))) {
            request()->merge(['length' => 10, 'start' => 0]);
        }
    }

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    /**
     * Nombre de la vista de este controlador. Por defecto coincide con el nombre de la
     * ruta; los módulos reorganizados definen $vista con su carpeta en
     * resources/views/modulos/... (las URL y los nombres de ruta no cambian).
     */
    protected function vista(string $sufijo): string
    {
        $base = $this->vista ?? $this->route;

        // 'tableros::' (raíz de las vistas de un módulo) no lleva punto: 'tableros::dashboard'
        return str_ends_with($base, '::') ? $base.$sufijo : $base.'.'.$sufijo;
    }

    public function index($trash = false)
    {
        return view($this->vista('index'), ['route' => $this->route, 'trash' => $trash]);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        return ['route' => $this->route];
    }

    /**
     * Muestra el formulario para crear un nuevo registro.
     *
     * @return Response
     */
    public function create()
    {
        return view($this->vista('create'), $this->getArrays());
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store()
    {
        self::storeModel();
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $class = get_model($this->class);
        ${$this->nameClass} = (new $class)::findOrFail($id);

        return view($this->vista('edit'), compact($this->nameClass) + $this->getArrays());
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        self::updateModel($id);
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        self::destroyModel($id);
    }
}
