<?php

namespace App\Nucleo\Backend\Servicios\Navegacion;

use Illuminate\Support\Str;

/**
 * Mini guía de la pantalla actual (botón «Guía» junto al título).
 * Toma la guía de config/guias.php por la URL de la opción del menú; las
 * pantallas de crear, editar y ver heredan la guía de su opción.
 */
class GuiaServicio
{
    /** @return array{titulo:string, para:string, pasos:array, impacta:?string}|null */
    public static function actual(?array $item, ?array $area): ?array
    {
        $ruta = trim(request()->path(), '/');
        $guias = config('guias', []);

        // Inicio de un área (espacio/{area})
        if (Str::startsWith($ruta, 'espacio/') && $area) {
            return [
                'titulo' => 'Inicio de '.$area['name'],
                'para' => $area['description'] ?? 'Resumen del área: indicadores, alertas y accesos.',
                'pasos' => ['Revisa los indicadores del periodo (cámbialo arriba).', 'Atiende las alertas en rojo.', 'Entra a cada opción desde los accesos o el menú del área.'],
                'impacta' => 'Solo consulta: los números salen de lo que se registra en las opciones del área.',
            ];
        }
        if (! $item) {
            return null;
        }
        $url = trim($item['url'] ?? '', '/');
        $base = $guias[$url] ?? null;
        $tipo = static::tipo($ruta, $url);

        if ($tipo === 'lista') {
            return $base ? ['titulo' => $item['label']] + $base + ['impacta' => null] : [
                'titulo' => $item['label'],
                'para' => $item['description'] ?: 'Consulta y gestión de '.Str::lower($item['label']).'.',
                'pasos' => ['Busca con la caja de búsqueda (o la tecla /).', 'Doble clic en una fila para editarla sin salir de la lista.', 'Usa Columnas para mostrar u ocultar datos y exporta a Excel o PDF.'],
                'impacta' => null,
            ];
        }
        $para = $base['para'] ?? ($item['description'] ?: $item['label']);

        return match ($tipo) {
            'crear' => ['titulo' => 'Nuevo · '.$item['label'], 'para' => $para,
                'pasos' => ['Llena los campos; los marcados con * son obligatorios.', 'Guarda. Si falta algo, el campo se marca en rojo y nada se pierde.'],
                'impacta' => $base['impacta'] ?? null],
            'editar' => ['titulo' => 'Editar · '.$item['label'], 'para' => $para,
                'pasos' => ['Cambia solo lo necesario.', 'Guarda: queda registrado quién hizo el cambio y cuándo (auditoría).'],
                'impacta' => $base['impacta'] ?? null],
            default => ['titulo' => $item['label'], 'para' => $para,
                'pasos' => $base['pasos'] ?? ['Revisa la información.', 'Usa los botones de arriba para editar, imprimir o volver.'],
                'impacta' => $base['impacta'] ?? null],
        };
    }

    protected static function tipo(string $ruta, string $url): string
    {
        if ($ruta === $url) {
            return 'lista';
        }
        $resto = trim(Str::after($ruta, $url), '/');
        if (preg_match('#(^|/)(create|nuevo|nueva)$#', $resto)) {
            return 'crear';
        }
        if (preg_match('#(^|/)edit(ar)?$#', $resto)) {
            return 'editar';
        }

        return $resto === '' ? 'lista' : 'ver';
    }
}
