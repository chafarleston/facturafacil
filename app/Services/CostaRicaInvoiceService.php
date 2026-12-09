<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Puente entre facturafacil (Laravel) y el microservicio Node de facturación
 * electrónica de Costa Rica (Hacienda v4.4).
 *
 * El microservicio es quien posee el certificado .p12 y las credenciales de
 * Hacienda (configuradas en facturaelectronica-cr/.env). Laravel solo le envía
 * el comprobante en JSON y recibe XML firmado/estados.
 */
class CostaRicaInvoiceService
{
    private function cfg(string $key, $default = null)
    {
        return config('services.cr_invoice.' . $key, $default);
    }

    private function client()
    {
        $http = Http::baseUrl(rtrim((string) $this->cfg('url', 'http://127.0.0.1:9200'), '/'))
            ->acceptJson()
            ->timeout((int) $this->cfg('timeout', 45));

        if ($key = $this->cfg('key')) {
            $http = $http->withHeaders(['x-api-key' => $key]);
        }

        return $http;
    }

    private function post(string $path, array $payload): array
    {
        $response = $this->client()->post($path, $payload);
        $data = $response->json();

        if ($response->failed()) {
            $error = is_array($data) ? ($data['error'] ?? json_encode($data, JSON_UNESCAPED_UNICODE)) : $response->body();
            throw new RuntimeException("Microservicio CR ({$path}): {$error}");
        }

        return is_array($data) ? $data : ['ok' => false, 'raw' => $response->body()];
    }

    public function generarClave(array $datos): array
    {
        return $this->post('/clave', $datos);
    }

    public function preparar(array $comprobante): array
    {
        $comprobante = $this->asegurarClave($comprobante);

        return $this->post('/comprobante/firmar', ['comprobante' => $comprobante, 'validar' => true]);
    }

    public function emitir(array $comprobante): array
    {
        $comprobante = $this->asegurarClave($comprobante);

        return $this->post('/comprobante/enviar', ['comprobante' => $comprobante, 'validar' => true]);
    }

    /**
     * Genera clave y consecutivo si el comprobante aún no los trae.
     */
    private function asegurarClave(array $comprobante): array
    {
        if (!empty($comprobante['clave']) && !empty($comprobante['consecutivo'])) {
            return $comprobante;
        }

        $res = $this->generarClave([
            'fechaEmision' => $comprobante['fechaEmision'] ?? now()->toIso8601String(),
            'cedulaEmisor' => $comprobante['emisor']['identificacion']['numero'] ?? $this->cfg('cedula'),
            'tipoDocumento' => $comprobante['tipo'] ?? 'factura',
            'sucursal' => $this->cfg('sucursal', '001'),
            'terminal' => $this->cfg('terminal', '00001'),
            'secuencia' => $comprobante['secuencia'] ?? random_int(1, 9999999999),
            'consecutivo' => $comprobante['consecutivo'] ?? null,
        ]);

        $comprobante['clave'] = $res['clave'];
        $comprobante['consecutivo'] = $res['consecutivo'];

        return $comprobante;
    }

    public function validar(string $xmlFirmado, string $tipo): array
    {
        return $this->post('/comprobante/validar', ['xmlFirmado' => $xmlFirmado, 'tipo' => $tipo]);
    }

    public function estado(string $clave): array
    {
        return $this->post('/comprobante/estado', ['clave' => $clave]);
    }

