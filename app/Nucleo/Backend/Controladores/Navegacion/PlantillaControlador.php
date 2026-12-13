<?php

namespace App\Nucleo\Backend\Controladores\Navegacion;

use Illuminate\Routing\Controller;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Plantillas de importación generadas a partir del modelo.
 * Si existe public/templates/TemplateImport{Modelo}.xlsx se entrega ese archivo;
 * si no, se arma una plantilla con las columnas que acepta la importación
 * (las mismas que procesa App\Nucleo\Backend\Controladores\Configuracion\ModelControlador::createFromAjax).
 */
class PlantillaControlador extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'permission:app-model']);
    }

    public function descargar(string $modelo)
    {
        abort_unless(preg_match('/^[A-Za-z0-9]+$/', $modelo), 404);
        $fijo = public_path('templates/TemplateImport'.$modelo.'.xlsx');
        if (is_file($fijo)) {
            return response()->download($fijo);
        }
        $class = get_model($modelo);
        abort_unless(class_exists($class), 404);

        $columnas = $this->columnas($class);
        $book = new Spreadsheet;
        $hoja = $book->getActiveSheet()->setTitle('Import'.$modelo);
        $guia = $book->createSheet()->setTitle('Guía');
        $guia->fromArray(['Columna', 'Obligatoria', 'Tipo', 'Cómo llenarla'], null, 'A1');

        foreach ($columnas as $i => $c) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $hoja->setCellValue($col.'1', $c['header']);
            $hoja->getColumnDimension($col)->setWidth(max(14, mb_strlen($c['header']) + 6));
            $hoja->getStyle($col.'1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $hoja->getStyle($col.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($c['required'] ? '1F6F8B' : '566577');
            $guia->fromArray([$c['header'], $c['required'] ? 'Sí' : 'No', $c['tipo'], $c['ayuda']], null, 'A'.($i + 2));
        }
        foreach (['A' => 28, 'B' => 12, 'C' => 14, 'D' => 70] as $col => $w) {
            $guia->getColumnDimension($col)->setWidth($w);
        }
        $guia->getStyle('A1:D1')->getFont()->setBold(true);
        $hoja->freezePane('A2');

        $tmp = tempnam(sys_get_temp_dir(), 'tpl');
        (new Xlsx($book))->save($tmp);

        return response()->download($tmp, 'TemplateImport'.$modelo.'.xlsx')->deleteFileAfterSend();
    }

    /** Columnas que entiende la importación: campos sin prefijo y relaciones por nombre. */
    protected function columnas(string $class): array
    {
        $model = new $class;
        $rules = method_exists($class, 'rules') ? (array) $class::rules() : [];
        $rels = method_exists($class, 'getRelationships') ? collect($class::getRelationships())->where('type', 'BelongsTo') : collect();
        $porFk = $rels->mapWithKeys(fn ($r, $name) => [($r['foreingKey'] ?? '') => ['name' => $name, 'model' => $r['model']]]);
        $prefijo = strtoupper(substr($class::CREATED_AT, 0, 5));
        $out = [];
        foreach ($model->getFillable() as $campo) {
            if (preg_match('/_(CREADOPOR|MODIFICADOPOR|ELIMINADOPOR|FECHACREADO|FECHAMODIFICADO|FECHAELIMINADO)$/', $campo)) {
                continue;
            }
            $r = $rules[$campo] ?? [];
            $r = is_string($r) ? explode('|', $r) : (array) $r;
            $txt = collect($r)->filter(fn ($x) => is_string($x));
            $required = $txt->contains('required');
            if (isset($porFk[$campo]) && $porFk[$campo]) {
                $rel = $porFk[$campo];
                $relClass = get_model($rel['model']);
                $key = class_exists($relClass) && method_exists($relClass, 'getFilterKey') ? $relClass::getFilterKey() : 'nombre';
                $out[] = ['header' => $rel['name'], 'required' => $required, 'tipo' => 'Texto',
                    'ayuda' => 'Escribe el valor exacto de "'.str_replace('_', ' ', strtolower(preg_replace('/^[A-Z]{4}_/', '', $key))).'" tal como existe en el sistema.'];

                continue;
            }
            $tipo = $txt->first(fn ($x) => in_array(explode(':', $x)[0], ['numeric', 'integer', 'date', 'boolean', 'email']));
            $max = $txt->first(fn ($x) => str_starts_with($x, 'max:'));
            $in = $txt->first(fn ($x) => str_starts_with($x, 'in:'));
            $ayuda = match (explode(':', (string) $tipo)[0]) {
                'numeric', 'integer' => 'Número sin puntos ni símbolos.', 'date' => 'Fecha AAAA-MM-DD.', 'boolean' => '1 = sí, 0 = no.', 'email' => 'Correo electrónico.',
                default => 'Texto'.($max ? ' de hasta '.substr($max, 4).' caracteres' : '').'.',
            };
            if ($in) {
                $ayuda .= ' Valores permitidos: '.str_replace(',', ', ', substr($in, 3)).'.';
            }
            $out[] = ['header' => str_starts_with($campo, $prefijo) ? substr($campo, strlen($prefijo)) : $campo, 'required' => $required,
                'tipo' => ['numeric' => 'Número', 'integer' => 'Número', 'date' => 'Fecha', 'boolean' => 'Sí/No', 'email' => 'Correo'][explode(':', (string) $tipo)[0]] ?? 'Texto', 'ayuda' => $ayuda];
        }

        return $out;
    }
}
