<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Ejemplo de integración de facturafacil (Laravel) con el microservicio
 * facturaelectronica-cr (Node). Copiar a app/Services y ajustar.
 *
 * Requiere que el microservicio esté corriendo:
 *   cd facturaelectronica-cr && npm start
 */
class CostaRicaInvoiceService
{
    private string $baseUrl;
    private ?string $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.cr_invoice.url', 'http://127.0.0.1:9200'), '/');
        $this->apiKey = config('services.cr_invoice.key');
    }

    private function client()
    {
        $http = Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->timeout(45);

        if ($this->apiKey) {
            $http = $http->withHeaders(['x-api-key' => $this->apiKey]);
        }

        return $http;
    }

    /** Genera la clave de 50 dígitos y el consecutivo de 20. */
    public function generarClave(array $datos): array
    {
        $resp = $this->client()->post('/clave', $datos);

        if ($resp->failed()) {
            throw new \RuntimeException('No se pudo generar la clave: ' . ($resp->json('error') ?? $resp->body()));
        }

        return $resp->json();
    }

    /** Genera clave/consecutivo si faltan (los endpoints los exigen). */
    private function asegurarClave(array &$comprobante): void
    {
        if (!empty($comprobante['clave']) && !empty($comprobante['consecutivo'])) {
            return;
        }

        $res = $this->generarClave([
            'fechaEmision' => $comprobante['fechaEmision'] ?? now()->toIso8601String(),
            'cedulaEmisor' => $comprobante['emisor']['identificacion']['numero'] ?? null,
            'tipoDocumento' => $comprobante['tipo'] ?? 'factura',
            'secuencia' => random_int(1, 9999999999),
        ]);

        $comprobante['clave'] = $res['clave'];
        $comprobante['consecutivo'] = $res['consecutivo'];
    }

    /** Construye y firma el XML sin enviarlo (útil para previsualizar/guardar). */
    public function preparar(array $comprobante): array
    {
        $this->asegurarClave($comprobante);

        $resp = $this->client()->post('/comprobante/firmar', [
            'comprobante' => $comprobante,
        ]);

        if ($resp->failed()) {
            throw new \RuntimeException('No se pudo firmar el comprobante: ' . ($resp->json('error') ?? $resp->body()));
        }

        return $resp->json();
    }

    /** Construye, firma y envía el comprobante a Hacienda. */
    public function enviar(array $comprobante): array
    {
        $this->asegurarClave($comprobante);

        $resp = $this->client()->post('/comprobante/enviar', [
            'comprobante' => $comprobante,
        ]);

        return $resp->json();
    }

    /** Consulta el estado de un comprobante por su clave. */
    public function consultarEstado(string $clave): array
    {
        $resp = $this->client()->post('/comprobante/estado', ['clave' => $clave]);

        if ($resp->failed()) {
            Log::warning('Consulta de estado a Hacienda falló', ['clave' => $clave, 'body' => $resp->body()]);
        }

        return $resp->json();
    }
}
