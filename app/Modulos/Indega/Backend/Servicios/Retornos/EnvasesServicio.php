<?php

namespace App\Modulos\Indega\Backend\Servicios\Retornos;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\MovimientoEnvase;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Muelle\CitasServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;

/**
 * Envases retornables (pieza 10): canastas, botellas retornables y estibas que salen llenas y deben volver.
 * El manifiesto lleva los que salen por cliente; al regresar el camión el patinador cuenta los que vuelven
 * por tipo (de paso, al descargar). Saldo = salió − volvió (± ajustes), por ruta, cliente y tipo; una diferencia
 * hasta la tolerancia no cuenta. Alerta de saldo alto para recuperar o cobrar.
 */
class EnvasesServicio
{
    const MOVIMIENTOS = ['salida', 'retorno', 'ajuste'];

    public function registrar(Bodega $b, string $mov, string $envase, int $cantidad, ?string $cliente = null, ?string $ruta = null,
        ?int $mani = null, ?int $cita = null, ?string $nota = null, ?Actor $actor = null): MovimientoEnvase
    {
        $actor ??= Actor::actual();
        abort_unless(in_array($mov, self::MOVIMIENTOS, true), 422, 'Movimiento de envase no válido.');
        if (! collect(ConfiguracionServicio::envases($b))->firstWhere('id', $envase)) {
            throw new \DomainException('Ese tipo de envase no existe en la configuración.');
        }
        if ($cantidad === 0 || ($mov !== 'ajuste' && $cantidad < 0)) {
            throw new \DomainException('La cantidad debe ser mayor que cero.');
        }
        $x = MovimientoEnvase::create(['BODE_ID' => $b->BODE_ID, 'ENVA_MOVIMIENTO' => $mov, 'ENVA_ENVASE' => $envase, 'ENVA_CANTIDAD' => $cantidad,
            'ENVA_CLIENTE' => $cliente ? mb_substr(trim($cliente), 0, 150) : null, 'ENVA_RUTA' => $ruta ? mb_substr(trim($ruta), 0, 80) : null,
            'MANI_ID' => $mani, 'CITA_ID' => $cita, 'ENVA_FECHA' => now(), 'ENVA_NOTA' => $nota ? mb_substr($nota, 0, 300) : null, 'ENVA_POR' => $actor->nombre]);
        if ($mov !== 'salida') {
            BitacoraServicio::registrar($b->BODE_ID, 'envases', "{$actor->nombre}: {$mov} de {$cantidad} {$this->nombre($b, $envase)}".($ruta ? " · ruta {$ruta}" : '').($cliente ? " · {$cliente}" : ''), ['cantidad' => $cantidad], $actor);
        }
        TiempoReal::avisar($b->BODE_ID, 'envases');

        return $x;
    }

    /**
     * Movimiento de envases de un regreso o de una ruta. $d: movimiento, envase, cantidad, cita o placa, ruta, cliente, nota.
     * Con la cita o la placa del camión se completan la ruta (la misma con que salieron sus envases), el cliente
     * (si su manifiesto tenía uno solo) y el manifiesto, sin volver a digitarlos.
     */
    public function registrarConViaje(Bodega $b, array $d, ?Actor $actor = null): MovimientoEnvase
    {
        $v = (! empty($d['cita']) || ! empty($d['placa'])) ? app(CitasServicio::class)->regreso($b, ! empty($d['cita']) ? (int) $d['cita'] : null, $d['placa'] ?? null) : null;
        $vacio = fn ($k) => trim((string) ($d[$k] ?? '')) === '';
        // La ruta de la cita (la que se muestra) equivale a la ruta con que salieron sus envases: el saldo se lleva por esta.
        $ruta = $vacio('ruta') || ($v && $d['ruta'] === $v['ruta']) ? ($v['rutaEnvases'] ?? $v['ruta'] ?? ($d['ruta'] ?? null)) : $d['ruta'];

        return $this->registrar($b, $d['movimiento'], $d['envase'], (int) $d['cantidad'],
            $vacio('cliente') ? ($v['cliente'] ?? null) : $d['cliente'], $ruta,
            $v['manifiestoId'] ?? null, $v ? $v['cita']->CITA_ID : null, $d['nota'] ?? null, $actor);
    }

