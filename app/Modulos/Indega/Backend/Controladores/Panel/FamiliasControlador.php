<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\OrdenArmadoServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/** Familias de producto: código, nombre, ritmo esperado y reglas de clasificación (SKU / patrones). */
class FamiliasControlador extends Controller
{
    protected function datos(Request $request, ?Familia $f = null): array
    {
        $bodega = Contexto::bodega()->BODE_ID;
        $d = $request->validate([
            'code' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9_.\-]+$/',
                Rule::unique('IDG_FAMILIAS', 'FAMI_CODIGO')->where('BODE_ID', $bodega)->whereNull('FAMI_FECHAELIMINADO')->ignore($f?->FAMI_ID, 'FAMI_ID')],
            'name' => ['nullable', 'string', 'max:120'],
            'sector' => ['nullable', 'in:A,B'],
            'prioridad' => ['nullable', 'in:alta,media,baja'],
            'metaUndHora' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'reglasSkus' => ['nullable', 'string', 'max:20000'],
            'reglasPatrones' => ['nullable', 'string', 'max:5000'],
        ], ['code.regex' => 'El código solo puede tener letras, números, punto, guion y guion bajo.']);

        return [
            'BODE_ID' => $bodega,
            'FAMI_CODIGO' => strtoupper(trim($d['code'])),
            'FAMI_NOMBRE' => $d['name'] ?? null,
            'FAMI_SECTOR' => $d['sector'] ?? 'A',
            'FAMI_PRIORIDAD' => $d['prioridad'] ?? null,
            'FAMI_METAUNDHORA' => ($d['metaUndHora'] ?? null) ?: null,
            'FAMI_REGLASSKUS' => OrdenArmadoServicio::parsearSkus($d['reglasSkus'] ?? ''),
            'FAMI_REGLASPATRONES' => array_values(array_unique(array_filter(array_map('trim', preg_split('/[\n,;]+/', $d['reglasPatrones'] ?? ''))))),
        ];
    }

    public function guardar(Request $request)
    {
        $f = Familia::create($this->datos($request) + ['FAMI_ESTADO' => 'idle']);
        BitacoraServicio::registrar($f->BODE_ID, 'zones_imported', "Familia {$f->FAMI_CODIGO} creada", ['familia' => $f->FAMI_CODIGO, 'cantidad' => 1]);
        TiempoReal::avisar($f->BODE_ID, 'familia');

        return response()->json(['ok' => true, 'id' => $f->FAMI_ID, 'mensaje' => "Familia {$f->FAMI_CODIGO} creada."]);
    }

    public function actualizar(Request $request, Familia $familia)
    {
        abort_unless((int) $familia->BODE_ID === (int) Contexto::bodega()->BODE_ID, 404);
        $familia->update($this->datos($request, $familia));
        TiempoReal::avisar($familia->BODE_ID, 'familia');

        return response()->json(['ok' => true, 'mensaje' => 'Familia guardada.']);
    }

    public function eliminar(Familia $familia)
    {
        abort_unless((int) $familia->BODE_ID === (int) Contexto::bodega()->BODE_ID, 404);
        if (Marbete::delTurno()->where('FAMI_ID', $familia->FAMI_ID)->whereIn('MARB_ESTADO', ['pending', 'active'])->exists()) {
            return response()->json(['message' => "{$familia->FAMI_CODIGO} tiene marbetes en cola o en curso en este turno: no se puede eliminar."], 422);
        }
        $familia->delete();
        TiempoReal::avisar($familia->BODE_ID, 'familia');

        return response()->json(['ok' => true, 'mensaje' => 'Familia eliminada.']);
    }
}
