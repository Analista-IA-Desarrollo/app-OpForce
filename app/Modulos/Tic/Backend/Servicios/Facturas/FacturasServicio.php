<?php

namespace App\Modulos\Tic\Backend\Servicios\Facturas;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Factura;
use App\Modulos\Tic\Backend\Modelos\ProveedorTi;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PresupuestoServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Facturas de proveedores de TI (§3.11, §1.18, §1.19). Sin Gmail: se cargan a mano con su PDF o XML (o llegan en
 * la pestaña FACTURAS de la carga del presupuesto). Conserva las reglas del original: estado recalculado, la
 * categoría se aprende por NIT (TIC_PROVEEDORES) y se propaga a las facturas del mismo NIT que la esperaban.
 */
class FacturasServicio
{
    public const NO_TI = 'No es de TI';

    public const ESTADOS = ['Procesada', 'Por revisar', 'Por clasificar', 'Ignorada'];

    public const EXTENSIONES = ['pdf', 'xml', 'zip', 'png', 'jpg', 'jpeg'];

    /** Estado de api_facturaGuardar (gs:7304-7321). */
    public static function estado(?string $fecha, float $total, ?string $empresa, ?string $categoria): string
    {
        if ($categoria === self::NO_TI) {
            return 'Ignorada';
        }
        if ($fecha && $total && $empresa && $categoria) {
            return 'Procesada';
        }

        return $fecha && $total ? 'Por clasificar' : 'Por revisar';
    }

    public function pantalla(?int $anio = null): array
    {
        $todas = Factura::orderByDesc('TIFA_FECHA')->orderByDesc('TIFA_ID')->get();
        $pendientes = $todas->filter(fn ($f) => ! in_array($f->TIFA_ESTADO, ['Procesada', 'Ignorada'], true))->sortBy(fn ($f) => mb_strtolower((string) $f->TIFA_PROVEEDOR))->values();
        $procesadas = $todas->where('TIFA_ESTADO', 'Procesada');
        $porMes = [];
        foreach ($procesadas as $f) {
            if (! $f->TIFA_FECHA) {
                continue;
            }
            $mes = $f->TIFA_FECHA->format('Y-m');
            $porMes[$mes] ??= ['mes' => $mes, 'total' => 0.0, 'n' => 0, 'empresas' => []];
            $porMes[$mes]['total'] += $f->TIFA_TOTAL;
            $porMes[$mes]['n']++;
            $e = $f->TIFA_EMPRESA ?: 'Sin compañía';
            $porMes[$mes]['empresas'][$e] = ($porMes[$mes]['empresas'][$e] ?? 0) + $f->TIFA_TOTAL;
        }
        krsort($porMes);

        return [
            'pendientes' => $pendientes, 'procesadas' => $procesadas->count(), 'recientes' => $procesadas->take(150)->values(), 'ignoradas' => $todas->where('TIFA_ESTADO', 'Ignorada')->count(),
            'porMes' => array_values($porMes), 'total' => $todas->count(), 'categorias' => $this->categorias($anio),
            'hayBasura' => $pendientes->contains(fn ($f) => $f->TIFA_ESTADO === 'Por revisar' && ! $f->TIFA_NIT && ! $f->TIFA_NUMERO),
            'proveedores' => ProveedorTi::orderBy('TIPV_NOMBRE')->get(),
            'facturasPorNit' => DB::table('TIC_FACTURAS')->whereNull('TIFA_FECHAELIMINADO')->whereNotNull('TIFA_NIT')->groupBy('TIFA_NIT')->selectRaw('"TIFA_NIT", count(*) as n')->pluck('n', 'TIFA_NIT')->all(),
        ];
    }

