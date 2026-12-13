<?php

namespace App\Nucleo\Backend\Controladores\Navegacion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Servicios\Navegacion\MenuNavegacionServicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Sistema › Menú: el administrador edita el menú que se ve (macroproceso › proceso › área › opción).
 * Guarda en la tabla NAVEGACION; al guardar se limpia la caché y el cambio se ve de inmediato.
 */
class MenuNavegacionControlador extends Controller
{
    /** Tipo => tipos de padre permitidos (null = raíz). */
    private const PADRES = [
        'macro' => [null],
        'proceso' => ['macro'],
        'area' => ['proceso', null],
        'opcion' => ['area'],
        'seccion' => [null],
    ];

    public function index($trash = false)
    {
        $nodos = DB::table(MenuNavegacionServicio::TABLA)->orderBy('NAVE_ORDEN')->orderBy('NAVE_ID')->get();
        $permisos = DB::table('permissions')->orderBy('name')->get(['id', 'name', 'display_name']);
        $nombrePermiso = $permisos->pluck('name', 'id');

        $hijos = $nodos->groupBy(fn ($n) => (int) $n->NAVE_PADRE);
        $arbol = function (int $padre) use (&$arbol, $hijos, $nombrePermiso) {
            return $hijos->get($padre, collect())->where('NAVE_TIPO', '!=', 'seccion')->map(fn ($n) => [
                'id' => $n->NAVE_ID,
                'tipo' => $n->NAVE_TIPO,
                'clave' => $n->NAVE_CLAVE,
                'nombre' => $n->NAVE_NOMBRE,
                'icono' => $n->NAVE_ICONO,
                'color' => $n->NAVE_COLOR,
                'descripcion' => $n->NAVE_DESCRIPCION,
                'url' => $n->NAVE_URL,
                'seccion' => $n->NAVE_SECCION,
                'perm_id' => $n->PERM_ID,
                'permiso' => $n->PERM_ID ? ($nombrePermiso[$n->PERM_ID] ?? '¿?') : null,
                'activo' => (bool) $n->NAVE_ACTIVO,
                'datos' => json_decode($n->NAVE_DATOS ?? '[]', true) ?: [],
                'hijos' => $arbol($n->NAVE_ID)->values()->all(),
            ])->values();
        };

        return view('nucleo::navegacion.menu-editor', [
            'arbol' => $arbol(0)->all(),
            'secciones' => $nodos->where('NAVE_TIPO', 'seccion')->values(),
            'permisos' => $permisos,
            'activo' => MenuNavegacionServicio::activo(),
        ]);
    }

    /** Crea (POST) o actualiza (PUT {id}) un nodo. */
    public function guardar(Request $request, ?int $id = null)
    {
        $actual = $id ? DB::table(MenuNavegacionServicio::TABLA)->where('NAVE_ID', $id)->first() : null;
        abort_if($id && ! $actual, 404);
        $tipo = $actual->NAVE_TIPO ?? $request->input('tipo');

        $v = $request->validate([
            'tipo' => [$id ? 'nullable' : 'required', Rule::in(array_keys(self::PADRES))],
            'padre' => ['nullable', 'integer'],
            'nombre' => ['required', 'string', 'max:150'],
            'clave' => [$tipo === 'opcion' ? 'nullable' : 'required', 'nullable', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9-]*$/',
                Rule::unique(MenuNavegacionServicio::TABLA, 'NAVE_CLAVE')->where('NAVE_TIPO', $tipo)->ignore($id, 'NAVE_ID')],
            'icono' => ['nullable', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:20'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'url' => [$tipo === 'opcion' ? 'required' : 'nullable', 'nullable', 'string', 'max:255'],
            'seccion' => ['nullable', 'string', 'max:40'],
            'perm_id' => ['nullable', 'integer', 'exists:permissions,id'],
            'activo' => ['nullable', 'boolean'],
            'corto' => ['nullable', 'string', 'max:60'],
            'prefijos' => ['nullable', 'string', 'max:2000'],
            'principal' => ['nullable', 'boolean'],
        ], [], ['clave' => 'clave', 'url' => 'dirección (URL)']);

        $padre = $request->has('padre') ? ((int) $request->input('padre') ?: null) : ($actual->NAVE_PADRE ?? null);
        $this->validarPadre($tipo, $padre);

        // Propiedades extra (NAVE_DATOS): se conservan las que no se editan aquí.
        $datos = json_decode($actual->NAVE_DATOS ?? '[]', true) ?: [];
        if ($tipo === 'proceso') {
            $datos['short'] = $v['corto'] ?? null;
        }
        if ($tipo === 'area') {
            $datos['prefixes'] = collect(preg_split('/[\s,]+/', (string) ($v['prefijos'] ?? '')))->map(fn ($p) => trim($p, '/ '))->filter()->values()->all();
        }
        if ($tipo === 'opcion') {
            $datos['primary'] = (bool) ($v['principal'] ?? false);
        }
        $datos = array_filter($datos, fn ($x) => $x !== null && $x !== [] && $x !== false && $x !== '');

        $fila = [
            'NAVE_PADRE' => $padre,
            'NAVE_NOMBRE' => $v['nombre'],
            'NAVE_CLAVE' => $tipo === 'opcion' ? null : ($v['clave'] ?? null),
            'NAVE_ICONO' => $v['icono'] ?? null,
            'NAVE_COLOR' => $v['color'] ?? null,
            'NAVE_DESCRIPCION' => $v['descripcion'] ?? null,
            'NAVE_URL' => $tipo === 'opcion' ? trim((string) $v['url'], '/') : null,
            'NAVE_SECCION' => $tipo === 'opcion' ? ($v['seccion'] ?? 'otros') : null,
            'PERM_ID' => $tipo === 'opcion' ? ($v['perm_id'] ?? null) : null,
            'NAVE_ACTIVO' => (bool) ($v['activo'] ?? true),
            'NAVE_DATOS' => $datos ? json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ];
        $usuario = (string) (auth()->user()->username ?? auth()->id());
        if ($actual) {
            DB::table(MenuNavegacionServicio::TABLA)->where('NAVE_ID', $id)->update($fila + ['NAVE_MODIFICADOPOR' => $usuario, 'NAVE_FECHAMODIFICADO' => now()]);
        } else {
            $orden = (int) DB::table(MenuNavegacionServicio::TABLA)->where('NAVE_PADRE', $padre)->max('NAVE_ORDEN') + 1;
            $id = DB::table(MenuNavegacionServicio::TABLA)->insertGetId($fila + ['NAVE_TIPO' => $tipo, 'NAVE_ORDEN' => $orden,
                'NAVE_CREADOPOR' => $usuario, 'NAVE_FECHACREADO' => now()], 'NAVE_ID');
        }
        MenuNavegacionServicio::limpiarCache();

        return response()->json(['ok' => true, 'id' => $id, 'mensaje' => 'Menú guardado.']);
    }

