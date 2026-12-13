<?php

namespace App\Nucleo\Backend\Contratos;

use App\Models\User;

/**
 * Una carga masiva por Excel (Sistema › Cargas masivas). Cada módulo define la suya y la anota en
 * config/cargas_masivas.php; el Núcleo pone todo lo demás: plantilla con listas desplegables,
 * lectura del archivo, limpieza de valores, revisión fila por fila antes de guardar, guardado,
 * archivo con los errores para corregir y volver a subir, e historial.
 *
 * Columnas (columnas()): cada una es
 *   ['clave' => 'Serial', 'titulo' => 'Serial', 'requerido' => false, 'tipo' => 'texto',
 *    'lista' => [...], 'ayuda' => '...', 'ejemplo' => '...', 'alias' => ['serie', ...], 'largo' => 50]
 * tipo: texto | numero | entero | fecha (queda Y-m-d) | sino (queda 'Sí'/'No') | lista | correo.
 * El encabezado del Excel se reconoce por el título, la clave o un alias, sin importar mayúsculas,
 * tildes, espacios ni el «*» de obligatorio.
 */
abstract class ImportadorExcel
{
    /** true mientras se revisa el archivo: lo que se guarde se deshace al final. */
    public bool $simulando = false;

    abstract public function titulo(): string;

    /** Una línea: qué se carga y qué pasa con lo que ya existe. */
    public function descripcion(): string
    {
        return '';
    }

    /** Área donde aparece en Sistema › Cargas masivas (Tecnología, Personas, Mantenimiento…). */
    public function area(): string
    {
        return 'General';
    }

    public function icono(): string
    {
        return 'fas fa-file-excel';
    }

    abstract public function puede(?User $usuario): bool;

    /** @return array<int, array<string, mixed>> */
    abstract public function columnas(): array;

    /** Cómo se reconoce un registro que ya existe, en palabras (se muestra en la pantalla y en la plantilla). */
    public function reglaActualizar(): string
    {
        return 'Cada fila crea un registro nuevo.';
    }

    /**
     * Guarda una fila. $fila trae los valores ya limpios, por clave de columna (solo las columnas que
     * vienen en el archivo). Devuelve ['accion' => 'creado'|'actualizado'|'omitido', 'ref' => 'texto
     * corto para reconocerlo', 'mensaje' => opcional]. Si la fila no sirve, lanza ValidationException
     * (sus claves pueden ser claves de columna) o \RuntimeException con el motivo.
     */
    abstract public function guardar(array $fila): array;

    /**
     * Revisión sin guardar. Por defecto se llama a guardar() dentro de una transacción que se deshace
     * (así se valida exactamente igual). Sobrescríbala si guardar() hace algo fuera de la base de
     * datos (enviar correos, llamar a otro sistema): mientras $simulando, no lo haga.
     */
    public function simular(array $fila): array
    {
        return $this->guardar($fila);
    }

    /** Filas actuales con las mismas claves de columna, para «plantilla con los datos actuales» (null = no se ofrece). */
    public function filasActuales(): ?iterable
    {
        return null;
    }

    /** Pantalla a la que se vuelve después de cargar. */
    public function urlVolver(): ?string
    {
        return null;
    }

    public function maxFilas(): int
    {
        return 5000;
    }
}
