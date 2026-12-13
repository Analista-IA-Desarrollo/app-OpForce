<?php

namespace App\View\Components\Forms;

use App\Models\Selector;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Select extends Component
{
    public $column;

    public $name;

    public $label;

    public $required;

    public $dataArray;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($column, $name, $required = false)
    {
        $this->column = $column;
        $this->name = $name;
        $this->required = $required;

        // Obtener los datos para el select desde el modelo
        $select = $this->getSelector();

        $this->label = $select->SELE_LABEL;
        $this->dataArray = model_to_array($select->opciones, 'SEOP_TEXT', 'SEOP_VALUE');
    }

    /**
     * Obtener los datos para el select desde el modelo.
     *
     * @return Selector
     */
    private function getSelector()
    {
        $selector = Selector::with('opciones')
            ->where('SELE_NAME', $this->name)
            ->first();

        if (! $selector) {
            throw new \Exception("No se encontró un selector con el nombre: {$this->name}");
        }

        return $selector;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        // Pasar los datos al componente Input
        return view('components.forms.select', [
            'dataArray' => $this->dataArray,
        ]);
    }
}
