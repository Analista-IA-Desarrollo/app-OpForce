<?php

namespace App\Modulos\Tic\Backend\Servicios\Documentos;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Documento;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Documentos de calidad del área de TI (§3.9, §1.21). Sin Google Drive (D11): el archivo se sube y se versiona
 * en OpForce. Cada versión es una fila (código + compañía + versión únicos); al subir una versión nueva la
 * anterior queda Obsoleta. Lo importado de Drive conserva su ruta y su enlace.
 */
class DocumentosServicio
{
    /** DOC_TIPOS (gs:4437). */
    public const TIPOS = ['Política', 'Procedimiento', 'Instructivo', 'Formato', 'Manual', 'Plan', 'Acta', 'Informe', 'Auditoría', 'Contrato',
        'Requerimientos', 'Caracterización', 'Anexo', 'Perfil de cargo', 'Documento general', 'Otro'];

    public const ESTADOS = ['Vigente', 'En revisión', 'Borrador', 'Obsoleto'];

    public const TODAS = 'Todas';

    public const EXTENSIONES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'txt', 'csv', 'png', 'jpg', 'jpeg', 'zip', 'vsdx', 'drawio'];

    public const MAX_KB = 25600; // 25 MB

    /** docEstadoRev_ (gs:4467): '' | Vencida | Por vencer (30 días). */
    public static function estadoRevision(?string $estado, mixed $revision, ?string $hoy = null): string
    {
        if ($estado === 'Obsoleto' || ! $revision) {
            return '';
        }
        $rev = substr($revision instanceof \DateTimeInterface ? $revision->format('Y-m-d') : (string) $revision, 0, 10);
        $hoy ??= date('Y-m-d');
        if ($rev < $hoy) {
            return 'Vencida';
        }

        return $rev <= date('Y-m-d', strtotime($hoy.' +30 days')) ? 'Por vencer' : '';
    }

    /** Compañía visible del documento. */
    public static function empresa(Documento $d): string
    {
        return $d->TIDO_TODAS ? self::TODAS : (string) $d->TIDO_EMPRESA;
    }

    /** Texto en el que busca la caja de búsqueda (sin tildes, minúsculas). */
    public static function textoBusqueda(Documento $d): string
    {
        return mb_strtolower(Texto::sinTildes(implode(' ', [$d->TIDO_NOMBRE, $d->TIDO_CODIGO, $d->TIDO_TIPO, self::empresa($d), $d->TIDO_PROCESO, $d->TIDO_RUTA,
            $d->TIDO_ETIQUETAS, $d->TIDO_DESCRIPCION, $d->TIDO_ENTIDAD, $d->TIDO_ALCANCE, $d->TIDO_ESTADO, $d->TIDO_VERSION])));
    }

    /** Búsqueda del original: sin tildes y deben coincidir todas las palabras. */
    public static function coincide(string $texto, string $q): bool
    {
        foreach (preg_split('/\s+/', mb_strtolower(Texto::sinTildes(trim($q))), -1, PREG_SPLIT_NO_EMPTY) as $p) {
            if (! str_contains($texto, $p)) {
                return false;
            }
        }

        return true;
    }

    /** @return Collection<int,Documento> */
    public function todos(): Collection
    {
        return Documento::with('responsable:id,name,email')->orderBy('TIDO_CODIGO')->orderBy('TIDO_NOMBRE')->get();
    }

    /**
     * Pantalla: indicadores, matriz compañía × tipo y la lista filtrada (hasta 300).
     *
     * @param  array{q?:string,tipo?:string,empresa?:string,estado?:string,rev?:string}  $f
     */
    public function pantalla(array $f): array
    {
        $hoy = date('Y-m-d');
        $todos = $this->todos();
        $activos = $todos->where('TIDO_ESTADO', '!=', 'Obsoleto');
        $rev = fn (Documento $d) => self::estadoRevision($d->TIDO_ESTADO, $d->TIDO_REVISION, $hoy);
        $kpi = [
            'vigentes' => $activos->where('TIDO_ESTADO', 'Vigente')->count(),
            'registrados' => $activos->count(),
            'vencidos' => $activos->filter(fn ($d) => $rev($d) === 'Vencida')->count(),
            'porVencer' => $activos->filter(fn ($d) => $rev($d) === 'Por vencer')->count(),
            'sinEnlace' => $activos->filter(fn ($d) => ! $d->TIDO_ENLACE && ! $d->TIDO_ARCHIVO)->count(),
        ];
        $empresas = array_merge(PlataformaTiCatalogo::EMPRESAS, [self::TODAS]);
        $matriz = [];
        foreach ($activos as $d) {
            $e = self::empresa($d) ?: 'Sin compañía';
            $t = $d->TIDO_TIPO ?: 'Otro';
            $matriz[$t][$e] = ($matriz[$t][$e] ?? 0) + 1;
        }
        ksort($matriz);

        $estado = $f['estado'] ?? '';
        $lista = $todos->filter(function (Documento $d) use ($f, $estado, $rev) {
            if ($estado === '' && $d->TIDO_ESTADO === 'Obsoleto') {
                return false;
            }
            if ($estado !== '' && $estado !== 'todos' && $d->TIDO_ESTADO !== $estado) {
                return false;
            }
            if (! empty($f['tipo']) && $d->TIDO_TIPO !== $f['tipo']) {
                return false;
            }
            if (! empty($f['empresa']) && self::empresa($d) !== $f['empresa']) {
                return false;
            }
            if (! empty($f['rev']) && $rev($d) !== $f['rev']) {
                return false;
            }

            return empty($f['q']) || self::coincide(self::textoBusqueda($d), $f['q']);
        })->values();

        return ['kpi' => $kpi, 'matriz' => $matriz, 'empresas' => $empresas, 'total' => $lista->count(), 'lista' => $lista->take(300), 'hoy' => $hoy];
    }

    /** Personas que pueden ser responsables (Admin o Equipo, §1.21). */
    public function responsables(): Collection
    {
        return DB::table('users')->whereNull('USER_FECHAELIMINADO')
            ->whereIn('id', DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->whereIn('roles.name', ['ti-admin', 'ti-equipo'])->select('model_id'))
            ->orderBy('name')->get(['id', 'name', 'email']);
    }

    /** Validación del formulario (gs:4444-4465 + §1.21). */
    public function validar(array $d, ?Documento $actual = null): array
    {
        $err = [];
        $t = fn ($k, $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        $v = [
            'TIDO_NOMBRE' => $t('nombre', 200), 'TIDO_CODIGO' => $t('codigo', 40) ?: null, 'TIDO_TIPO' => $t('tipo', 30), 'TIDO_PROCESO' => $t('proceso', 80) ?: null,
            'TIDO_VERSION' => $t('version', 20) ?: null, 'TIDO_ESTADO' => $t('estado', 12) ?: 'Vigente', 'TIDO_ENLACE' => $t('enlace', 500) ?: null,
            'TIDO_DESCRIPCION' => $t('descripcion', 500) ?: null, 'TIDO_ETIQUETAS' => $t('etiquetas', 200) ?: null, 'TIDO_ENTIDAD' => $t('entidad', 100) ?: null,
            'TIDO_ALCANCE' => $t('alcance', 300) ?: null,
        ];
        if ($v['TIDO_NOMBRE'] === '') {
            $err['nombre'] = 'Escribe el nombre del documento.';
        }
        if (! in_array($v['TIDO_TIPO'], self::TIPOS, true)) {
            $err['tipo'] = 'Elige el tipo de documento.';
        }
        if (! in_array($v['TIDO_ESTADO'], self::ESTADOS, true)) {
            $err['estado'] = 'Estado no válido.';
        }
        $empresa = trim((string) ($d['empresa'] ?? ''));
        if ($empresa !== self::TODAS && ! PlataformaTiCatalogo::empresaValida($empresa)) {
            $err['empresa'] = 'Elige la compañía.';
        }
        $v['TIDO_TODAS'] = $empresa === self::TODAS;
        $v['TIDO_EMPRESA'] = $empresa === self::TODAS ? null : $empresa;
        $v['EMPL_ID'] = $empresa === self::TODAS ? null : ConfiguracionTiServicio::emplId($empresa);
        if ($v['TIDO_ENLACE'] && ! preg_match('~^https://~i', $v['TIDO_ENLACE'])) {
            $err['enlace'] = 'El enlace debe empezar por https://';
        }
        foreach (['fecha' => 'TIDO_FECHA', 'revision' => 'TIDO_REVISION'] as $k => $col) {
            $x = trim((string) ($d[$k] ?? ''));
            if ($x !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $x)) {
                $err[$k] = 'Fecha no válida.';
            }
            $v[$col] = $x ?: null;
        }
        $resp = (int) ($d['responsable'] ?? 0);
        if ($resp && ! $this->responsables()->contains('id', $resp) && $resp !== (int) ($actual?->TIDO_RESPONSABLE)) {
            $err['responsable'] = 'El responsable debe ser del equipo de TI.';
        }
        $v['TIDO_RESPONSABLE'] = $resp ?: null;
        if (! $err && $v['TIDO_CODIGO']) {
            $dup = $this->duplicado($v['TIDO_CODIGO'], $v['TIDO_EMPRESA'], $v['TIDO_TODAS'], $v['TIDO_VERSION'], $actual?->TIDO_ID);
            if ($dup) {
                $err['codigo'] = 'Ya existe '.$v['TIDO_CODIGO'].' versión '.($v['TIDO_VERSION'] ?: '(sin versión)').' para '.($v['TIDO_TODAS'] ? 'todas las compañías' : $empresa).'. Cambia la versión o el código.';
            }
        }
        if ($err) {
            throw ValidationException::withMessages($err);
        }

        return $v;
    }

    public function duplicado(string $codigo, ?string $empresa, bool $todas, ?string $version, ?int $excepto = null): bool
    {
        return Documento::whereRaw('lower("TIDO_CODIGO") = ?', [mb_strtolower($codigo)])
            ->where('TIDO_TODAS', $todas)
            ->when(! $todas, fn ($q) => $q->where('TIDO_EMPRESA', $empresa))
            ->whereRaw('coalesce("TIDO_VERSION", \'\') = ?', [(string) $version])
            ->when($excepto, fn ($q) => $q->where('TIDO_ID', '!=', $excepto))
            ->exists();
    }

    public function validarArchivo(?UploadedFile $f): void
    {
        if (! $f) {
            return;
        }
        if (! $f->isValid() || ! in_array(mb_strtolower($f->getClientOriginalExtension()), self::EXTENSIONES, true)) {
            throw ValidationException::withMessages(['archivo' => 'Tipo de archivo no permitido ('.implode(', ', self::EXTENSIONES).').']);
        }
        if ($f->getSize() > self::MAX_KB * 1024) {
            throw ValidationException::withMessages(['archivo' => 'El archivo pesa más de 25 MB.']);
        }
    }

    public function guardar(array $datos, ?UploadedFile $archivo = null, ?Documento $doc = null): Documento
    {
        $v = $this->validar($datos, $doc);
        $this->validarArchivo($archivo);

        return DB::transaction(function () use ($v, $archivo, $doc) {
            $doc ??= new Documento;
            $doc->fill($v);
            $doc->save();
            if ($archivo) {
                $this->adjuntar($doc, $archivo);
            }

            return $doc;
        });
    }

    /** Nueva versión: otra fila con el mismo código y compañía; la anterior pasa a Obsoleto. */
    public function nuevaVersion(Documento $anterior, array $datos, ?UploadedFile $archivo): Documento
    {
        $version = mb_substr(trim((string) ($datos['version'] ?? '')), 0, 20);
        if ($version === '' || $version === (string) $anterior->TIDO_VERSION) {
            throw ValidationException::withMessages(['version' => 'Escribe el número de la versión nueva (distinto de '.($anterior->TIDO_VERSION ?: 'la actual').').']);
        }
        if (! $archivo && ! trim((string) ($datos['enlace'] ?? ''))) {
            throw ValidationException::withMessages(['archivo' => 'Sube el archivo de la versión nueva (o escribe su enlace).']);
        }
        $base = [
            'nombre' => $datos['nombre'] ?? $anterior->TIDO_NOMBRE, 'codigo' => $anterior->TIDO_CODIGO, 'tipo' => $anterior->TIDO_TIPO, 'empresa' => self::empresa($anterior),
            'proceso' => $anterior->TIDO_PROCESO, 'version' => $version, 'estado' => 'Vigente', 'responsable' => $datos['responsable'] ?? $anterior->TIDO_RESPONSABLE,
            'fecha' => ($datos['fecha'] ?? '') ?: date('Y-m-d'), 'revision' => $datos['revision'] ?? '', 'enlace' => $datos['enlace'] ?? '',
            'descripcion' => ($datos['descripcion'] ?? '') ?: $anterior->TIDO_DESCRIPCION, 'etiquetas' => $anterior->TIDO_ETIQUETAS, 'entidad' => $anterior->TIDO_ENTIDAD, 'alcance' => $anterior->TIDO_ALCANCE,
        ];

        return DB::transaction(function () use ($anterior, $base, $archivo) {
            $nuevo = $this->guardar($base, $archivo);
            if ($anterior->TIDO_ESTADO !== 'Obsoleto') {
                $anterior->update(['TIDO_ESTADO' => 'Obsoleto']);
            }

            return $nuevo;
        });
    }

    /** Versiones del mismo documento (mismo código y compañía), la más nueva primero. */
    public function versiones(Documento $d): Collection
    {
        if (! $d->TIDO_CODIGO) {
            return collect([$d]);
        }

        return Documento::with('responsable:id,name')->whereRaw('lower("TIDO_CODIGO") = ?', [mb_strtolower($d->TIDO_CODIGO)])
            ->where('TIDO_TODAS', (bool) $d->TIDO_TODAS)->when(! $d->TIDO_TODAS, fn ($q) => $q->where('TIDO_EMPRESA', $d->TIDO_EMPRESA))
            ->orderByDesc('TIDO_FECHACREADO')->orderByDesc('TIDO_ID')->get();
    }

    public function adjuntar(Documento $doc, UploadedFile $f): void
    {
        $nombre = preg_replace('/[^\w.\- ]+/u', '_', $f->getClientOriginalName()) ?: 'documento.'.$f->getClientOriginalExtension();
        $ruta = $f->storeAs('tic/documentos/'.$doc->TIDO_ID, $nombre, config('filesystems.archivos'));
        $doc->update(['TIDO_ARCHIVO' => $ruta, 'TIDO_ARCHIVONOMBRE' => mb_substr($f->getClientOriginalName(), 0, 250)]);
    }

    public function existeArchivo(Documento $d): bool
    {
        return $d->TIDO_ARCHIVO && disco_archivos()->exists($d->TIDO_ARCHIVO);
    }
}