    /**
     * Construye (mejor esfuerzo) el comprobante CR a partir de una Invoice local.
     * Se puede sobrescribir cualquier campo con $overrides.
     */
    public function comprobanteDesdeInvoice(Invoice $invoice, array $overrides = []): array
    {
        $invoice->loadMissing(['company', 'customer', 'items']);

        $company = $invoice->company ?: Company::getMainCompany();
        if (!$company) {
            throw new RuntimeException('No hay empresa configurada para generar el comprobante CR');
        }

        $tipo = $overrides['tipo'] ?? $this->tipoDesdeInvoice($invoice);
        $cedula = $overrides['emisor']['identificacion']['numero'] ?? $this->cfg('cedula') ?? $company->ruc;
        $actividad = $overrides['codigoActividadEmisor'] ?? $this->cfg('actividad');

        if (!$cedula) {
            throw new RuntimeException('Falta la cédula del emisor (services.cr_invoice.cedula o overrides.emisor)');
        }
        if (!$actividad) {
            throw new RuntimeException('Falta el código de actividad del emisor (services.cr_invoice.actividad)');
        }

        $ubicacion = $overrides['emisor']['ubicacion'] ?? $this->cfg('ubicacion', []);
        if (is_string($ubicacion)) {
            $ubicacion = json_decode($ubicacion, true) ?: [];
        }
        if (is_array($ubicacion) && !isset($ubicacion['otrasSenas']) && isset($ubicacion['otras_senas'])) {
            $ubicacion['otrasSenas'] = $ubicacion['otras_senas'];
        }
        if (empty($ubicacion['otrasSenas'])) {
            throw new RuntimeException('Configure la ubicación del emisor (services.cr_invoice.ubicacion)');
        }

        $iva = (float) ($overrides['iva_percent'] ?? $this->cfg('iva_percent', 13));
        $lineas = $overrides['lineas'] ?? $this->lineasDesdeInvoice($invoice, $iva, $overrides);

        $receptor = null;
        if ($invoice->customer && $invoice->customer->documento_numero) {
            $receptor = [
                'nombre' => $invoice->customer->nombre ?: 'CLIENTE',
                'identificacion' => [
                    'tipo' => $this->tipoIdentificacionReceptor((string) $invoice->customer->documento_tipo),
                    'numero' => $invoice->customer->documento_numero,
                ],
                'correo' => $invoice->customer->email ?: null,
            ];
        } elseif ($tipo === 'factura' && empty($overrides['receptor'])) {
            throw new RuntimeException('La factura de Costa Rica requiere un cliente/receptor con identificación');
        }

        $comprobante = [
            'tipo' => $tipo,
            'clave' => $overrides['clave'] ?? $invoice->cr_clave ?? null,
            'consecutivo' => $overrides['consecutivo'] ?? $invoice->cr_consecutivo ?? null,
            'fechaEmision' => $overrides['fechaEmision'] ?? $this->fechaEmision($invoice),
            'proveedorSistemas' => $overrides['proveedorSistemas'] ?? $this->cfg('proveedor_sistemas', '3101000000'),
            'codigoActividadEmisor' => $actividad,
            'codigoActividadReceptor' => $overrides['codigoActividadReceptor'] ?? null,
            'condicionVenta' => $overrides['condicionVenta'] ?? '01',
            'condicionVentaOtros' => $overrides['condicionVentaOtros'] ?? null,
            'plazoCredito' => $overrides['plazoCredito'] ?? null,
            'moneda' => $overrides['moneda'] ?? $this->cfg('moneda', 'CRC'),
            'emisor' => [
                'nombre' => $overrides['emisor']['nombre'] ?? $company->razon_social,
                'identificacion' => [
                    'tipo' => $overrides['emisor']['identificacion']['tipo'] ?? $this->tipoIdentificacionEmisor($cedula),
                    'numero' => $cedula,
                ],
                'nombreComercial' => $overrides['emisor']['nombreComercial'] ?? ($company->nombre_comercial ?: null),
                'ubicacion' => $ubicacion,
                'telefono' => $overrides['emisor']['telefono'] ?? $this->telefonoEmisor($company),
                'correo' => $overrides['emisor']['correo'] ?? $company->email ?? $this->cfg('correo'),
            ],
            'receptor' => $overrides['receptor'] ?? $receptor,
            'mediosPago' => $overrides['mediosPago'] ?? [$this->medioPago($invoice)],
            'lineas' => $lineas,
            'otrosCargos' => $overrides['otrosCargos'] ?? null,
            'otros' => $overrides['otros'] ?? null,
            'resumen' => $overrides['resumen'] ?? null,
        ];

        if (!empty($overrides['referencias'])) {
            $comprobante['referencias'] = $overrides['referencias'];
        } elseif (in_array($tipo, ['notaCredito', 'notaDebito'], true)) {
            $comprobante['referencias'] = $this->referenciasNota($invoice);
        }

        return array_merge($comprobante, $overrides['extra'] ?? []);
    }

