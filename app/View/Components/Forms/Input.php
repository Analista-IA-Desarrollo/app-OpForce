<?php

namespace App\View\Components\Forms;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Input extends Component
{
    public $type;

    public $column;

    public $name;

    public $label;

    public $value;

    public $dataArray;

    public $tags;

    public $ajax;

    public $multiple;

    public $class;

    public $allowNew;

    public $dependiente;

    public $textHelp;

    public $addon;

    public $readonly;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($type, $name, $label, $value = null, $column = 12, $data = null, $tags = null, $ajax = null, $multiple = null, $class = null, $allowNew = null, $dependiente = null, $addon = null, $textHelp = null, $readonly = false)
    {

        $this->type = $type;
        $this->name = $name;
        $this->label = $label;
        $this->value = $value;
        $this->column = $column;
        $this->dataArray = $data;
        $this->tags = $tags;
        $this->ajax = $ajax;
        $this->multiple = $multiple;
        $this->class = $class;
        $this->allowNew = $allowNew;
        $this->dependiente = $dependiente;
        $this->textHelp = $textHelp;
        $this->readonly = filter_var($readonly, FILTER_VALIDATE_BOOLEAN);

        if ($type == 'currency') {
            $this->addon['pos'] = 'left';
            $this->addon['icon'] = 'fas fa-dollar-sign';
        } else {
            $this->addon = $addon;
        }
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return view('components.forms.input');
    }
}