    /** Categorías de gastos del presupuesto + las ya usadas en facturas (sin «No es de TI»). */
    public function categorias(?int $anio = null): array
    {
        $anio ??= (int) ConfiguracionTiServicio::get('anio_presupuesto', date('Y'));
        $c = DB::table('TIC_PRESUPUESTO_GASTOS')->whereNull('TPGA_FECHAELIMINADO')->where('TPGA_ANIO', $anio)->distinct()->pluck('TPGA_CATEGORIA')
            ->merge(DB::table('TIC_FACTURAS')->whereNull('TIFA_FECHAELIMINADO')->whereNotNull('TIFA_CATEGORIA')->distinct()->pluck('TIFA_CATEGORIA'))
            ->merge(DB::table('TIC_PROVEEDORES')->whereNull('TIPV_FECHAELIMINADO')->whereNotNull('TIPV_CATEGORIA')->distinct()->pluck('TIPV_CATEGORIA'))
            ->filter(fn ($x) => $x && $x !== self::NO_TI)->unique(fn ($x) => mb_strtolower($x))->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

        return $c;
    }

    protected static function texto(mixed $v, int $max): string
    {
        return mb_substr(trim((string) $v), 0, $max);
    }

    protected static function empresa(mixed $v): string
    {
        $e = self::texto($v, 80);
        if ($e !== '' && ! PlataformaTiCatalogo::empresaValida($e)) {
            throw ValidationException::withMessages(['empresa' => 'Esa compañía no existe.']);
        }

        return $e;
    }

    public static function fecha(mixed $v): string
    {
        return PresupuestoServicio::fechaFactura($v);
    }

    /** Categoría aprendida para un NIT. */
    public function categoriaDe(?string $nit): string
    {
        return $nit ? (string) ProveedorTi::where('TIPV_NIT', $nit)->value('TIPV_CATEGORIA') : '';
    }

    /** facRecordar_: guarda NIT → categoría. */
    public function recordar(?string $nit, ?string $nombre, ?string $categoria): void
    {
        if (! $nit || ! $categoria) {
            return;
        }
        $p = ProveedorTi::withTrashed()->firstOrNew(['TIPV_NIT' => $nit]);
        if ($p->trashed()) {
            $p->restore();
        }
        $p->TIPV_NOMBRE = $nombre ?: $p->TIPV_NOMBRE;
        $p->TIPV_CATEGORIA = $categoria;
        $p->save();
    }

    /**
     * Revisar factura (api_facturaGuardar). $version = TIFA_FECHAMODIFICADO que vio el usuario (control de concurrencia).
     *
     * @return array{estado:string,tambien:int}
     */
    public function revisar(Factura $f, array $d, ?string $version = null): array
    {
        $actual = (string) ($f->TIFA_FECHAMODIFICADO ?? $f->TIFA_FECHACREADO);
        if ($version !== null && $version !== $actual) {
            throw ValidationException::withMessages(['factura' => 'La lista cambió: actualiza la pantalla y vuelve a intentarlo.']);
        }
        $emp = self::empresa($d['empresa'] ?? '');
        $cat = self::texto($d['categoria'] ?? '', 100);
        $fecha = self::fecha($d['fecha'] ?? '') ?: ($f->TIFA_FECHA?->format('Y-m-d') ?? '');
        $total = ($d['total'] ?? '') === '' || $d['total'] === null ? (float) $f->TIFA_TOTAL : Texto::numero($d['total']);
        $n = [
            'TIFA_FECHA' => $fecha ?: null, 'TIFA_EMPRESA' => $emp ?: $f->TIFA_EMPRESA, 'TIFA_PROVEEDOR' => self::texto($d['proveedor'] ?? '', 200) ?: $f->TIFA_PROVEEDOR,
            'TIFA_NIT' => PresupuestoServicio::nit($d['nit'] ?? '') ?: $f->TIFA_NIT, 'TIFA_CATEGORIA' => $cat ?: $f->TIFA_CATEGORIA,
            'TIFA_CONCEPTO' => self::texto($d['concepto'] ?? '', 200) ?: $f->TIFA_CONCEPTO, 'TIFA_TOTAL' => $total,
        ];
        if (array_key_exists('numero', $d) && self::texto($d['numero'], 40) !== '') {
            $n['TIFA_NUMERO'] = self::texto($d['numero'], 40);
        }
        $n['EMPL_ID'] = ConfiguracionTiServicio::emplId($n['TIFA_EMPRESA']);
        $n['TIFA_ESTADO'] = self::estado($n['TIFA_FECHA'], (float) $n['TIFA_TOTAL'], $n['TIFA_EMPRESA'], $n['TIFA_CATEGORIA']);
        $this->validarDuplicado($n['TIFA_NIT'], $n['TIFA_NUMERO'] ?? $f->TIFA_NUMERO, $f->TIFA_ID);

        return DB::transaction(function () use ($f, $n) {
            $f->update($n);
            $resto = 0;
            if ($n['TIFA_CATEGORIA'] && $n['TIFA_NIT']) {
                $this->recordar($n['TIFA_NIT'], $n['TIFA_PROVEEDOR'], $n['TIFA_CATEGORIA']);
                $resto = $this->propagar($n['TIFA_NIT'], $n['TIFA_CATEGORIA'], $f->TIFA_ID);
            }

            return ['estado' => $n['TIFA_ESTADO'], 'tambien' => $resto];
        });
    }