    /**
     * Emite a Hacienda el comprobante de una Invoice y guarda el resultado en la tabla.
     */
    public function emitirInvoice(Invoice $invoice, array $overrides = []): array
    {
        $comprobante = $this->comprobanteDesdeInvoice($invoice, $overrides);

        if (empty($comprobante['clave'])) {
            $claveRes = $this->generarClave([
                'fechaEmision' => $comprobante['fechaEmision'],
                'cedulaEmisor' => $comprobante['emisor']['identificacion']['numero'],
                'tipoDocumento' => $comprobante['tipo'],
                'sucursal' => $overrides['sucursal'] ?? $this->cfg('sucursal', '001'),
                'terminal' => $overrides['terminal'] ?? $this->cfg('terminal', '00001'),
                'secuencia' => $overrides['secuencia'] ?? $invoice->id,
                'consecutivo' => $comprobante['consecutivo'] ?: null,
            ]);
            $comprobante['clave'] = $claveRes['clave'];
            $comprobante['consecutivo'] = $claveRes['consecutivo'];
        }

        $resultado = $this->emitir($comprobante);
        $this->persistir($invoice, $comprobante, $resultado);

        return $resultado + ['comprobante' => $comprobante];
    }

    public function estadoInvoice(Invoice $invoice): array
    {
        $clave = $invoice->cr_clave;
        if (!$clave) {
            throw new RuntimeException('La factura no tiene clave de Costa Rica registrada');
        }

        $resultado = $this->estado($clave);

        DB::table('invoices')->where('id', $invoice->id)->update([
            'cr_estado' => $this->estadoDesdeRespuesta($resultado),
            'cr_respuesta' => json_encode($resultado, JSON_UNESCAPED_UNICODE),
        ]);

        return $resultado;
    }

    private function persistir(Invoice $invoice, array $comprobante, array $resultado): void
    {
        // Guardar una respuesta compacta para no duplicar el XML/base64 en la BD.
        $respuesta = $resultado;
        unset($respuesta['xmlFirmado'], $respuesta['payload'], $respuesta['comprobante']);

        DB::table('invoices')->where('id', $invoice->id)->update([
            'cr_clave' => $comprobante['clave'] ?? null,
            'cr_consecutivo' => $comprobante['consecutivo'] ?? null,
            'cr_tipo_comprobante' => $comprobante['tipo'] ?? null,
            'cr_estado' => $this->estadoDesdeRespuesta($resultado),
            'cr_respuesta' => json_encode($respuesta, JSON_UNESCAPED_UNICODE),
            'cr_xml_firmado' => $resultado['xmlFirmado'] ?? null,
            'cr_emitido_at' => now(),
        ]);
    }

    private function estadoDesdeRespuesta(array $resultado): string
    {
        $body = $resultado['respuesta']['body'] ?? $resultado['body'] ?? null;
        if (is_array($body)) {
            if (!empty($body['ind_estado'])) {
                return strtoupper((string) $body['ind_estado']);
            }
            if (!empty($body['estado'])) {
                return strtoupper((string) $body['estado']);
            }
        }

        return !empty($resultado['ok']) ? 'RECIBIDO' : 'ERROR';
    }

    private function lineasDesdeInvoice(Invoice $invoice, float $ivaDefault, array $overrides): array
    {
        if ($invoice->items->isEmpty()) {
            throw new RuntimeException('La factura no tiene ítems para enviar a Hacienda');
        }

        $cabysDefault = $overrides['cabys_default'] ?? $this->cfg('cabys_default');
        $lineas = [];

        foreach ($invoice->items as $item) {
            $cantidad = (float) $item->cantidad;
            if ($cantidad <= 0) {
                $cantidad = 1;
            }

            $totalConIgv = (float) (($item->precio_venta ?? 0) > 0
                ? $item->precio_venta
                : ((float) $item->precio_unitario * $cantidad));

            $rate = ((float) ($item->igv_percent ?? $ivaDefault)) / 100;
            $base = round($totalConIgv / (1 + $rate), 5);
            $impuesto = round($totalConIgv - $base, 5);
            $cabys = $this->cabysParaItem($item, $cabysDefault);

            $lineas[] = [
                'codigoCABYS' => $cabys,
                'cantidad' => $cantidad,
                'unidadMedida' => $overrides['unidadMedida'] ?? 'Unid',
                'detalle' => $item->descripcion,
                'precioUnitario' => round($base / $cantidad, 5),
                'montoTotal' => $base,
                'subTotal' => $base,
                'baseImponible' => $base,
                'impuesto' => [
                    'codigo' => '01',
                    'codigoTarifaIVA' => $rate > 0 ? '08' : null,
                    'tarifa' => $rate * 100,
                    'monto' => $impuesto,
                ],
                'impuestoNeto' => $impuesto,
                'montoTotalLinea' => $totalConIgv,
            ];
        }

        return $lineas;
    }

