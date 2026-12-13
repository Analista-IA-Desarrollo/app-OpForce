<?php

namespace App\Modulos\Personal\Backend\Servicios;

use App\Models\User;
use App\Modulos\Personal\Backend\Modelos\Cargo;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Contratos\ImportadorExcel;
use App\Nucleo\Backend\Modelos\UnidadNegocio;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Carga masiva de personas (terceros: empleados, contratistas…). Se reconocen por la cédula: si ya
 * existe se actualiza, si no se crea. Igual que en el formulario, a cada persona nueva OpForce le crea
 * su usuario (usuario y contraseña = cédula, rol empleado) y, si trae correo, le avisa por correo.
 */
class PersonasImportador extends ImportadorExcel
{
    /** Cédulas que van apareciendo en el archivo (para aceptar jefes que se crean en el mismo archivo). */
    protected array $enArchivo = [];

    public function titulo(): string
    {
        return 'Personas (terceros)';
    }

    public function descripcion(): string
    {
        return 'Empleados y contratistas con su cargo, jefe y unidad de negocio. Cada persona nueva recibe su usuario de OpForce.';
    }

    public function area(): string
    {
        return 'Personas';
    }

    public function icono(): string
    {
        return 'fas fa-users';
    }

    public function puede(?User $usuario): bool
    {
        return (bool) $usuario && ($usuario->hasAnyRole(['owner', 'admin']) || $usuario->can('tercero-create'));
    }

    public function reglaActualizar(): string
    {
        return 'Se reconocen por la cédula: si ya existe, se actualiza; si no, se crea con su usuario (usuario y contraseña inicial = cédula). Las celdas vacías no borran nada.';
    }

    public function urlVolver(): ?string
    {
        return route('cnfg-organizacionales.terceros.index');
    }

    protected function cargos(): array
    {
        return Cargo::query()->orderBy('CARG_DESCRIPCION')->pluck('CARG_DESCRIPCION', 'CARG_ID')->all();
    }

    protected function unidades(): array
    {
        return UnidadNegocio::query()->orderBy('UNNE_DESCRIPCION')->pluck('UNNE_DESCRIPCION', 'UNNE_ID')->all();
    }

    public function columnas(): array
    {
        return [
            ['clave' => 'cedula', 'titulo' => 'Cédula', 'requerido' => true, 'largo' => 50, 'ayuda' => 'Sin puntos ni espacios.', 'ejemplo' => '1144000000', 'alias' => ['identificacion', 'documento', 'nit']],
            ['clave' => 'nombre', 'titulo' => 'Nombre completo', 'requerido' => true, 'largo' => 100, 'ejemplo' => 'ANA MARÍA PÉREZ GÓMEZ', 'alias' => ['nombre', 'nombres y apellidos']],
            ['clave' => 'cargo', 'titulo' => 'Cargo', 'tipo' => 'lista', 'lista' => array_values($this->cargos()), 'ayuda' => 'Obligatorio para personas nuevas. Si no está en la lista, créelo primero en Cargos.'],
            ['clave' => 'jefe', 'titulo' => 'Cédula del jefe', 'largo' => 50, 'ayuda' => 'Debe existir en OpForce o venir antes en este mismo archivo.', 'alias' => ['jefe', 'cedula jefe']],
            ['clave' => 'unidad', 'titulo' => 'Unidad de negocio', 'tipo' => 'lista', 'lista' => array_values($this->unidades())],
            ['clave' => 'codigo', 'titulo' => 'Código externo', 'largo' => 50, 'ayuda' => 'Código en la nómina u otro sistema.'],
            ['clave' => 'correo', 'titulo' => 'Correo', 'tipo' => 'correo', 'ayuda' => 'Es el correo de su usuario de OpForce (se le avisa por correo).', 'ejemplo' => 'ana.perez@empresa.com', 'alias' => ['email']],
            ['clave' => 'activo', 'titulo' => 'Activo', 'tipo' => 'sino', 'ayuda' => 'Si se deja vacío, una persona nueva queda activa.'],
        ];
    }

