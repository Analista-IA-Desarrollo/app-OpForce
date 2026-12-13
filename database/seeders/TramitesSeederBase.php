<?php

namespace Database\Seeders;

use App\Modulos\Tramites\Backend\Modelos\TramiteAutorizador;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class TramitesSeederBase extends Seeder
{
    use SeederTrait;

    public $tramite = null;

    public $fases = null;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $fases = $this->fases;
        $tramite = $this->tramite;

        $ordenFase = 1;
        foreach ($fases as $fase) {
            $attr = [
                'TRAM_ID' => $tramite->TRAM_ID,
                'TRFA_ORDEN' => $ordenFase++,
                'TRFA_CREADOPOR' => 'admin',
            ];

            if (isset($fase['FAPR_ID'])) {
                $prereq = TramiteFase::where('TRAM_ID', $tramite->TRAM_ID)
                    ->where('TRFA_NOMBRE', $fase['FAPR_ID'])
                    ->first();
                $fase['FAPR_ID'] = isset($prereq) ? $prereq->getKey() : null;
            }

            $values = Arr::except($fase, ['campos', 'autorizador']) + $attr;
            $faseModel = TramiteFase::create($values);

            if (isset($fase['campos'])) {
                $this->crearCampos($faseModel, $fase['campos']);
            }
            if (isset($fase['autorizador'])) {
                $this->crearAutorizador($faseModel, $fase['autorizador']);
            }
        }

    }

    protected function crearCampos($fase, $campos)
    {
        $ordenCampo = 1;
        foreach ($campos as $input) {
            $attr = [
                'TRFA_ID' => $fase->getKey(),
                'TRCA_ORDER' => $ordenCampo++,
                'TRCA_CREADOPOR' => 'admin',
            ];
            $campo = TramiteCampo::create($input + $attr);
        }
    }

    protected function crearAutorizador($fase, $autorizador)
    {
        $attr = [
            'TRFA_ID' => $fase->getKey(),
            'TRAU_CREADOPOR' => 'admin',
        ];

        TramiteAutorizador::create($autorizador + $attr);
    }
}
