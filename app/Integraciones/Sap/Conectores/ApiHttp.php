<?php

namespace App\Integraciones\Sap\Conectores;

use App\Integraciones\Sap\ConectorSap;
use App\Integraciones\Sap\SapException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * API propia de la empresa delante de SAP: recibe por POST el mismo documento
 * que el Service Layer (CardCode, DocumentLines…) y responde con el número creado.
 */
class ApiHttp implements ConectorSap
{
    protected array $cfg;

    public function __construct(?array $cfg = null)
    {
        $this->cfg = $cfg ?? config('sap.http');
        if (empty($this->cfg['url'])) {
            throw new SapException('La API de SAP no está configurada (SAP_HTTP_URL y SAP_HTTP_TOKEN).');
        }
    }

    public function nombre(): string
    {
        return 'API de SAP de la empresa';
    }

    protected function cliente(?string $baseDatos): PendingRequest
    {
        $h = Http::acceptJson()->asJson()->timeout(config('sap.timeout', 30))->withOptions(['verify' => config('sap.verificar_ssl', true)]);
        if ($this->cfg['token'] && $this->cfg['cabecera_clave']) {
            $h = $h->withHeaders([$this->cfg['cabecera_clave'] => $this->cfg['token']]);
        } elseif ($this->cfg['token']) {
            $h = $h->withToken($this->cfg['token']);
        }

        return $baseDatos ? $h->withHeaders(['X-Company-DB' => $baseDatos]) : $h;
    }

    public function probar(?string $baseDatos = null): string
    {
        try {
            $r = $this->cliente($baseDatos)->get($this->cfg['url']);
        } catch (ConnectionException $e) {
            throw new SapException('No se pudo conectar con la API: '.$e->getMessage(), true);
        }
        if ($r->status() === 401 || $r->status() === 403) {
            throw new SapException('La API rechazó la credencial ('.$r->status().').');
        }

        return 'La API responde ('.$r->status().').';
    }

    public function buscarSocio(string $nit, ?string $baseDatos = null): ?string
    {
        return null;
    }

    public function crearOrdenCompra(array $documento, ?string $baseDatos = null): array
    {
        try {
            $r = $this->cliente($baseDatos)->withHeaders(['Idempotency-Key' => $documento['NumAtCard'] ?? ''])->post($this->cfg['url'], $documento);
        } catch (ConnectionException $e) {
            throw new SapException('No se pudo conectar con la API: '.$e->getMessage(), true);
        }
        if (! $r->successful()) {
            throw new SapException('La API respondió '.$r->status().': '.mb_substr($r->body(), 0, 300), $r->serverError() || $r->status() === 429, $r->body());
        }

        $j = (array) $r->json();
        if (! empty($j['error']) || in_array(strtolower((string) ($j['status'] ?? '')), ['error', 'failed', 'rejected'], true)) {
            throw new SapException('La API rechazó la orden: '.($j['mensaje'] ?? $j['message'] ?? json_encode($j)), false, $r->body());
        }
        $doc = data_get($j, $this->cfg['respuesta_docnum']) ?? $j['documento'] ?? $j['doc'] ?? $j['numero_documento'] ?? null;

        return ['docentry' => data_get($j, $this->cfg['respuesta_docentry']) ?? $doc, 'docnum' => $doc, 'respuesta' => $j];
    }
}
