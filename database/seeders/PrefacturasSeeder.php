<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Modulos\Facturacion\Backend\Modelos\PrefacturaLote;
use App\Nucleo\Concerns\SeederTrait;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class PrefacturasSeeder extends Seeder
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
        $permFact = $this->createPermissions(Prefactura::class, 'Prefacturación', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];

        // Menus
        $orderMenuLeft = 0;
        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Prefacturación',
            'MENU_ICON' => 'fas fa-receipt',
            'MENU_ORDER' => 10,
        ]);
        $this->createMenu([
            'MENU_LABEL' => 'Lotes',
            'MENU_URL' => 'prefacturacion/lotes',
            'MENU_ICON' => 'fas fa-layer-group',
            'MENU_ORDER' => $orderMenuLeft++,
        ], $menuFather, $permFact);
        $this->createMenu([
            'MENU_LABEL' => 'Prefacturas',
            'MENU_URL' => 'prefacturacion/prefacturas',
            'MENU_ICON' => 'fas fa-receipt',
            'MENU_ORDER' => $orderMenuLeft++,
        ], $menuFather, $permFact);

        // Datos para producción

        // Datos de prueba
        if (config('app.env') != 'production') {
            $this->command->info(' ... Creando Lotes y Prefacturas...');
            $initDate = Carbon::today()->subMonths(6);
            $lotes = [
                [
                    'PFLO_FECHADESDE' => $initDate = $initDate->clone()->startOfMonth(),
                    'PFLO_FECHAHASTA' => $initDate = $initDate->clone()->endOfMonth(),
                ], [
                    'PFLO_FECHADESDE' => $initDate = $initDate->clone()->addDays(1)->startOfMonth(),
                    'PFLO_FECHAHASTA' => $initDate = $initDate->clone()->endOfMonth(),
                ], [
                    'PFLO_FECHADESDE' => $initDate = $initDate->clone()->addDays(1)->startOfMonth(),
                    'PFLO_FECHAHASTA' => $initDate = $initDate->clone()->endOfMonth(),
                ],
            ];
            foreach ($lotes as $lt) {
                try {
                    $lote = PrefacturaLote::create($lt + ['PFLO_CREADOPOR' => 'seeder']);

                    $req = [
                        'PFLO_FECHADESDE' => $lote->PFLO_FECHADESDE,
                        'PFLO_FECHAHASTA' => $lote->PFLO_FECHAHASTA,
                        'clientes' => [1, 2],
                    ];

                    $apuntamientos = Apuntamiento::join('ORDENESRECURSOS as orre', 'orre.ORRE_ID', 'APUNTAMIENTOS.ORRE_ID')
                        ->join('ORDENESSERVICIOS as orse', 'orse.ORSE_ID', 'orre.ORSE_ID')
                        ->join('CLIENTES as c', 'c.CLIE_ID', 'orse.CLIE_ID')
                        ->leftJoin('CLIENTESCONTRATOS as cc', 'cc.CLCO_ID', 'orse.CLCO_ID')
                        ->whereBetween('APUN_FECHA', [$req['PFLO_FECHADESDE'], $req['PFLO_FECHAHASTA']])
                        ->whereIn('c.CLIE_ID', $req['clientes'])
                        ->whereNull('PFLO_ID')
                        ->select([
                            'c.CLIE_ID',
                            'c.CLIE_NOMBRECOMERCIAL as cliente',
                            'cc.CLCO_ID',
                            'cc.CLCO_CODIGO as contrato',
                            \DB::raw('count(*) as count'),
                            \DB::raw('sum("APUN_VALORVENTA") as total'),
                        ])
                        ->groupBy([
                            'c.CLIE_ID',
                            'cliente',
                            'cc.CLCO_ID',
                            'contrato',
                        ])
                        ->havingRaw('sum("APUN_VALORVENTA") > 0')
                        ->get();

                    foreach ($apuntamientos as $apunt) {
                        try {
                            Prefactura::create([
                                'PFLO_ID' => $lote->PFLO_ID,
                                'CLIE_ID' => $apunt->CLIE_ID,
                                'CLCO_ID' => $apunt->CLCO_ID,
                                'PRFA_CREADOPOR' => 'seeder',
                            ]);
                        } catch (\Exception $e) {
                            $this->command->warn(' ...'.$e->getMessage());
                        }
                    }

                } catch (\Exception $e) {
                    $this->command->error(' ...'.$e->getMessage());
                }
            }

            // Simular un usuario autenticado y generar una prefactura
            $user = User::find(1);
            Auth::login($user);

            $prefact = Prefactura::with('lote')->findOrFail(1);
            $lote = $prefact->lote;

            $fecha = now();
            $milisegundos = intval($fecha->micro / 1000);
            $fecha = $fecha->format('ymdHis').sprintf('%03d', $milisegundos);
            $cod = 'PF'.$fecha;

            try {
                $prefact->update([
                    'PRFA_FECHAPREFACTURADO' => now(),
                    'PRFA_CODIGO' => $cod,
                ]);
            } catch (\Exception $e) {
                $this->command->warn(' ...'.$e->getMessage());
            }

            // Cerrar la sesión simulada
            Auth::logout();
        }
    }
}