    /** Las demás facturas del NIT que esperaban categoría la toman (con «No es de TI», todas las no procesadas). */
    public function propagar(string $nit, string $categoria, ?int $excepto = null): int
    {
        $n = 0;
        foreach (Factura::where('TIFA_NIT', $nit)->when($excepto, fn ($q) => $q->where('TIFA_ID', '!=', $excepto))->whereNotIn('TIFA_ESTADO', ['Por revisar', 'Procesada'])->get() as $x) {
            if ($x->TIFA_CATEGORIA && $categoria !== self::NO_TI) {
                continue;
            }
            $x->update(['TIFA_CATEGORIA' => $categoria, 'TIFA_ESTADO' => $categoria === self::NO_TI ? 'Ignorada' : ($x->TIFA_EMPRESA ? 'Procesada' : 'Por clasificar')]);
            $n++;
        }

        return $n;
    }

    protected function validarDuplicado(?string $nit, ?string $numero, ?int $excepto = null): void
    {
        if ($nit && $numero && Factura::where('TIFA_NIT', $nit)->where('TIFA_NUMERO', $numero)->when($excepto, fn ($q) => $q->where('TIFA_ID', '!=', $excepto))->exists()) {
            throw ValidationException::withMessages(['numero' => 'Ya está registrada la factura '.$numero.' de ese NIT.']);
        }
    }

    /** Carga manual de una factura con su PDF o XML. */
    public function crear(array $d, ?UploadedFile $archivo): Factura
    {
        $fecha = self::fecha($d['fecha'] ?? '');
        $total = Texto::numero($d['total'] ?? 0);
        $nit = PresupuestoServicio::nit($d['nit'] ?? '');
        $numero = self::texto($d['numero'] ?? '', 40);
        $err = [];
        if ($fecha === '') {
            $err['fecha'] = 'Escribe la fecha de la factura.';
        }
        if (! $total) {
            $err['total'] = 'Escribe el total con IVA.';
        }
        if (self::texto($d['proveedor'] ?? '', 200) === '' && $nit === '') {
            $err['proveedor'] = 'Escribe el proveedor o su NIT.';
        }
        if ($err) {
            throw ValidationException::withMessages($err);
        }
        $this->validarDuplicado($nit, $numero);
        $this->validarArchivo($archivo);
        $emp = self::empresa($d['empresa'] ?? '');
        $cat = self::texto($d['categoria'] ?? '', 100) ?: $this->categoriaDe($nit);
        $subtotal = ($d['subtotal'] ?? '') === '' ? 0.0 : Texto::numero($d['subtotal']);
        $iva = ($d['iva'] ?? '') === '' ? 0.0 : Texto::numero($d['iva']);

        return DB::transaction(function () use ($d, $archivo, $fecha, $total, $nit, $numero, $emp, $cat, $subtotal, $iva) {
            $f = Factura::create([
                'TIFA_FECHA' => $fecha, 'TIFA_EMPRESA' => $emp ?: null, 'EMPL_ID' => ConfiguracionTiServicio::emplId($emp), 'TIFA_PROVEEDOR' => self::texto($d['proveedor'] ?? '', 200) ?: null,
                'TIFA_NIT' => $nit ?: null, 'TIFA_NUMERO' => $numero, 'TIFA_CATEGORIA' => $cat ?: null, 'TIFA_CONCEPTO' => self::texto($d['concepto'] ?? '', 200) ?: null,
                'TIFA_SUBTOTAL' => $subtotal, 'TIFA_IVA' => $iva, 'TIFA_TOTAL' => $total, 'TIFA_ESTADO' => self::estado($fecha, $total, $emp, $cat), 'TIFA_ORIGEN' => 'Manual',
            ]);
            if ($archivo) {
                $nombre = preg_replace('/[^\w.\- ]+/u', '_', $archivo->getClientOriginalName());
                $ruta = $archivo->storeAs('tic/facturas/'.substr($fecha, 0, 4).'/'.$f->TIFA_ID, $nombre, config('filesystems.archivos'));
                $f->update(['TIFA_ARCHIVO' => $ruta, 'TIFA_ARCHIVONOMBRE' => mb_substr($archivo->getClientOriginalName(), 0, 250)]);
            }
            if ($cat && $nit) {
                $this->recordar($nit, $f->TIFA_PROVEEDOR, $cat);
            }

            return $f;
        });
    }