    /** Valida y arma los cambios; no guarda. */
    protected function preparar(array $f): array
    {
        $ced = preg_replace('/[\s.]/u', '', (string) $f['cedula']);
        if ($ced === '') {
            throw new RuntimeException('Falta la cédula.');
        }
        $t = Tercero::withTrashed()->where('TERC_IDENTIFICACION', $ced)->first();
        $cambios = ['TERC_IDENTIFICACION' => $ced];
        if (($f['nombre'] ?? '') !== '') {
            $cambios['TERC_NOMBRE'] = mb_strtoupper(mb_substr($f['nombre'], 0, 100));
        }
        if (($f['cargo'] ?? '') !== '') {
            $cambios['CARG_ID'] = array_search($f['cargo'], $this->cargos(), true) ?: null;
        }
        if (($f['unidad'] ?? '') !== '') {
            $cambios['UNNE_ID'] = array_search($f['unidad'], $this->unidades(), true) ?: null;
        }
        if (($f['jefe'] ?? '') !== '') {
            $cj = preg_replace('/[\s.]/u', '', (string) $f['jefe']);
            if ($cj === $ced) {
                throw new RuntimeException('Una persona no puede ser su propio jefe.');
            }
            $jefe = Tercero::query()->where('TERC_IDENTIFICACION', $cj)->value('TERC_ID');
            if (! $jefe && ! isset($this->enArchivo[$cj])) {
                throw new RuntimeException('El jefe con cédula «'.$cj.'» no existe en OpForce (ni viene antes en el archivo).');
            }
            $cambios['JEFE_ID'] = $jefe;
            $cambios['_jefe'] = $cj;
        }
        if (($f['codigo'] ?? '') !== '') {
            $cambios['TERC_CODIGOEXTERNO'] = mb_substr($f['codigo'], 0, 50);
        }
        if (($f['activo'] ?? '') !== '') {
            $cambios['TERC_ACTIVO'] = $f['activo'] === 'Sí';
        } elseif (! $t) {
            $cambios['TERC_ACTIVO'] = true;
        }
        $correo = $f['correo'] ?? '';
        if ($correo !== '') {
            $otro = User::where('email', $correo)->where('cedula', '<>', $ced)->value('username');
            if ($otro) {
                throw new RuntimeException('El correo «'.$correo.'» ya es de otro usuario ('.$otro.').');
            }
        }

        return [$t, $cambios, $correo];
    }

    public function simular(array $fila): array
    {
        $this->validarNuevo($fila);
        [$t, $cambios] = $this->preparar($fila);
        $this->enArchivo[$cambios['TERC_IDENTIFICACION']] = true;
        if (! $t) {
            return ['accion' => 'creado', 'ref' => $cambios['TERC_IDENTIFICACION'].' · '.($cambios['TERC_NOMBRE'] ?? '')];
        }
        $dif = $this->diferencias($t, $cambios, $fila['correo'] ?? '');

        return $dif || $t->trashed()
            ? ['accion' => 'actualizado', 'ref' => $t->TERC_IDENTIFICACION.' · '.($cambios['TERC_NOMBRE'] ?? $t->TERC_NOMBRE), 'mensaje' => $t->trashed() ? 'Estaba eliminada: se restaura.' : 'Cambia: '.implode(', ', $dif)]
            : ['accion' => 'omitido', 'ref' => $t->TERC_IDENTIFICACION.' · '.$t->TERC_NOMBRE, 'mensaje' => 'Ya estaba igual.'];
    }

    protected function validarNuevo(array $f): void
    {
        $ced = preg_replace('/[\s.]/u', '', (string) ($f['cedula'] ?? ''));
        if (! Tercero::withTrashed()->where('TERC_IDENTIFICACION', $ced)->exists()) {
            $err = [];
            if (($f['nombre'] ?? '') === '') {
                $err['nombre'] = 'Es obligatorio para una persona nueva.';
            }
            if (($f['cargo'] ?? '') === '') {
                $err['cargo'] = 'Es obligatorio para una persona nueva.';
            }
            if ($err) {
                throw ValidationException::withMessages($err);
            }
        }
    }