    /** Último cliente al que salieron envases por cada ruta (para llenar el manifiesto del camión). Ruta → cliente. */
    public function ultimoClientePorRuta(Bodega $b, array $rutas): array
    {
        $rutas = array_values(array_unique(array_filter($rutas)));

        return $rutas ? MovimientoEnvase::where('BODE_ID', $b->BODE_ID)->where('ENVA_MOVIMIENTO', 'salida')->whereIn('ENVA_RUTA', $rutas)->whereNotNull('ENVA_CLIENTE')
            ->orderByDesc('ENVA_ID')->get(['ENVA_RUTA', 'ENVA_CLIENTE'])->unique('ENVA_RUTA')->pluck('ENVA_CLIENTE', 'ENVA_RUTA')->all() : [];
    }

    public function nombre(Bodega $b, string $id): string
    {
        return collect(ConfiguracionServicio::envases($b))->firstWhere('id', $id)['nombre'] ?? $id;
    }

    /** Saldo de una fila: salió − volvió + ajuste; con la tolerancia, una diferencia pequeña cuenta como 0. Pura. */
    public static function saldo(int $salio, int $volvio, int $ajuste, int $tolerancia = 0): int
    {
        $s = $salio - $volvio + $ajuste;

        return abs($s) <= $tolerancia ? 0 : $s;
    }

    /** Saldos por ruta, cliente y tipo de envase (desde $desde, por defecto 90 días). */
    public function saldos(Bodega $b, ?string $desde = null): array
    {
        $tol = (int) ConfiguracionServicio::param($b, 'envaseToleranciaUnd');
        $alerta = (int) ConfiguracionServicio::param($b, 'envaseAlertaSaldo');
        $filas = MovimientoEnvase::where('BODE_ID', $b->BODE_ID)->where('ENVA_FECHA', '>=', $desde ?? now()->subDays(90)->toDateString())
            ->selectRaw('"ENVA_RUTA" as ruta, "ENVA_CLIENTE" as cliente, "ENVA_ENVASE" as envase,'
                .' SUM(CASE WHEN "ENVA_MOVIMIENTO" = \'salida\' THEN "ENVA_CANTIDAD" ELSE 0 END) as salio,'
                .' SUM(CASE WHEN "ENVA_MOVIMIENTO" = \'retorno\' THEN "ENVA_CANTIDAD" ELSE 0 END) as volvio,'
                .' SUM(CASE WHEN "ENVA_MOVIMIENTO" = \'ajuste\' THEN "ENVA_CANTIDAD" ELSE 0 END) as ajuste, MAX("ENVA_FECHA") as ultimo')
            ->groupBy('ENVA_RUTA', 'ENVA_CLIENTE', 'ENVA_ENVASE')->get();
        $out = [];
        foreach ($filas as $f) {
            $s = self::saldo((int) $f->salio, (int) $f->volvio, (int) $f->ajuste, $tol);
            $out[] = ['ruta' => $f->ruta, 'cliente' => $f->cliente, 'envase' => $f->envase, 'envaseNombre' => $this->nombre($b, $f->envase),
                'salio' => (int) $f->salio, 'volvio' => (int) $f->volvio, 'ajuste' => (int) $f->ajuste, 'saldo' => $s,
                'tasaRetorno' => $f->salio > 0 ? (int) round($f->volvio / $f->salio * 100) : null, 'alerta' => $alerta > 0 && $s >= $alerta, 'ultimo' => $f->ultimo];
        }
        usort($out, fn ($x, $y) => $y['saldo'] <=> $x['saldo']);

        return $out;
    }

    public function movimientos(Bodega $b, int $limite = 150): array
    {
        return MovimientoEnvase::where('BODE_ID', $b->BODE_ID)->orderByDesc('ENVA_FECHA')->limit($limite)->get()
            ->map(fn ($x) => ['id' => $x->ENVA_ID, 'movimiento' => $x->ENVA_MOVIMIENTO, 'envase' => $x->ENVA_ENVASE, 'envaseNombre' => $this->nombre($b, $x->ENVA_ENVASE),
                'cantidad' => $x->ENVA_CANTIDAD, 'cliente' => $x->ENVA_CLIENTE, 'ruta' => $x->ENVA_RUTA, 'manifiesto' => $x->MANI_ID, 'fecha' => $x->ms('ENVA_FECHA'),
                'nota' => $x->ENVA_NOTA, 'por' => $x->ENVA_POR])->all();
    }

    /** Envases que salen con un manifiesto. */
    public function deManifiesto(Manifiesto $m): array
    {
        $b = Bodega::find($m->BODE_ID);

        return MovimientoEnvase::where('MANI_ID', $m->MANI_ID)->where('ENVA_MOVIMIENTO', 'salida')->get()
            ->map(fn ($x) => ['envase' => $this->nombre($b, $x->ENVA_ENVASE), 'cantidad' => $x->ENVA_CANTIDAD, 'cliente' => $x->ENVA_CLIENTE])->all();
    }
}