    public function validarArchivo(?UploadedFile $f): void
    {
        if ($f && (! $f->isValid() || ! in_array(mb_strtolower($f->getClientOriginalExtension()), self::EXTENSIONES, true) || $f->getSize() > 10 * 1024 * 1024)) {
            throw ValidationException::withMessages(['archivo' => 'Sube el PDF o XML de la factura (máximo 10 MB).']);
        }
    }

    /** api_facturasLimpiar: las «Por revisar» sin NIT ni número pasan a Ignorada / «No es de TI». */
    public function limpiar(): int
    {
        $n = 0;
        foreach (Factura::where('TIFA_ESTADO', 'Por revisar')->get() as $f) {
            if (! $f->TIFA_NIT && ! $f->TIFA_NUMERO) {
                $f->update(['TIFA_ESTADO' => 'Ignorada', 'TIFA_CATEGORIA' => self::NO_TI]);
                $n++;
            }
        }

        return $n;
    }

    /** Alta o cambio de la memoria NIT → categoría; con propagar, la aplica a las facturas que la esperaban. */
    public function guardarProveedor(array $d, ?ProveedorTi $p = null): array
    {
        $nit = PresupuestoServicio::nit($d['nit'] ?? '');
        $cat = self::texto($d['categoria'] ?? '', 100);
        if ($nit === '') {
            throw ValidationException::withMessages(['nit' => 'Escribe el NIT (solo números, sin dígito de verificación).']);
        }
        if ($cat === '') {
            throw ValidationException::withMessages(['categoria' => 'Elige la categoría del presupuesto (o «No es de TI»).']);
        }
        if (! $p?->exists) {
            $p = ProveedorTi::onlyTrashed()->where('TIPV_NIT', $nit)->first(); // el NIT es único aun borrado: se reutiliza
            $p?->restore();
        }
        $otro = ProveedorTi::where('TIPV_NIT', $nit)->when($p, fn ($q) => $q->where('TIPV_ID', '!=', $p->TIPV_ID))->exists();
        if ($otro) {
            throw ValidationException::withMessages(['nit' => 'Ese NIT ya tiene categoría: edítalo en la lista.']);
        }
        $p ??= new ProveedorTi;
        $p->fill(['TIPV_NIT' => $nit, 'TIPV_NOMBRE' => self::texto($d['nombre'] ?? '', 200) ?: null, 'TIPV_CATEGORIA' => $cat])->save();

        return ['proveedor' => $p, 'tambien' => $this->propagar($nit, $cat)];
    }
}
