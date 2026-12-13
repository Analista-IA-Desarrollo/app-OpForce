<?php

namespace App\Models;

class Menu extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'menus';

    protected $primaryKey = 'MENU_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'MENU_FECHACREADO';

    const UPDATED_AT = 'MENU_FECHAMODIFICADO';

    const DELETED_AT = 'MENU_FECHAELIMINADO';

    public $fillable = [
        'MENU_LABEL',
        'MENU_URL',
        'MENU_ICON',
        'MENU_PARENT',
        'MENU_ORDER',
        'MENU_POSITION',
        'MENU_ENABLED',
        'PERM_ID',
    ];

    public static function rules()
    {
        $rules = [
            'MENU_LABEL' => ['required', 'max:25'],
            'MENU_URL' => ['max:300', 'nullable'],
            'MENU_ICON' => ['string', 'max:300', 'nullable'],
            'MENU_ORDER' => ['numeric'],
        ];

        return $rules;
    }

    public static function getChildren($menuRaw, $menuOptRaw)
    {
        $menuOptWithChild = [];
        foreach ($menuRaw as $i => $menuOptRawChild) {
            if ($menuOptRaw['MENU_ID'] == $menuOptRawChild['MENU_PARENT']
            ) {
                $grandchild = ['submenu' => static::getChildren($menuRaw, $menuOptRawChild)];
                $merge = array_merge($menuOptRawChild, $grandchild);

                if ($merge['submenu'] != null || $merge['MENU_URL'] != null) {
                    $menuOptWithChild[] = $merge;
                }
            }
        }

        return $menuOptWithChild;
    }

    public static function optionsMenu($showAll = false, $position = 'LEFT')
    {
        $arrMenu = (new Menu);
        if (! $showAll) {
            $arrMenu = $arrMenu->where('MENU_ENABLED', true);
        }
        $arrMenu = $arrMenu->with('permission')
            ->where('MENU_POSITION', $position)
            ->orderby('MENU_PARENT')
            ->orderby('MENU_ORDER')
            ->orderby('MENU_LABEL')
            ->select(['MENU_ID',
                'MENU_LABEL',
                'MENU_URL',
                'MENU_ICON',
                'MENU_PARENT',
                'MENU_ORDER',
                'MENU_POSITION',
                'MENU_ENABLED',
                'PERM_ID',
            ])->get()->toArray();

        if (! $showAll) {
            $arrMenu = array_filter($arrMenu, function ($menu) {
                if (isset($menu['permission'])) {
                    return \Auth::user()->can($menu['permission']['name']);
                }

                return true;
            });
        }

        return $arrMenu;
    }

    public static function menus($showAll = false, $position = 'LEFT')
    {
        $menuRaw = static::optionsMenu($showAll, $position);

        $menuAll = [];
        foreach ($menuRaw as $menuOptRaw) {
            $childrens = static::getChildren($menuRaw, $menuOptRaw);
            $menuOpt = [array_merge($menuOptRaw, ['submenu' => $childrens])];

            if (! (count($menuOpt[0]['submenu']) == 0 and $menuOpt[0]['MENU_PARENT'] == 0 and $menuOpt[0]['MENU_URL'] == null) or $showAll) {
                if ($menuOpt[0]['MENU_PARENT'] == 0) {
                    $menuAll = array_merge($menuAll, $menuOpt);
                }
            }
        }

        return $menuAll;
    }

    public function permission()
    {
        $foreingKey = 'PERM_ID';

        return $this->belongsTo(Permission::class, $foreingKey);
    }
}
