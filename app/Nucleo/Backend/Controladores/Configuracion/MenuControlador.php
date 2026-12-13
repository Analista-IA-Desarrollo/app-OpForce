<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Permission;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class MenuControlador extends Controller
{
    protected $route = 'app.menu';

    protected $vista = 'nucleo::configuracion.menu';

    protected $class = Menu::class;

    public function __construct()
    {
        // parent::__construct();
        $this->middleware('auth');
        $this->middleware('permission:app-menu');
    }

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        // Se obtienen todos los registros, incluyendo menus deshabilitados
        $menusEditTop = Menu::menus(true, 'TOP');
        $menusEditLeft = Menu::menus(true, 'LEFT');

        // Se carga la vista y se pasan los registros
        return view($this->vista('index'), compact('menusEditTop', 'menusEditLeft'));
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @return Response
     */
    public function reorder()
    {
        $source = request()->get('source');
        $position = request()->get('position');
        $destination = request()->get('destination') != '' ? request()->get('destination') : 0;

        $item = Menu::find($source)->update([
            'MENU_PARENT' => $destination,
            'MENU_POSITION' => $position,
        ]);

        // Obtener hijos directos (Nivel 1)
        $level1 = Menu::where('MENU_PARENT', $source)->pluck('MENU_ID')->toArray();

        // Obtener hijos de los hijos (Nivel 2)
        $level2 = ! empty($level1)
            ? Menu::whereIn('MENU_PARENT', $level1)->pluck('MENU_ID')->toArray()
            : [];

        // Unir todos los niveles en un solo array
        $allChildren = array_merge($level1, $level2);

        // Si el item contiene subitems, tambien se debe actualizar la posición para ellos.
        $subItems = Menu::whereIn('MENU_ID', $allChildren)->update(['MENU_POSITION' => $position]);

        $ordering = json_decode(request()->get('order'));
        $rootOrdering = json_decode(request()->get('rootOrder'));

        if (! $ordering) {
            $ordering = $rootOrdering;
        }

        foreach ($ordering as $order => $item_id) {
            if ($itemToOrder = Menu::find($item_id)) {
                $itemToOrder->update(['MENU_ORDER' => $order]);
            }
        }

        $this->refreshMenu();

        return response()->json([
            'status' => 'SAVED',
            'source' => $source,
            'destination' => $destination,
        ]);
    }

    /**
     * Actuliza arreglo global en session con los menús disponibles.
     *
     * @return void
     */
    public static function refreshMenu()
    {
        self::destroyMenu();
        session()->put('menusLeft', Menu::menus());
        session()->put('menusTop', Menu::menus(false, 'TOP'));
    }

    /**
     * Actuliza arreglo global en session con los menús disponibles.
     *
     * @return void
     */
    public static function destroyMenu()
    {
        session()->forget(['menusLeft', 'menusTop']);
    }

    /**
     * Muestra el formulario para crear un nuevo registro.
     *
     * @return Response
     */
    public function create()
    {
        // Se crea un array con los Permission disponibles
        $arrPermisos = model_to_array(Permission::class, 'display_name');

        $arrRoutes = $this->getRoutes();

        return view($this->vista('create'), compact('arrPermisos', 'arrRoutes'));
    }

    private function getRoutes()
    {
        $arrRoutes = ['#' => '#'];
        foreach (Route::getRoutes() as $value) {
            $uri = $value->uri();
            if (Str::endsWith($uri, 'create')) {
                $uri = str_replace('/create', '', $uri);
                $arrRoutes[$uri] = $uri;
            }
        }

        return $arrRoutes;
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store()
    {
        parent::storeModel();
        $this->refreshMenu();
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        // Se obtiene el registro
        $menu = Menu::findOrFail($id);

        // Se crea un array con los Permission disponibles
        $arrPermisos = model_to_array(Permission::class, 'display_name');

        $arrRoutes = [$menu->MENU_URL => $menu->MENU_URL] + $this->getRoutes();

        // Muestra el formulario de edición y pasa el registro a editar
        return view($this->vista('edit'), compact('menu', 'arrRoutes', 'arrPermisos'));
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        parent::updateModel($id);
        $this->refreshMenu();
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        parent::destroyModel($id);
        $this->refreshMenu();
    }
}
