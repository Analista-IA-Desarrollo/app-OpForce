<?php

namespace App\Nucleo\Backend\Controladores\Seguridad;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use Yajra\DataTables\Facades\DataTables;

class RoleControlador extends Controller
{
    protected $route = 'auth.roles';

    protected $vista = 'nucleo::seguridad.roles';

    protected $class = Role::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $model = new $this->class;

        $arrPlantas = CcPlanta::pluck('PLNT_NOMBRE', 'PLNT_ID')->toArray();

        $query = Role::select([
            'id',
            'name',
            'display_name',
            'description',
            'PLNT_ID',
            'ROLE_FECHACREADO', 'ROLE_FECHAMODIFICADO',
        ])
            ->withCount('users', 'permissions');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) {
                return parent::buttonEdit($row).$this->buttonDelete($row, 'name', true);
            }, false)
            ->addColumn('display_name', function ($row) {
                return $row->display_name.
                    ($row->description ? ' <i class="fas fa-question-circle" aria-hidden="true" data-tooltip="tooltip" data-container="body" title="'.$row->description.'"></i>' : '');
            }, false)
            ->editColumn('PLNT_ID', function ($row) use ($arrPlantas) {
                return $arrPlantas[$row->PLNT_ID] ?? 'Todas';
            })
            ->filterColumn('PLNT_ID', function ($query, $keyword) use ($arrPlantas) {
                $keywordLower = mb_strtolower(trim($keyword));
                if (str_starts_with($keywordLower, 'tod')) {
                    $query->whereNull('PLNT_ID');

                    return;
                }
                $ids = array_keys(array_filter($arrPlantas, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('PLNT_ID', $ids);
            })
            ->filterColumn('display_name', function ($query, $keyword) {
                $sql = 'UPPER(display_name) like UPPER(?)';
                $query->whereRaw($sql, ["%{$keyword}%"]);
            })
            ->rawColumns(['display_name', 'action'])
            ->make(true);
    }

    protected function getArrays($model = null)
    {
        $arrUsers = model_to_array(User::class, 'username');

        $arrPermGroups = [];
        foreach (model_to_array(Permission::class, ['name', 'display_name']) as $i => $value) {
            $key = explode('-', $value['name']);
            $arrPermGroups[$key[0]][$i] = $value['display_name'];
        }

        $permGrupos = $this->gruposPermisos();

        // Plantas disponibles para restringir el rol. Se deja vacío
        // (sin seleccionar) para que el rol NO tenga restricción, es
        // decir, que vea todas las plantas (comportamiento de hoy).
        $arrPlantas = CcPlanta::where('PLNT_ESTADO', 'ACTIVO')
            ->orderBy('PLNT_NOMBRE')
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        return compact('arrUsers', 'arrPermGroups', 'permGrupos', 'arrPlantas') + ['route' => $this->route];
    }

    /**
     * Fija la Planta del rol directamente en el modelo (no es un
     * campo de las reglas de validación tradicionales porque es
     * opcional y puede llegar vacío desde el select).
     *
     * @param  Role  $model
     * @return Role
     */
    protected function beforeSave($model)
    {
        $model->PLNT_ID = request()->input('PLNT_ID') ?: null;

        // Auditoría 2026-12: editar «owner»/«admin» (sus usuarios, permisos o nombre), o renombrar otro rol a
        // uno de ellos, exige el mismo nivel; si no, cualquiera con role-edit se metería en el rol owner.
        foreach (array_unique([strtolower((string) $model->getOriginal('name')), strtolower((string) $model->name)]) as $nombre) {
            $this->exigirNivel($nombre);
        }

        return $model;
    }

    /** Auditoría 2026-12: borrar «owner»/«admin» exige el mismo nivel. */
    protected function preDestroy($model)
    {
        $this->exigirNivel(strtolower((string) $model->name));

        return $model;
    }

    private function exigirNivel(string $rol): void
    {
        $quienes = UserControlador::ROLES_PROTEGIDOS[$rol] ?? null;
        if ($quienes && ! auth()->user()?->hasAnyRole($quienes)) {
            abort(403, 'Solo '.($rol === 'owner' ? 'un owner' : 'un owner o un admin').' puede modificar el rol «'.$rol.'».');
        }
    }

    /**
     * Permisos agrupados por área → módulo con nombres legibles, para el selector masivo.
     * El nombre del módulo sale del menú que usa el permiso y el área de config/areas.php;
     * si no hay menú, se deduce de las descripciones («Listar usuarios» → «Usuarios»).
     */
    protected function gruposPermisos(): array
    {
        $permisos = Permission::query()->orderBy('name')->get(['id', 'name', 'display_name']);

        // Menús que exigen un permiso: etiqueta, url y etiqueta del padre
        $menus = [];
        try {
            $filas = Menu::query()->get(['MENU_ID', 'MENU_LABEL', 'MENU_URL', 'MENU_PARENT', 'PERM_ID']);
            $etqs = $filas->pluck('MENU_LABEL', 'MENU_ID');
            foreach ($filas as $m) {
                if ($m->PERM_ID && ! isset($menus[$m->PERM_ID]) && $m->MENU_URL) {
                    $menus[$m->PERM_ID] = ['label' => $m->MENU_LABEL, 'url' => trim($m->MENU_URL, '/'), 'padre' => $etqs[$m->MENU_PARENT] ?? null];
                }
            }
        } catch (\Throwable $e) {
        }

        // Áreas de la navegación: url → [área, etiqueta de la opción]
        $areas = config('areas.areas', []);
        $areaDe = function (?string $url) use ($areas) {
            if (! $url) {
                return [null, null];
            }
            $mejor = [null, null, 0];
            foreach ($areas as $a) {
                foreach ($a['items'] ?? [] as $it) {
                    if (trim($it['url'] ?? '', '/') === $url) {
                        return [$a['name'] ?? null, $it['label'] ?? null];
                    }
                }
                foreach (array_merge($a['prefixes'] ?? [], array_map(fn ($i) => trim($i['url'] ?? '', '/'), $a['items'] ?? [])) as $p) {
                    $p = trim((string) $p, '/');
                    if ($p !== '' && str_starts_with($url, $p) && strlen($p) > $mejor[2]) {
                        $mejor = [$a['name'] ?? null, null, strlen($p)];
                    }
                }
            }

            return [$mejor[0], $mejor[1]];
        };

        $verbos = '/^(listar|ver|consultar|crear|registrar|editar|actualizar|modificar|borrar|eliminar|anular|exportar|imprimir|aprobar|gestionar|administrar|acceder( a)?)\\s+(el |la |los |las |de )?/iu';
        $grupos = [];
        foreach ($permisos as $p) {
            $clave = explode('-', $p->name)[0];
            $grupos[$clave] ??= ['clave' => $clave, 'titulo' => null, 'area' => null, 'permisos' => []];
            $grupos[$clave]['permisos'][] = ['id' => $p->id, 'nombre' => $p->display_name ?: $p->name, 'codigo' => $p->name];
            if (! $grupos[$clave]['titulo'] && isset($menus[$p->id])) {
                [$area, $etq] = $areaDe($menus[$p->id]['url']);
                $grupos[$clave]['titulo'] = $etq ?: $menus[$p->id]['label'];
                $grupos[$clave]['area'] = $area ?: $menus[$p->id]['padre'];
            }
        }

        foreach ($grupos as $clave => &$g) {
            if (! $g['titulo']) {
                $d = (string) $g['permisos'][0]['nombre'];
                if (str_contains($d, '·')) {
                    // «Proceso · Módulo: acción»
                    [$izq, $der] = array_map('trim', explode('·', $d, 2));
                    $g['area'] ??= $izq;
                    $g['titulo'] = trim(explode(':', $der)[0]);
                } else {
                    $t = trim(preg_replace($verbos, '', $d));
                    $g['titulo'] = $t !== '' && mb_strtolower($t) !== mb_strtolower($d) ? $t : $clave;
                }
                $g['titulo'] = mb_strtoupper(mb_substr($g['titulo'], 0, 1)).mb_substr($g['titulo'], 1);
            }
            $g['area'] = $g['area'] ?: 'Otros permisos';
        }
        unset($g);

        // Agrupar por área (orden alfabético, «Otros permisos» al final)
        $porArea = [];
        foreach ($grupos as $g) {
            $porArea[$g['area']][] = $g;
        }
        uksort($porArea, fn ($a, $b) => ($a === 'Otros permisos') <=> ($b === 'Otros permisos') ?: strcasecmp($a, $b));
        foreach ($porArea as &$lista) {
            usort($lista, fn ($a, $b) => strcasecmp($a['titulo'], $b['titulo']));
        }

        return $porArea;
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $rol = Role::findOrFail($id);

        return view($this->vista('edit'), compact('rol') + $this->getArrays());
    }
}
