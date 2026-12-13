<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Logo extends Component
{
    public $posX;

    public $posY;

    public $background;

    public $height;

    public $url;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($posX = 'left', $posY = 'top', $background = false, $height = null, $logoEmp = false)
    {
        $this->posX = $posX;
        $this->posY = $posY;
        $this->background = $background;
        $this->height = $height;

        if ($logoEmp) {
            $this->url = \File::exists('assets/images/logo-emp.png') ? asset('assets/images/logo-emp.png') : null;
        } elseif ($background) {
            $this->url = get_logo_background();
        } else {
            $this->url = get_logo();
        }
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return view('components.logo');
    }
}
