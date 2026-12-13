<?php

namespace App\Modulos\Mantenimiento\Backend\Controladores;

use App\Modulos\Mantenimiento\Backend\Controladores\Concerns\Consultas;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Mantenimiento · Lecturas de horómetro y odómetro: registrar rápido (equipo + valor),
 * historial con su origen y las lecturas raras retenidas para confirmar o descartar.
 */
class LecturasControlador extends Controller
{
    use Consultas;

    public function index(Request $request)
    {
        if (! $this->listo()) {
            return view('mantenimiento::lecturas.index', ['listo' => false] + $this->comunes());
        }
        $f = $request->only(['equipo', 'origen', 'desde', 'hasta']);
        $q = DB::table('MTTO_LECTURAS as l')->join('ACTIVOS_FICHAS as f', 'f.ACFI_ID', '=', 'l.ACFI_ID')->leftJoin('MTTO_TIPOS as t', 't.MTTI_ID', '=', 'f.MTTI_ID')
            ->select(['l.*', 'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION', 't.MTTI_ICONO']);
        if (! empty($f['equipo'])) {
            $q->where('l.ACFI_ID', (int) $f['equipo']);
        }
        if (! empty($f['origen'])) {
            $q->where('l.MTLE_ORIGEN', $f['origen']);
        }
        if (! empty($f['desde'])) {
            $q->where('l.MTLE_FECHA', '>=', $f['desde']);
        }
        if (! empty($f['hasta'])) {
            $q->where('l.MTLE_FECHA', '<=', $f['hasta'].' 23:59:59');
        }
        $lecturas = (clone $q)->orderByDesc('l.MTLE_FECHA')->orderByDesc('l.MTLE_ID')->limit(400)->get();
        $raras = DB::table('MTTO_LECTURAS as l')->join('ACTIVOS_FICHAS as f', 'f.ACFI_ID', '=', 'l.ACFI_ID')->whereIn('l.MTLE_ESTADO', ['ADVERTENCIA', 'DESCARTADA'])
            ->where('l.MTLE_FECHA', '>=', now()->subDays(60))->orderByDesc('l.MTLE_FECHA')->limit(30)->get(['l.*', 'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION']);
        $inicial = null;
        if (! empty($f['equipo'])) {
            $e = $this->equipos()->where('f.ACFI_ID', (int) $f['equipo'])->first();
            $inicial = $e ? ['id' => $e->ACFI_ID, 'codigo' => $e->ACFI_CODIGO, 'nombre' => $e->ACFI_DESCRIPCION, 'icono' => $e->MTTI_ICONO ?: 'fas fa-gear', 'sub' => $e->MTTI_NOMBRE,
                'unidad' => static::unidad($e->MEDIDOR), 'lecturaValor' => $e->ACFI_LECTURAACTUAL !== null ? (float) $e->ACFI_LECTURAACTUAL : null,
                'lectura' => $e->ACFI_LECTURAACTUAL !== null ? static::num($e->ACFI_LECTURAACTUAL).' '.static::unidad($e->MEDIDOR) : ''] : null;
        }
        $porOrigen = DB::table('MTTO_LECTURAS')->where('MTLE_FECHA', '>=', now()->subDays(30))->groupBy('MTLE_ORIGEN')->selectRaw('"MTLE_ORIGEN", COUNT(*) as n')->pluck('n', 'MTLE_ORIGEN');

        return view('mantenimiento::lecturas.index', [
            'listo' => true, 'lecturas' => $lecturas, 'raras' => $raras, 'f' => $f, 'inicial' => $inicial, 'porOrigen' => $porOrigen,
            'origenes' => ['FLUVIAL' => ['Viajes fluviales', 'fas fa-ship'], 'TANQUEO' => ['Tanqueos', 'fas fa-gas-pump'], 'PREOPERACIONAL' => ['Reportes de ruta', 'fas fa-route'],
                'APUNTAMIENTO' => ['Apuntamientos', 'fas fa-tractor'], 'CHECKLIST' => ['Checklist montacargas', 'fas fa-clipboard-check'], 'OT' => ['Órdenes de trabajo', 'fas fa-screwdriver-wrench'], 'MANUAL' => ['A mano', 'fas fa-hand']],
        ] + $this->comunes());
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'ACFI_ID' => ['required', 'integer', 'exists:ACTIVOS_FICHAS,ACFI_ID'],
            'valor' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'fecha' => ['nullable', 'date', 'before_or_equal:now'],
            'confirmar' => ['nullable'],
            'volver' => ['nullable', 'string', 'max:300'],
            'confirmar_id' => ['nullable', 'integer'],
        ], ['ACFI_ID.required' => 'Elija el equipo.', 'valor.required' => 'Escriba la lectura.']);

        $l = LecturasServicio::registrar((int) $d['ACFI_ID'], $d['valor'], $d['fecha'] ?? null, 'MANUAL', null, null, ['confirmada' => $request->boolean('confirmar')]);
        $codigo = DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $d['ACFI_ID'])->value('ACFI_CODIGO');
        if ($l) {
            flash_alert('Lectura de '.$codigo.' guardada: '.static::num($l->MTLE_VALOR, 1).'. El plan se recalculó.', 'success');
        } else {
            $msg = LecturasServicio::$ultimoAviso ?: 'No se pudo guardar la lectura.';
            flash_alert($msg.(LecturasServicio::$ultimoEstado === 'ADVERTENCIA' ? ' Quedó retenida: confírmela abajo si es correcta.' : ' Si es un cambio de medidor, marque «Es correcta».'), 'warning');
        }
        $volver = $d['volver'] ?? null;

        return $volver && str_starts_with($volver, url('/')) ? redirect()->to($volver) : redirect()->route('mtto.lecturas.index', ['equipo' => $d['ACFI_ID']]);
    }

    /** Acepta una lectura retenida (salto raro) o descartada (menor que la anterior). */
    public function confirmar(int $lectura)
    {
        $l = LecturasServicio::confirmar($lectura);
        abort_unless($l, 404);
        ProgramadorServicio::recalcular($l->ACFI_ID);
        flash_alert('Lectura confirmada; el plan del equipo se recalculó.', 'success');

        return back();
    }
}
