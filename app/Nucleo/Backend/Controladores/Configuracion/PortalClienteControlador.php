<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Models\Role;
use App\Modulos\Portal\Backend\Servicios\PortalesServicio;
use App\Modulos\Portal\Backend\Servicios\PortalModulosServicio;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Backend\Modelos\ClientePortal;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sistema → Seguridad y configuración → Portales de clientes.
 * Crear un portal para un cliente y decidir qué ve: áreas de la operación, módulos y roles.
 */
class PortalClienteControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $u = $request->user();
            $ok = $u && method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['admin', 'owner']);
            if (! $ok) {
                try {
                    $ok = $u->can('clientes-portales');
                } catch (\Throwable $e) {
                    $ok = false;
                }
            }
            abort_unless($ok, 403, 'No tienes permiso para configurar portales de clientes.');

            return $next($request);
        });
    }

    public function index()
    {
        return view('nucleo::configuracion.portales.index', [
            'portales' => ClientePortal::with('cliente')->orderByDesc('CLPO_ACTIVO')->orderBy('CLPO_NOMBRE')->get(),
            'catalogo' => PortalModulosServicio::catalogo(),
            'areasOp' => PortalesServicio::areasOperacion(),
        ]);
    }

    public function create()
    {
        return view('nucleo::configuracion.portales.form', $this->datosForm(new ClientePortal([
            'CLPO_COLOR' => '#be222a', 'CLPO_ICONO' => 'fas fa-handshake', 'CLPO_ACTIVO' => true,
            'CLPO_AREAS' => [], 'CLPO_MODULOS' => [], 'CLPO_ROLES' => [],
        ])));
    }

    public function store(Request $request)
    {
        $p = new ClientePortal;
        $this->llenar($p, $request);
        $p->save();
        PortalesServicio::olvidar();
        flash_alert('Portal «'.$p->CLPO_NOMBRE.'» creado. Ya aparece en Clientes.', 'success');

        return redirect()->route('app.portales.index');
    }

    public function edit(int $id)
    {
        return view('nucleo::configuracion.portales.form', $this->datosForm(ClientePortal::findOrFail($id)));
    }

    public function update(Request $request, int $id)
    {
        $p = ClientePortal::findOrFail($id);
        $this->llenar($p, $request);
        $p->save();
        PortalesServicio::olvidar();
        flash_alert('Portal «'.$p->CLPO_NOMBRE.'» actualizado.', 'success');

        return redirect()->route('app.portales.index');
    }

    /** Activar o desactivar (un portal inactivo no aparece en ningún menú). */
    public function alternar(int $id)
    {
        $p = ClientePortal::findOrFail($id);
        $p->CLPO_ACTIVO = ! $p->CLPO_ACTIVO;
        $p->save();
        PortalesServicio::olvidar();
        flash_alert('Portal «'.$p->CLPO_NOMBRE.'» '.($p->CLPO_ACTIVO ? 'activado' : 'desactivado').'.', $p->CLPO_ACTIVO ? 'success' : 'warning');

        return redirect()->route('app.portales.index');
    }

    protected function datosForm(ClientePortal $p): array
    {
        return [
            'portal' => $p,
            'clientes' => Cliente::orderBy('CLIE_RAZONSOCIAL')->get(['CLIE_ID', 'CLIE_RAZONSOCIAL', 'CLIE_NOMBRECOMERCIAL', 'CLIE_NIT']),
            'catalogo' => PortalModulosServicio::catalogo(),
            'areasOp' => PortalesServicio::areasOperacion(),
            'roles' => Role::orderBy('name')->get(['id', 'name', 'display_name']),
            'deCodigo' => $p->CLPO_CLAVE && config('clientes.'.$p->CLPO_CLAVE) !== null,
            'iconos' => [
                'fas fa-handshake' => 'Acuerdo', 'fas fa-bottle-water' => 'Bebidas', 'fas fa-industry' => 'Industria', 'fas fa-truck-fast' => 'Transporte',
                'fas fa-warehouse' => 'Bodega', 'fas fa-tractor' => 'Agrícola', 'fas fa-ship' => 'Fluvial', 'fas fa-store' => 'Comercio',
                'fas fa-building' => 'Empresa', 'fas fa-hospital' => 'Salud', 'fas fa-bolt' => 'Energía', 'fas fa-seedling' => 'Agro',
            ],
        ];
    }

    protected function llenar(ClientePortal $p, Request $request): void
    {
        $request->merge([
            'CLPO_CLAVE' => Str::slug((string) ($request->input('CLPO_CLAVE') ?: $request->input('CLPO_NOMBRE'))),
            'CLPO_SIGLA' => mb_strtoupper(trim((string) $request->input('CLPO_SIGLA'))),
        ]);
        $reglas = ClientePortal::rules($p->CLPO_ID ?? 0) + [
            'areas' => ['array'], 'areas.*' => [Rule::in(array_keys(PortalesServicio::areasOperacion()))],
            'modulos' => ['array'], 'modulos.*' => [Rule::in(array_keys(PortalModulosServicio::catalogo()))],
            'roles' => ['array'], 'roles.*' => ['string', 'exists:roles,name'],
        ];
        // La clave de los portales que vienen del código no se cambia (la usan sus rutas).
        if ($p->exists && config('clientes.'.$p->CLPO_CLAVE) !== null) {
            $request->merge(['CLPO_CLAVE' => $p->CLPO_CLAVE]);
        }
        $d = $request->validate($reglas, [
            'CLPO_CLAVE.regex' => 'La clave solo puede tener minúsculas, números y guiones.',
            'CLPO_COLOR.regex' => 'El color debe ser hexadecimal, por ejemplo #be222a.',
        ]);
        if (! empty($d['modulos']) && empty($d['CLIE_ID'])) {
            throw ValidationException::withMessages(['CLIE_ID' => 'Elige el cliente: los módulos muestran solo los datos de ese cliente.']);
        }
        $p->fill([
            'CLPO_CLAVE' => $d['CLPO_CLAVE'],
            'CLPO_NOMBRE' => $d['CLPO_NOMBRE'],
            'CLPO_SIGLA' => $d['CLPO_SIGLA'],
            'CLPO_COLOR' => strtolower($d['CLPO_COLOR']),
            'CLPO_ICONO' => $d['CLPO_ICONO'],
            'CLPO_DESCRIPCION' => $d['CLPO_DESCRIPCION'] ?? null,
            'CLIE_ID' => $d['CLIE_ID'] ?? null,
            'CLPO_AREAS' => array_values($d['areas'] ?? []),
            'CLPO_MODULOS' => array_values($d['modulos'] ?? []),
            'CLPO_ROLES' => array_values($d['roles'] ?? []),
            'CLPO_ACTIVO' => $request->boolean('CLPO_ACTIVO'),
        ]);
    }
}
