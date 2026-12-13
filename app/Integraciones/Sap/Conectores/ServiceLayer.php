<?php

namespace App\Integraciones\Sap\Conectores;

use App\Integraciones\Sap\ConectorSap;
use App\Integraciones\Sap\SapException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * SAP Business One Service Layer (OData v3, /b1s/v1).
 * Inicia sesión (B1SESSION), la guarda 25 minutos en caché y la renueva si SAP responde 401.
 */
class ServiceLayer implements ConectorSap
{
    protected array $cfg;

    public function __construct(?array $cfg = null)
    {
        $this->cfg = $cfg ?? config('sap.service_layer');
        if (empty($this->cfg['url']) || empty($this->cfg['usuario'])) {
            throw new SapException('SAP Service Layer no está configurado (SAP_SL_URL, SAP_SL_USUARIO, SAP_SL_CLAVE, SAP_SL_COMPANY_DB).');
        }
    }

    public function nombre(): string
    {
        return 'SAP Business One · Service Layer';
    }

    public function probar(?string $baseDatos = null): string
    {
        $r = $this->llamar('get', 'CompanyService_GetCompanyInfo', [], $baseDatos, 'post');
        $info = $r->json();

        return 'Conectado a '.($info['CompanyName'] ?? $this->base($baseDatos)).'.';
    }

    public function buscarSocio(string $nit, ?string $baseDatos = null): ?string
    {
        $nit = preg_replace('/[^0-9A-Za-z-]/', '', $nit);
        if ($nit === '') {
            return null;
        }
        $base = explode('-', $nit)[0];
        $filtro = sprintf("CardType eq 'cSupplier' and (FederalTaxID eq '%s' or startswith(FederalTaxID,'%s'))", $nit, $base);
        $r = $this->llamar('get', 'BusinessPartners?'.http_build_query(['$select' => 'CardCode,FederalTaxID', '$filter' => $filtro, '$top' => 1]), [], $baseDatos);

        return $r->json('value.0.CardCode');
    }

    public function crearOrdenCompra(array $documento, ?string $baseDatos = null): array
    {
        // Idempotencia: si un intento anterior sí llegó a SAP (p. ej. se cortó la red), no se duplica.
        if (! empty($documento['NumAtCard'])) {
            // Auditoría 2026-12: en OData la comilla se escapa doblándola (''), no con barra invertida.
            $od = fn ($v) => str_replace("'", "''", (string) $v);
            $filtro = sprintf("NumAtCard eq '%s' and CardCode eq '%s' and Cancelled eq 'tNO'", $od($documento['NumAtCard']), $od($documento['CardCode'] ?? ''));
            $existe = $this->llamar('get', 'PurchaseOrders?'.http_build_query(['$select' => 'DocEntry,DocNum', '$filter' => $filtro, '$top' => 1]), [], $baseDatos)->json('value.0');
            if ($existe) {
                return ['docentry' => $existe['DocEntry'], 'docnum' => $existe['DocNum'], 'respuesta' => ['existente' => true] + $existe];
            }
        }
        $r = $this->llamar('post', 'PurchaseOrders', $documento, $baseDatos);

        return ['docentry' => $r->json('DocEntry'), 'docnum' => $r->json('DocNum'), 'respuesta' => array_intersect_key((array) $r->json(), array_flip(['DocEntry', 'DocNum', 'DocTotal', 'DocDate', 'CardCode']))];
    }

    protected function base(?string $baseDatos): string
    {
        return $baseDatos ?: (string) $this->cfg['company_db'];
    }

    protected function cliente(): PendingRequest
    {
        return Http::baseUrl($this->cfg['url'])->acceptJson()->asJson()
            ->timeout(config('sap.timeout', 30))->withOptions(['verify' => config('sap.verificar_ssl', true)]);
    }

    protected function sesion(string $base, bool $nueva = false): array
    {
        $clave = 'sap-sl-sesion:'.md5($this->cfg['url'].'|'.$base.'|'.$this->cfg['usuario']);
        if ($nueva) {
            Cache::forget($clave);
        }

        return Cache::remember($clave, now()->addMinutes(25), function () use ($base) {
            try {
                $r = $this->cliente()->post('Login', ['CompanyDB' => $base, 'UserName' => $this->cfg['usuario'], 'Password' => $this->cfg['clave']]);
            } catch (ConnectionException $e) {
                throw new SapException('No se pudo conectar con SAP: '.$e->getMessage(), true);
            }
            if (! $r->successful()) {
                throw new SapException('SAP rechazó el inicio de sesión: '.$this->mensaje($r), false, $r->body());
            }
            $cookies = collect($r->cookies()->toArray())->mapWithKeys(fn ($c) => [$c['Name'] => $c['Value']])->only(['B1SESSION', 'ROUTEID'])->all();

            return $cookies ?: ['B1SESSION' => $r->json('SessionId')];
        });
    }

    protected function llamar(string $metodo, string $ruta, array $datos = [], ?string $baseDatos = null, ?string $verbo = null): Response
    {
        $base = $this->base($baseDatos);
        $verbo ??= $metodo;
        foreach ([false, true] as $renovar) {
            $cookies = $this->sesion($base, $renovar);
            $dominio = parse_url($this->cfg['url'], PHP_URL_HOST);
            try {
                $r = $this->cliente()->withCookies($cookies, $dominio)->{$verbo}($ruta, $verbo === 'get' ? null : $datos);
            } catch (ConnectionException $e) {
                throw new SapException('No se pudo conectar con SAP: '.$e->getMessage(), true);
            }
            if ($r->status() !== 401) {
                break;
            }
        }
        if (! $r->successful()) {
            throw new SapException('SAP respondió '.$r->status().': '.$this->mensaje($r), $r->serverError(), $r->body());
        }

        return $r;
    }

    protected function mensaje(Response $r): string
    {
        return (string) ($r->json('error.message.value') ?? $r->json('error.message') ?? mb_substr($r->body(), 0, 300));
    }
}