    protected function diferencias(Tercero $t, array $c, string $correo): array
    {
        $nombres = ['TERC_NOMBRE' => 'nombre', 'CARG_ID' => 'cargo', 'UNNE_ID' => 'unidad', 'JEFE_ID' => 'jefe', 'TERC_CODIGOEXTERNO' => 'código', 'TERC_ACTIVO' => 'activo'];
        $dif = [];
        foreach ($nombres as $col => $txt) {
            if (array_key_exists($col, $c) && (string) $t->{$col} !== (string) $c[$col] && ! ($col === 'TERC_ACTIVO' && (bool) $t->{$col} === (bool) $c[$col])) {
                $dif[] = $txt;
            }
        }
        if (isset($c['_jefe']) && $c['JEFE_ID'] === null) {
            $dif[] = 'jefe';
        }
        if ($correo !== '' && User::where('cedula', $t->TERC_IDENTIFICACION)->value('email') !== $correo) {
            $dif[] = 'correo';
        }

        return array_values(array_unique($dif));
    }

    public function guardar(array $fila): array
    {
        $this->validarNuevo($fila);
        [$t, $cambios, $correo] = $this->preparar($fila);
        if (isset($cambios['_jefe']) && $cambios['JEFE_ID'] === null) {
            $cambios['JEFE_ID'] = Tercero::query()->where('TERC_IDENTIFICACION', $cambios['_jefe'])->value('TERC_ID');
        }
        unset($cambios['_jefe']);
        $this->enArchivo[$cambios['TERC_IDENTIFICACION']] = true;
        if (! $t) {
            $t = new Tercero;
            $t->fill($cambios);
            if ($correo !== '') {
                $t->email = $correo;
            }
            $t->save();

            return ['accion' => 'creado', 'ref' => $t->TERC_IDENTIFICACION.' · '.$t->TERC_NOMBRE];
        }
        $dif = $this->diferencias($t, $cambios, $correo);
        $restaurar = $t->trashed();
        if (! $dif && ! $restaurar) {
            return ['accion' => 'omitido', 'ref' => $t->TERC_IDENTIFICACION.' · '.$t->TERC_NOMBRE, 'mensaje' => 'Ya estaba igual.'];
        }
        if ($restaurar) {
            $t->restore();
        }
        $t->fill($cambios);
        // El observador copia el correo al usuario: si no viene, se conserva el que tiene.
        $t->email = $correo !== '' ? $correo : User::where('cedula', $t->getOriginal('TERC_IDENTIFICACION'))->value('email');
        $t->save();

        return ['accion' => 'actualizado', 'ref' => $t->TERC_IDENTIFICACION.' · '.$t->TERC_NOMBRE, 'mensaje' => ($restaurar ? 'Restaurada. ' : '').($dif ? 'Cambia: '.implode(', ', $dif) : '')];
    }

    public function filasActuales(): ?iterable
    {
        $cargos = $this->cargos();
        $unidades = $this->unidades();
        $ced = Tercero::query()->pluck('TERC_IDENTIFICACION', 'TERC_ID')->all();
        $correos = User::query()->whereNotNull('cedula')->pluck('email', 'cedula')->all();
        foreach (Tercero::query()->orderBy('TERC_NOMBRE')->cursor() as $t) {
            $c = $correos[$t->TERC_IDENTIFICACION] ?? '';
            yield [
                'cedula' => $t->TERC_IDENTIFICACION, 'nombre' => $t->TERC_NOMBRE, 'cargo' => $cargos[$t->CARG_ID] ?? '', 'jefe' => $ced[$t->JEFE_ID] ?? '',
                'unidad' => $unidades[$t->UNNE_ID] ?? '', 'codigo' => $t->TERC_CODIGOEXTERNO, 'correo' => str_ends_with((string) $c, '@sinemail.com') ? '' : $c,
                'activo' => $t->TERC_ACTIVO ? 'Sí' : 'No',
            ];
        }
    }
}
