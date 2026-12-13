<?php

namespace Database\Seeders;

use App\Nucleo\Backend\Modelos\Proveedor;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class ProveedoresTableSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        // Permisos
        $permProveedor = $this->createPermissions(Proveedor::class, 'proveedores', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];

        // Menus
        $menuFather = $this->findMenu('Organizacionales');

        $orderItem = 1;
        $this->createMenu([
            'MENU_LABEL' => 'Proveedores',
            'MENU_URL' => 'cnfg-organizacionales/proveedores',
            'MENU_ICON' => 'fas fa-user-friends',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $permProveedor);

        // //Datos de prueba
        if (config('app.env') != 'production') {
            $proveedores = [
                [
                    'PROV_NIT' => '123456789',
                    'PROV_RAZONSOCIAL' => 'EMPRESA ABC S.A.',
                    'PROV_NOMBRECOMERCIAL' => 'ABC COMERCIAL',
                    'PROV_NOMBRECLAVE' => 'ABC',
                    'PROV_COLOR' => '#FF5733',
                    'CIUD_DOMICILIO' => 101,
                    'PROV_DIRECCION' => 'Calle 123 #45-67',
                    'PROV_TELEFONO' => '5551234',
                    'PROV_FAX' => '5559876',
                    'PROV_CORREOFACTURA' => 'facturas@abc.com',
                    'PROV_CORREONOTIFICACIONES' => 'notificaciones@abc.com',
                    'PROV_CORREOCOPIA' => 'copia@abc.com',
                    'PROV_PAGINA' => 'www.abc.com',
                    'PROV_OBSERVACIONES' => 'Proveedor importante',
                ],
                [
                    'PROV_NIT' => '987654321',
                    'PROV_RAZONSOCIAL' => 'XYZ SOLUCIONES S.A.S.',
                    'PROV_NOMBRECOMERCIAL' => 'XYZ',
                    'PROV_NOMBRECLAVE' => 'XYZ',
                    'PROV_COLOR' => '#3375FF',
                    'CIUD_DOMICILIO' => 103,
                    'PROV_DIRECCION' => 'Carrera 7 #12-34',
                    'PROV_TELEFONO' => '5554321',
                    'PROV_FAX' => null,
                    'PROV_CORREOFACTURA' => 'facturas@xyz.com',
                    'PROV_CORREONOTIFICACIONES' => 'notificaciones@xyz.com',
                    'PROV_CORREOCOPIA' => null,
                    'PROV_PAGINA' => 'www.xyz.com',
                    'PROV_OBSERVACIONES' => 'Proveedor eventual',
                ],
                [
                    'PROV_NIT' => '543210987',
                    'PROV_RAZONSOCIAL' => 'TECNOLOGÍAS LM S.A.',
                    'PROV_NOMBRECOMERCIAL' => 'TECNO LM',
                    'PROV_NOMBRECLAVE' => 'TECNO',
                    'PROV_COLOR' => '#33FF77',
                    'CIUD_DOMICILIO' => 105,
                    'PROV_DIRECCION' => 'Avenida 123 #45-67',
                    'PROV_TELEFONO' => '5555678',
                    'PROV_FAX' => null,
                    'PROV_CORREOFACTURA' => 'facturacion@tecnolm.com',
                    'PROV_CORREONOTIFICACIONES' => 'notificaciones@tecnolm.com',
                    'PROV_CORREOCOPIA' => null,
                    'PROV_PAGINA' => 'www.tecnolm.com',
                    'PROV_OBSERVACIONES' => 'Provee tecnología avanzada',
                ],
                [
                    'PROV_NIT' => '111222333',
                    'PROV_RAZONSOCIAL' => 'CONSTRUCTORA XYZ S.A.',
                    'PROV_NOMBRECOMERCIAL' => 'CONSTRU XYZ',
                    'PROV_NOMBRECLAVE' => 'CONSTXYZ',
                    'PROV_COLOR' => '#FF77AA',
                    'CIUD_DOMICILIO' => 107,
                    'PROV_DIRECCION' => 'Calle 88 #10-20',
                    'PROV_TELEFONO' => '5556789',
                    'PROV_FAX' => '5551235',
                    'PROV_CORREOFACTURA' => 'factura@constructxyz.com',
                    'PROV_CORREONOTIFICACIONES' => 'notifica@constructxyz.com',
                    'PROV_CORREOCOPIA' => 'copia@constructxyz.com',
                    'PROV_PAGINA' => 'www.constructxyz.com',
                    'PROV_OBSERVACIONES' => 'Proveedor de servicios de construcción',
                ],
                [
                    'PROV_NIT' => '999888777',
                    'PROV_RAZONSOCIAL' => 'ALIMENTOS FRESCOS S.A.',
                    'PROV_NOMBRECOMERCIAL' => 'ALIFRES',
                    'PROV_NOMBRECLAVE' => 'ALFR',
                    'PROV_COLOR' => '#77FF99',
                    'CIUD_DOMICILIO' => 109,
                    'PROV_DIRECCION' => 'Carrera 11 #22-33',
                    'PROV_TELEFONO' => '5559876',
                    'PROV_FAX' => null,
                    'PROV_CORREOFACTURA' => 'facturas@alifres.com',
                    'PROV_CORREONOTIFICACIONES' => 'notifica@alifres.com',
                    'PROV_CORREOCOPIA' => 'copias@alifres.com',
                    'PROV_PAGINA' => 'www.alifres.com',
                    'PROV_OBSERVACIONES' => 'Proveedor de alimentos',
                ],
            ];

            foreach ($proveedores as $cl) {
                Proveedor::create($cl + ['PROV_CREADOPOR' => 'admin']);
            }

        }

    }
}
