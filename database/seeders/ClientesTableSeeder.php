<?php

namespace Database\Seeders;

use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class ClientesTableSeeder extends Seeder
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
        $permCliente = $this->createPermissions(Cliente::class, 'clientes', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permContrato = $this->createPermissions(ClienteContrato::class, 'Contratos Clientes', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];

        // Menus
        $menuFather = $this->findMenu('Organizacionales');

        $orderItem = 1;
        $this->createMenu([
            'MENU_LABEL' => 'Clientes',
            'MENU_URL' => 'cnfg-organizacionales/clientes',
            'MENU_ICON' => 'fas fa-users',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $permCliente);
        $this->createMenu([
            'MENU_LABEL' => 'Contratos Clientes',
            'MENU_URL' => 'cnfg-organizacionales/clientescontratos',
            'MENU_ICON' => 'fas fa-file-contract',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $permContrato);

        // //Datos de prueba
        if (config('app.env') != 'production') {
            $clientes = [
                [
                    'CLIE_NIT' => '123456789',
                    'CLIE_RAZONSOCIAL' => 'EMPRESA ABC S.A.',
                    'CLIE_NOMBRECOMERCIAL' => 'ABC COMERCIAL',
                    'CLIE_NOMBRECLAVE' => 'ABC',
                    'CLIE_COLOR' => '#FF5733',
                    'CIUD_DOMICILIO' => 101,
                    'CLIE_DIRECCION' => 'Calle 123 #45-67',
                    'CLIE_TELEFONO' => '5551234',
                    'CLIE_FAX' => '5559876',
                    'CLIE_CORREOFACTURA' => 'diego.cortes@dihekesoftware.com',
                    'CLIE_CORREONOTIFICACIONES' => 'diego.cortes@dihekesoftware.com',
                    'CLIE_CORREOCOPIA' => 'copia@abc.com',
                    'CLIE_NOMBREREPRESENTANTE' => 'Juan Pérez',
                    'CLIE_CEDULAREPRESENTANTE' => '1234567890',
                    'CIUD_CEDULAREPRESENTANTE' => 102,
                    'CLIE_PAGINA' => 'www.abc.com',
                    'CLIE_OBSERVACIONES' => 'Cliente importante',
                ],
                [
                    'CLIE_NIT' => '987654321',
                    'CLIE_RAZONSOCIAL' => 'XYZ SOLUCIONES S.A.S.',
                    'CLIE_NOMBRECOMERCIAL' => 'XYZ',
                    'CLIE_NOMBRECLAVE' => 'XYZ',
                    'CLIE_COLOR' => '#3375FF',
                    'CIUD_DOMICILIO' => 103,
                    'CLIE_DIRECCION' => 'Carrera 7 #12-34',
                    'CLIE_TELEFONO' => '5554321',
                    'CLIE_FAX' => null,
                    'CLIE_CORREOFACTURA' => 'diegoarmandocortes@outlook.com',
                    'CLIE_CORREONOTIFICACIONES' => 'diegoarmandocortes@outlook.com',
                    'CLIE_CORREOCOPIA' => null,
                    'CLIE_NOMBREREPRESENTANTE' => 'Ana Gómez',
                    'CLIE_CEDULAREPRESENTANTE' => '9876543210',
                    'CIUD_CEDULAREPRESENTANTE' => 104,
                    'CLIE_PAGINA' => 'www.xyz.com',
                    'CLIE_OBSERVACIONES' => 'Proveedor eventual',
                ],
                [
                    'CLIE_NIT' => '543210987',
                    'CLIE_RAZONSOCIAL' => 'TECNOLOGÍAS LM S.A.',
                    'CLIE_NOMBRECOMERCIAL' => 'TECNO LM',
                    'CLIE_NOMBRECLAVE' => 'TECNO',
                    'CLIE_COLOR' => '#33FF77',
                    'CIUD_DOMICILIO' => 105,
                    'CLIE_DIRECCION' => 'Avenida 123 #45-67',
                    'CLIE_TELEFONO' => '5555678',
                    'CLIE_FAX' => null,
                    'CLIE_CORREOFACTURA' => 'facturacion@tecnolm.com',
                    'CLIE_CORREONOTIFICACIONES' => 'notificaciones@tecnolm.com',
                    'CLIE_CORREOCOPIA' => null,
                    'CLIE_NOMBREREPRESENTANTE' => 'Carlos Ramírez',
                    'CLIE_CEDULAREPRESENTANTE' => '5432109876',
                    'CIUD_CEDULAREPRESENTANTE' => 106,
                    'CLIE_PAGINA' => 'www.tecnolm.com',
                    'CLIE_OBSERVACIONES' => 'Provee tecnología avanzada',
                ],
                [
                    'CLIE_NIT' => '111222333',
                    'CLIE_RAZONSOCIAL' => 'CONSTRUCTORA XYZ S.A.',
                    'CLIE_NOMBRECOMERCIAL' => 'CONSTRU XYZ',
                    'CLIE_NOMBRECLAVE' => 'CONSTXYZ',
                    'CLIE_COLOR' => '#FF77AA',
                    'CIUD_DOMICILIO' => 107,
                    'CLIE_DIRECCION' => 'Calle 88 #10-20',
                    'CLIE_TELEFONO' => '5556789',
                    'CLIE_FAX' => '5551235',
                    'CLIE_CORREOFACTURA' => 'factura@constructxyz.com',
                    'CLIE_CORREONOTIFICACIONES' => 'notifica@constructxyz.com',
                    'CLIE_CORREOCOPIA' => 'copia@constructxyz.com',
                    'CLIE_NOMBREREPRESENTANTE' => 'Luis Torres',
                    'CLIE_CEDULAREPRESENTANTE' => '1112223330',
                    'CIUD_CEDULAREPRESENTANTE' => 108,
                    'CLIE_PAGINA' => 'www.constructxyz.com',
                    'CLIE_OBSERVACIONES' => 'Proveedor de servicios de construcción',
                ],
                [
                    'CLIE_NIT' => '999888777',
                    'CLIE_RAZONSOCIAL' => 'ALIMENTOS FRESCOS S.A.',
                    'CLIE_NOMBRECOMERCIAL' => 'ALIFRES',
                    'CLIE_NOMBRECLAVE' => 'ALFR',
                    'CLIE_COLOR' => '#77FF99',
                    'CIUD_DOMICILIO' => 109,
                    'CLIE_DIRECCION' => 'Carrera 11 #22-33',
                    'CLIE_TELEFONO' => '5559876',
                    'CLIE_FAX' => null,
                    'CLIE_CORREOFACTURA' => 'facturas@alifres.com',
                    'CLIE_CORREONOTIFICACIONES' => 'notifica@alifres.com',
                    'CLIE_CORREOCOPIA' => 'copias@alifres.com',
                    'CLIE_NOMBREREPRESENTANTE' => 'Marta López',
                    'CLIE_CEDULAREPRESENTANTE' => '9998887776',
                    'CIUD_CEDULAREPRESENTANTE' => 110,
                    'CLIE_PAGINA' => 'www.alifres.com',
                    'CLIE_OBSERVACIONES' => 'Proveedor de alimentos',
                ],
            ];

            foreach ($clientes as $cl) {
                Cliente::create($cl + ['CLIE_CREADOPOR' => 'admin']);
            }

            ClienteContrato::factory()->count(100)->create();

        }

    }
}
