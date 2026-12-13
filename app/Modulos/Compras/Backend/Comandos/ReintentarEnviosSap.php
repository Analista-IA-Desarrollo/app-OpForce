<?php

namespace App\Modulos\Compras\Backend\Comandos;

use App\Modulos\Compras\Backend\Modelos\EnvioSap;
use App\Modulos\Compras\Backend\Servicios\EnviosSapServicio;
use Illuminate\Console\Command;

/** Reintenta los envíos a SAP con error o que quedaron a medias. Se puede programar cada hora. */
class ReintentarEnviosSap extends Command
{
    protected $signature = 'compras:sap-reintentar {--max=50 : Máximo de órdenes por corrida}';

    protected $description = 'Reintenta los envíos de órdenes de compra a SAP que quedaron con error';

    public function handle(): int
    {
        $envios = EnvioSap::query()
            ->where(fn ($q) => $q->where('SAPE_ESTADO', 'error')->orWhere(fn ($w) => $w->whereIn('SAPE_ESTADO', ['pendiente', 'enviando'])->where('SAPE_FECHAMODIFICADO', '<', now()->subMinutes(30))))
            ->where('SAPE_INTENTOS', '<', 10)->orderBy('SAPE_FECHAMODIFICADO')->limit((int) $this->option('max'))->get();
        foreach ($envios as $e) {
            $r = EnviosSapServicio::enviar($e);
            $this->line(($r->SAPE_ESTADO === 'enviado' ? '✔ ' : '✘ ').$r->orden?->codigo.' '.($r->SAPE_ERROR ?? 'SAP '.$r->SAPE_DOCNUM));
        }
        $this->info($envios->count().' envíos revisados.');

        return self::SUCCESS;
    }
}
