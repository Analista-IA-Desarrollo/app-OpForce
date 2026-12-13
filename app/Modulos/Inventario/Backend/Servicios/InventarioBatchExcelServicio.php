<?php

namespace App\Modulos\Inventario\Backend\Servicios;

use App\Modulos\Inventario\Backend\Modelos\Inventario;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class InventarioBatchExcelServicio
{
    private $path;

    private $data;

    public function build()
    {
        $this->data = Inventario::whereNull('INVE_FECHANOTIFICACION')->get();

        // Si no hay registros nuevos, salir
        if (isset($this->data) && $this->data->isEmpty()) {
            return;
        }

        $fecha = now()->format('Ymd_His');
        $filename = 'Inventarios_'.$fecha;
        $this->makeExcel($this->data, $filename);

        return $this->path;
    }

    public function delete()
    {
        // Borrar archivo.
        try {
            if ($this->path && file_exists($this->path)) {
                unlink($this->path);
                $this->path = null; // Limpiar la referencia

                return true;
            }

            return false; // No había archivo que borrar
        } catch (\Exception $e) {
            \Log::error('Error deleting Excel file: '.$e->getMessage());

            return false;
        }
    }

    public function getData()
    {
        return $this->data;
    }

    private function makeExcel($eloquent, $namefile): void
    {
        $columns = array_keys($eloquent->toArray()[0]);
        $data = $eloquent->toArray();
        array_unshift($data, $columns);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data);

        // Resaltar la primer fila en negrita
        $highestColumn = $sheet->getHighestColumn();
        $range = 'A1:'.$highestColumn.'1';
        $sheet->getStyle($range)->getFont()->setBold(true);

        foreach ($sheet->getColumnIterator() as $column) {
            $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $path = storage_path('app/Inventarios').'/'.$namefile.'.xlsx';
        $writer->save($path);

        $this->path = $path;
    }
}