    public function eliminar(int $id)
    {
        $nodo = DB::table(MenuNavegacionServicio::TABLA)->where('NAVE_ID', $id)->first();
        abort_unless($nodo, 404);
        if (DB::table(MenuNavegacionServicio::TABLA)->where('NAVE_PADRE', $id)->exists()) {
            return response()->json(['ok' => false, 'mensaje' => 'Primero mueva o elimine lo que hay dentro.'], 422);
        }
        DB::table(MenuNavegacionServicio::TABLA)->where('NAVE_ID', $id)->delete();
        MenuNavegacionServicio::limpiarCache();

        return response()->json(['ok' => true, 'mensaje' => 'Eliminado.']);
    }

    /** Guarda el árbol completo tras arrastrar: [{id, children: [...]}, ...]. */
    public function ordenar(Request $request)
    {
        $arbol = json_decode((string) $request->input('arbol'), true);
        abort_unless(is_array($arbol), 422, 'Árbol inválido.');
        $tipos = DB::table(MenuNavegacionServicio::TABLA)->pluck('NAVE_TIPO', 'NAVE_ID');

        $cambios = [];
        $recorrer = function (array $lista, ?int $padre) use (&$recorrer, &$cambios, $tipos) {
            foreach (array_values($lista) as $orden => $n) {
                $id = (int) ($n['id'] ?? 0);
                if (! isset($tipos[$id])) {
                    continue;
                }
                $this->validarPadre($tipos[$id], $padre, $padre ? $tipos[$padre] : null);
                $cambios[$id] = ['NAVE_PADRE' => $padre, 'NAVE_ORDEN' => $orden];
                $recorrer($n['children'] ?? [], $id);
            }
        };
        $recorrer($arbol, null);

        DB::transaction(function () use ($cambios) {
            foreach ($cambios as $id => $c) {
                DB::table(MenuNavegacionServicio::TABLA)->where('NAVE_ID', $id)->update($c);
            }
        });
        MenuNavegacionServicio::limpiarCache();

        return response()->json(['ok' => true, 'mensaje' => 'Orden guardado.']);
    }

    /** Vuelve a cargar el menú desde config/areas.php (reemplaza lo editado). */
    public function restaurar()
    {
        $n = MenuNavegacionServicio::importar(null, (string) (auth()->user()->username ?? auth()->id()));

        return response()->json(['ok' => true, 'mensaje' => "Menú restaurado desde config/areas.php ($n opciones)."]);
    }

    private function validarPadre(string $tipo, ?int $padre, ?string $tipoPadre = null): void
    {
        if ($padre && $tipoPadre === null) {
            $tipoPadre = DB::table(MenuNavegacionServicio::TABLA)->where('NAVE_ID', $padre)->value('NAVE_TIPO');
        }
        if (! in_array($padre ? $tipoPadre : null, self::PADRES[$tipo] ?? [], true)) {
            $nombres = ['macro' => 'un macroproceso', 'proceso' => 'un proceso', 'area' => 'un área', 'opcion' => 'una opción', 'seccion' => 'una sección'];
            abort(response()->json(['ok' => false, 'mensaje' => ucfirst($nombres[$tipo] ?? $tipo).' no puede ir '.($padre ? 'dentro de '.($nombres[$tipoPadre] ?? $tipoPadre) : 'en la raíz').'.'], 422));
        }
    }
}