    private function cabysParaItem($item, $cabysDefault): string
    {
        $codigo = preg_replace('/\D/', '', (string) $item->codigo);
        if (strlen((string) $codigo) === 13) {
            return $codigo;
        }

        $default = preg_replace('/\D/', '', (string) $cabysDefault);
        if (strlen((string) $default) === 13) {
            return $default;
        }

        throw new RuntimeException(
            'Falta un código CABYS de 13 dígitos. Configure CR_CABYS_DEFAULT o envíe overrides.cabys_default.'
        );
    }

    private function fechaEmision(Invoice $invoice): string
    {
        $fecha = $invoice->fecha_emision instanceof \DateTimeInterface
            ? $invoice->fecha_emision->format('Y-m-d')
            : (string) $invoice->fecha_emision;
        $hora = $invoice->hora_emision ?: '00:00:00';

        return Carbon::parse(trim($fecha . ' ' . $hora), 'America/Costa_Rica')->toIso8601String();
    }

    private function telefonoEmisor(Company $company): ?array
    {
        $numero = preg_replace('/\D/', '', (string) $company->telefono);
        if (!$numero) {
            return null;
        }

        return ['codigoPais' => '506', 'numero' => $numero];
    }

    private function medioPago(Invoice $invoice): array
    {
        $metodo = strtoupper(trim((string) $invoice->metodo_pago));
        $codigo = '01';

        if (str_contains($metodo, 'TARJETA')) {
            $codigo = '02';
        } elseif (str_contains($metodo, 'CHEQUE')) {
            $codigo = '03';
        } elseif (str_contains($metodo, 'TRANSFER') || str_contains($metodo, 'DEPOSITO')) {
            $codigo = '04';
        } elseif (str_contains($metodo, 'SINPE')) {
            $codigo = '06';
        } elseif (str_contains($metodo, 'YAPE') || str_contains($metodo, 'PLIN') || str_contains($metodo, 'DIGITAL')) {
            $codigo = '07';
        }

        return ['codigo' => $codigo, 'monto' => (float) $invoice->total];
    }

    private function tipoDesdeInvoice(Invoice $invoice): string
    {
        return match ((string) $invoice->tipo_documento) {
            '01' => 'factura',
            '03', 'NV' => 'tiquete',
            '07' => 'notaCredito',
            '08' => 'notaDebito',
            default => 'factura',
        };
    }

    private function tipoDocCr(Invoice $invoice): string
    {
        return match ((string) $invoice->tipo_documento) {
            '01' => '01',
            '03', 'NV' => '04',
            '07' => '03',
            '08' => '02',
            default => '01',
        };
    }

    private function tipoIdentificacionReceptor(string $tipo): string
    {
        // Soporta códigos locales (1=DNI, 6=RUC) y códigos CR (01..06).
        if ($tipo === '6') {
            return '02';
        }
        if ($tipo === '1') {
            return '01';
        }

        $cr = str_pad($tipo, 2, '0', STR_PAD_LEFT);

        return in_array($cr, ['01', '02', '03', '04', '05', '06'], true) ? $cr : '01';
    }

    private function tipoIdentificacionEmisor(string $cedula): string
    {
        $digits = strlen(preg_replace('/\D/', '', $cedula));
        if ($digits === 9) {
            return '01';
        }
        if ($digits === 10) {
            return '02';
        }

        return '03';
    }

    private function referenciasNota(Invoice $invoice): array
    {
        $original = Invoice::where('credit_note_id', $invoice->id)->first();
        $numero = $original?->cr_clave ?: $original?->full_number ?: $invoice->docu_referencia;

        if (!$numero) {
            throw new RuntimeException(
                'La nota requiere referencias al comprobante original. Envíe overrides.referencias.'
            );
        }

        return [[
            'tipoDoc' => $original ? $this->tipoDocCr($original) : '01',
            'numero' => $numero,
            'fechaEmision' => $original ? $this->fechaEmision($original) : $this->fechaEmision($invoice),
            'codigo' => '01',
            'razon' => 'Ajuste o anulación del documento de referencia',
        ]];
    }
}
