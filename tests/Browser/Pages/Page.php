<?php

namespace Tests\Browser\Pages;

use Laravel\Dusk\Browser;
use Laravel\Dusk\Page as BasePage;

abstract class Page extends BasePage
{
    /**
     * Get the global element shortcuts for the site.
     *
     * @return array
     */
    public static function siteElements()
    {
        return [
            '@btnSave' => '.btn.btn-save',
        ];
    }

    public function waitLoadPage(Browser $browser)
    {
        // Esperar que el modal de carga desaparezca
        $browser->waitUntilMissing('.modal-backdrop.fade.in');
    }
}
