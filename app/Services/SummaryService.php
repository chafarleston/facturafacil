<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Invoice as InvoiceModel;
use App\Models\SummaryDocument;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Company\Address;
use Greenter\Model\Sale\Document as GreenterDocument;
use Greenter\XMLSecLibs\Certificate\X509Certificate;
use Greenter\XMLSecLibs\Certificate\X509ContentType;
use Greenter\Ws\Services\SunatEndpoints;
use Illuminate\Support\Facades\Log;

class SummaryService
{
    private $see;

    private function setupSee(Company $company)
    {
        $certField = $company->certificado_path ?? $company->certificate;
        if (!$certField) {
            throw new \Exception('No hay certificado digital configurado.');
        }

        // Try to use PEM file directly (no password needed, OpenSSL 3.0 compatible)
        $pemPath = storage_path('app/certificates/' . $company->ruc . '_certificate.pem');
        if (file_exists($pemPath)) {
            $pemContent = file_get_contents($pemPath);
            $this->see = new \Greenter\See();
            $this->see->setCertificate($pemContent);
        } else {
            $pfxPath = storage_path('app/certificates/' . $certField);
            if (!file_exists($pfxPath)) {
                $pfxPath = storage_path('app/' . $certField);
            }
            if (!file_exists($pfxPath)) {
                throw new \Exception('El archivo del certificado no existe.');
            }

            $password = $company->certificado_password;
            if (!$password) {
                throw new \Exception('No se ha configurado la contraseña del certificado.');
            }

            $pfxContent = file_get_contents($pfxPath);
            $cert = new X509Certificate($pfxContent, $password);
            $pemContent = $cert->export(X509ContentType::PEM);
            $this->see = new \Greenter\See();
            $this->see->setCertificate($pemContent);
        }

        $sunatUser = $company->soapUserForSee();
        $sunatPassword = $company->soap_password ?? $company->certificado_password ?? '';
        $this->see->setClaveSOL($company->ruc, $sunatUser, $sunatPassword);

        if ($company->soap_type_id == 2) {
            $this->see->setService(SunatEndpoints::FE_PRODUCCION);
        } else {
            $this->see->setService(SunatEndpoints::FE_BETA);
        }
    }

    private function buildGreenterCompany(Company $company)
    {
        $greenterCompany = new \Greenter\Model\Company\Company();
        $greenterCompany->setRuc($company->ruc);
        $greenterCompany->setRazonSocial($company->razon_social);
        $greenterCompany->setNombreComercial($company->nombre_comercial ?? $company->razon_social);
        $address = new Address();
        $address->setUbigueo($company->ubigeo ?? '150101');
        $address->setDepartamento($company->departamento ?? 'LIMA');
        $address->setProvincia($company->provincia ?? 'LIMA');
        $address->setDistrito($company->distrito ?? 'LIMA');
        $address->setUrbanizacion('-');
        $address->setDireccion($company->direccion);
        $address->setCodLocal($company->codigoEstablecimientoSunat());
        $greenterCompany->setAddress($address);
        return $greenterCompany;
    }

    private function getNextCorrelativo(Company $company): string
    {
        $lastSummary = SummaryDocument::where('company_id', $company->id)
            ->where('fecha_emision', now()->format('Y-m-d'))
            ->orderBy('id', 'desc')
            ->first();
        $lastNum = 0;
        if ($lastSummary && $lastSummary->correlativo) {
            $parts = explode('-', $lastSummary->correlativo);
            $lastNum = (int)end($parts);
        }
        return str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);
    }

    public function sendDailySummary(bool $includeToday = false): array
    {
        $company = Company::getMainCompany();
        if (!$company) {
            return ['success' => false, 'description' => 'No hay empresa principal configurada'];
        }

        $operator = $includeToday ? '<=' : '<';
        $invoices = InvoiceModel::where('company_id', $company->id)
            ->where('tipo_documento', '03')
            ->where('sunat_estado', 'PENDIENTE')
            ->whereDate('fecha_emision', $operator, now()->format('Y-m-d'))
            ->where(function ($query) {
                $query->dentroDelPlazoEnvio()
                    ->orWhere('sunat_code', InvoiceModel::CODIGO_ERROR_PERFIL);
            })
            ->orderBy('fecha_emision')
            ->get()
            ->groupBy(fn ($i) => $i->fecha_emision);

        if ($invoices->isEmpty()) {
            \App\Services\SunatAlertService::evaluate();

            // No es un error: no hay nada por enviar. Se marca como exitoso para
            // que el scheduler no lo registre como comando fallido.
            return ['success' => true, 'description' => 'No hay boletas pendientes'];
        }

        try {
            $this->setupSee($company);
        } catch (\Exception $e) {
            return ['success' => false, 'description' => $e->getMessage()];
        }

        $enviadas = 0;
        $errores = [];

        foreach ($invoices as $fecha => $group) {
            try {
                $correlativo = $this->getNextCorrelativo($company);
                $details = [];

                foreach ($group as $invoice) {
                    if (in_array($invoice->sunat_estado, ['ACEPTADO', 'ANULADO', 'ENVIADO'])) {
                        continue;
                    }
                    // Reserva: evita que esta boleta sea tomada por otro envío concurrente
                    $invoice->update(['sunat_estado' => 'ENVIADO']);

                    $cd = $this->getClientData($invoice);
                    $detail = new SummaryDetail();
                    $detail->setTipoDoc('03');
                    $detail->setSerieNro($invoice->serie . '-' . str_pad($invoice->numero, 8, '0', STR_PAD_LEFT));
                    $detail->setClienteTipo($cd['tipo_doc']);
                    $detail->setClienteNro($cd['num_doc']);
                    $detail->setEstado('1');
                    $detail->setTotal($invoice->total);
                    $detail->setMtoOperGravadas($invoice->gravado ?? $invoice->subtotal);
                    $detail->setMtoOperInafectas(0);
                    $detail->setMtoOperExoneradas(0);
                    $detail->setMtoOperExportacion(0);
                    $detail->setMtoOperGratuitas(0);
                    $detail->setMtoIGV($invoice->igv);
                    $detail->setPorcentajeIgv($company->getActiveIgvPercent());
                    $details[] = $detail;
                }

                if (empty($details)) {
                    continue;
                }

                $summary = new Summary();
                $summary->setFecGeneracion(new \DateTime($fecha));
                $summary->setFecResumen(new \DateTime());
                $summary->setCorrelativo($correlativo);
                $summary->setMoneda('PEN');
                $summary->setCompany($this->buildGreenterCompany($company));
                $summary->setDetails($details);

                ini_set('default_socket_timeout', 15);
                $result = $this->see->send($summary);

                if ($result->isSuccess()) {
                    $ticket = $result->getTicket();
                    $total = count($details);
                    $fullCorrelativo = 'RC-' . now()->format('Ymd') . '-' . $correlativo;

                    SummaryDocument::create([
                        'company_id' => $company->id,
                        'fecha_emision' => now()->format('Y-m-d'),
                        'fecha_operacion' => $fecha,
                        'correlativo' => $fullCorrelativo,
                        'cantidad_documentos' => $total,
                        'ticket' => $ticket,
                        'sunat_estado' => 'ENVIADO',
                        'sunat_response' => json_encode(['ticket' => $ticket, 'count' => $total]),
                    ]);

                    foreach ($group as $invoice) {
                        $invoice->update([
                            'sunat_estado' => 'ENVIADO',
                            'sunat_code' => $ticket,
                            'sunat_description' => 'ENVIADO POR RESUMEN DIARIO. Ticket: ' . $ticket,
                        ]);
                    }

                    \Log::info("Daily summary sent (fecha {$fecha}): {$fullCorrelativo}, {$total} boletas, ticket: {$ticket}");

                    // Chequear estado inmediatamente tras enviar (SUNAT puede tardar en procesar)
                    try {
                        $this->checkTicketStatus($ticket);
                    } catch (\Exception $checkError) {
                        \Log::warning('Check after daily send falló: ' . $checkError->getMessage());
                    }

                    $enviadas += $total;
                } else {
                    $error = $result->getError();
                    $errores[] = $fecha . ': ' . ($error->getMessage() ?? 'Error desconocido');
                    // Revertir reserva: no quedó enviada realmente
                    foreach ($group as $invoice) {
                        $invoice->update(['sunat_estado' => 'PENDIENTE']);
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Daily Summary Error (fecha ' . $fecha . '): ' . $e->getMessage());
                $errores[] = $fecha . ': ' . $e->getMessage();
                foreach ($group as $invoice) {
                    $invoice->update(['sunat_estado' => 'PENDIENTE']);
                }
            }
        }

        \App\Services\SunatAlertService::evaluate();

        if ($enviadas === 0 && !empty($errores)) {
            return ['success' => false, 'description' => 'No se pudo enviar el resumen: ' . implode(' | ', $errores)];
        }

        if (!empty($errores)) {
            return ['success' => false, 'description' => 'Enviadas ' . $enviadas . ' boleta(s); errores: ' . implode(' | ', $errores)];
        }

        return ['success' => true, 'description' => 'Resumen(es) enviado(s): ' . $enviadas . ' boleta(s)'];
    }

    private function getClientData($invoice): array
    {
        $client = $invoice->customer;
        if ($client) {
            return [
                'tipo_doc' => $client->documento_tipo == '6' ? '6' : '1',
                'num_doc' => $client->documento_numero ?? '',
                'razon_social' => $client->nombre ?? 'CLIENTES VARIOS',
            ];
        }
        return [
            'tipo_doc' => '1',
            'num_doc' => '88888888',
            'razon_social' => 'CLIENTES VARIOS',
        ];
    }

    public function sendBoletaToSummary(InvoiceModel $invoice): array
    {
$company = Company::getMainCompany();
        if (!$company) {
            return ['success' => false, 'description' => 'No hay empresa principal configurada'];
        }

        // Anti doble envío: si ya fue enviada, anulada o está en reserva, no reenviar
        if (in_array($invoice->sunat_estado, ['ACEPTADO', 'ENVIADO', 'ANULADO'])) {
            return ['success' => false, 'code' => 'ALREADY_SENT', 'description' => 'La boleta ya fue enviada (' . $invoice->sunat_estado . '). No se reenvía a SUNAT.'];
        }

        // SUNAT: solo 3 días calendario desde la fecha de emisión (incluida),
        // salvo un rechazo 0111 (perfil SOL), que sí se puede reintentar después.
        if (!$invoice->puedeReintentarse()) {
            return ['success' => false, 'code' => 'FUERA_DE_PLAZO', 'description' => 'Fuera del plazo SUNAT de ' . \App\Models\Invoice::DIAS_PLAZO_ENVIO . ' días desde la fecha de emisión (' . $invoice->fecha_emision . ').'];
        }

        try {
            $this->setupSee($company);
        } catch (\Exception $e) {
            return ['success' => false, 'description' => $e->getMessage()];
        }

        // Reserva: marca ENVIADO antes del SOAP para evitar envíos concurrentes
        $invoice->update(['sunat_estado' => 'ENVIADO']);

        try {
            $correlativo = $this->getNextCorrelativo($company);
            $cd = $this->getClientData($invoice);

            $detail = new SummaryDetail();
            $detail->setTipoDoc('03');
            $detail->setSerieNro($invoice->serie . '-' . str_pad($invoice->numero, 8, '0', STR_PAD_LEFT));
            $detail->setClienteTipo($cd['tipo_doc']);
            $detail->setClienteNro($cd['num_doc']);
            $detail->setEstado('1');
            $detail->setTotal($invoice->total);
            $detail->setMtoOperGravadas($invoice->gravado ?? $invoice->subtotal);
            $detail->setMtoOperInafectas(0);
            $detail->setMtoOperExoneradas(0);
            $detail->setMtoOperExportacion(0);
            $detail->setMtoOperGratuitas(0);
            $detail->setMtoIGV($invoice->igv);
            $detail->setPorcentajeIgv($company->getActiveIgvPercent());

            $summary = new Summary();
            $summary->setFecGeneracion(new \DateTime($invoice->fecha_emision));
            $summary->setFecResumen(new \DateTime());
            $summary->setCorrelativo($correlativo);
            $summary->setMoneda('PEN');
            $summary->setCompany($this->buildGreenterCompany($company));
            $summary->setDetails([$detail]);

            ini_set('default_socket_timeout', 12);
                $result = $this->see->send($summary);

            if ($result->isSuccess()) {
                $ticket = $result->getTicket();
                $fullCorrelativo = 'RC-' . now()->format('Ymd') . '-' . $correlativo;

                $summaryDoc = SummaryDocument::create([
                    'company_id' => $company->id,
                    'fecha_emision' => now()->format('Y-m-d'),
                    'fecha_operacion' => $invoice->fecha_emision,
                    'correlativo' => $fullCorrelativo,
                    'cantidad_documentos' => 1,
                    'ticket' => $ticket,
                    'sunat_estado' => 'ENVIADO',
                    'sunat_response' => json_encode(['ticket' => $ticket]),
                ]);

                $invoice->update([
                    'sunat_estado' => 'ENVIADO',
                    'sunat_code' => $ticket,
                    'sunat_description' => 'ENVIADO POR RESUMEN DIARIO. Ticket: ' . $ticket,
                ]);

                Log::info('Boleta sent via Summary', [
                    'invoice' => $invoice->full_number,
                    'ticket' => $ticket,
                    'correlativo' => $correlativo,
                ]);

                return [
                    'success' => true,
                    'code' => $ticket,
                    'description' => 'Documento enviado por resumen diario. Ticket: ' . $ticket,
                    'ticket' => $ticket,
                    'summary_id' => $summaryDoc->id,
                ];
            } else {
                $error = $result->getError();
                $invoice->update([
                    'sunat_estado' => 'PENDIENTE',
                    'sunat_code' => $error->getCode() ?? 'ERROR',
                    'sunat_description' => ($error->getMessage() ?? 'Error desconocido') . ' (reintentar manual o resumen diario)',
                ]);
                return ['success' => false, 'code' => $error->getCode(), 'description' => $error->getMessage()];
            }
        } catch (\Exception $e) {
            Log::error('Summary Error: ' . $e->getMessage());
            $invoice->update(['sunat_estado' => 'PENDIENTE', 'sunat_description' => 'Error de envío: ' . $e->getMessage()]);
            return ['success' => false, 'description' => $e->getMessage()];
        }
    }

    public function checkTicketStatus(string $ticket): array
    {
        $company = Company::getMainCompany();
        if (!$company) {
            return ['success' => false, 'description' => 'No hay empresa principal configurada'];
        }

        try {
            $this->setupSee($company);
        } catch (\Exception $e) {
            return ['success' => false, 'description' => $e->getMessage()];
        }

        try {
            $result = $this->see->getStatus($ticket);

            if ($result->isSuccess()) {
                $cdrZip = $result->getCdrZip();
                $cdrPath = null;
                if ($cdrZip) {
                    $cdrFileName = 'R-' . $company->ruc . '-SUMMARY-' . $ticket . '.zip';
                    $cdrPath = 'sunat/' . $cdrFileName;
                    \Storage::put($cdrPath, $cdrZip);
                }

                // Update invoice status to ACEPTADO (y enlazar el CDR del resumen)
                InvoiceModel::where('sunat_code', $ticket)
                    ->where('sunat_estado', 'ENVIADO')
                    ->update([
                        'sunat_estado' => 'ACEPTADO',
                        'sunat_description' => 'ACEPTADO VÍA RESUMEN DIARIO',
                        'cdr_path' => $cdrPath,
                    ]);

                // Update summary document
                SummaryDocument::where('ticket', $ticket)
                    ->update([
                        'sunat_estado' => 'ACEPTADO',
                        'sunat_fecha' => now(),
                        'cdr_path' => $cdrPath,
                    ]);

                return ['success' => true, 'description' => 'Documento aceptado por SUNAT'];
            } else {
                $error = $result->getError();
                if ($error) {
                    $errorMessage = $error->getMessage() ?? 'Error SUNAT';
                    $errorCode = (string) ($error->getCode() ?? '');

                    // Error de red/transporte: no significa rechazo del resumen.
                    if (preg_match('/fetching http headers|could not connect|timed out|timeout|connection reset|connection refused|service unavailable|502|503|504/i', $errorMessage)) {
                        Log::warning('SUNAT status transport error; se conserva ENVIADO para reintentar', [
                            'ticket' => $ticket,
                            'error' => $errorMessage,
                        ]);

                        return [
                            'success' => false,
                            'description' => 'No se pudo consultar el ticket por un error temporal: ' . $errorMessage,
                        ];
                    }

                    SummaryDocument::where('ticket', $ticket)
                        ->update([
                            'sunat_estado' => 'RECHAZADO',
                            'sunat_response' => json_encode(['error' => $errorMessage, 'code' => $errorCode]),
                        ]);
                    // Resumen rechazado: devolver los documentos del ticket a PENDIENTE para poder reintentarlos.
                    // Si fue 0111 (perfil SOL), se marca el código para permitir el reintento fuera del plazo.
                    $update = [
                        'sunat_estado' => 'PENDIENTE',
                        'sunat_description' => 'Resumen rechazado por SUNAT; pendiente de reintento'
                            . ($errorCode !== '' ? " ({$errorCode})" : ''),
                    ];
                    if ($errorCode === InvoiceModel::CODIGO_ERROR_PERFIL) {
                        $update['sunat_code'] = InvoiceModel::CODIGO_ERROR_PERFIL;
                    }

                    InvoiceModel::where('sunat_code', $ticket)
                        ->where('sunat_estado', 'ENVIADO')
                        ->update($update);
                    return ['success' => false, 'description' => $errorMessage];
                }
                return ['success' => false, 'description' => 'Pendiente de procesar'];
            }
        } catch (\Exception $e) {
            Log::error('Status check error: ' . $e->getMessage());
            return ['success' => false, 'description' => $e->getMessage()];
        }
    }

    public function retryNote(InvoiceModel $note): array
    {
        if (!in_array($note->tipo_documento, ['07', '08'], true)) {
            return ['success' => false, 'description' => 'Tipo no soportado para retryNote: ' . $note->tipo_documento];
        }

        if (!in_array($note->sunat_code, ['NC', 'ND'], true)) {
            return ['success' => false, 'description' => $note->full_number . ' ya fue enviado con ticket; revise su estado'];
        }

        $ref = $note->docu_referencia;
        if (!$ref || strpos($ref, '-') === false) {
            return ['success' => false, 'description' => 'Nota sin documento de referencia; no es reintentable'];
        }

        [$refSerie, $refNum] = explode('-', $ref, 2);
        $original = new InvoiceModel();
        $original->serie = $refSerie;
        $original->numero = (int) $refNum;

        return $this->sendNoteToSummary($note, $original, $note->tipo_documento);
    }

    public function voidBoleta(InvoiceModel $invoice): array
    {
        $company = Company::getMainCompany();
        if (!$company) {
            return ['success' => false, 'description' => 'No hay empresa principal configurada'];
        }

        try {
            $this->setupSee($company);
        } catch (\Exception $e) {
            return ['success' => false, 'description' => $e->getMessage()];
        }

        try {
            $correlativo = $this->getNextCorrelativo($company);
            $cd = $this->getClientData($invoice);

            $detail = new SummaryDetail();
            $detail->setTipoDoc('03');
            $detail->setSerieNro($invoice->serie . '-' . str_pad($invoice->numero, 8, '0', STR_PAD_LEFT));
            $detail->setClienteTipo($cd['tipo_doc']);
            $detail->setClienteNro($cd['num_doc']);
            $detail->setEstado('3');
            $detail->setTotal(0);
            $detail->setMtoOperGravadas(0);
            $detail->setMtoOperInafectas(0);
            $detail->setMtoOperExoneradas(0);
            $detail->setMtoOperExportacion(0);
            $detail->setMtoOperGratuitas(0);
            $detail->setMtoIGV(0);

            $summary = new Summary();
            $summary->setFecGeneracion(new \DateTime($invoice->fecha_emision));
            $summary->setFecResumen(new \DateTime());
            $summary->setCorrelativo($correlativo);
            $summary->setMoneda('PEN');
            $summary->setCompany($this->buildGreenterCompany($company));
            $summary->setDetails([$detail]);

            ini_set('default_socket_timeout', 12);
                $result = $this->see->send($summary);

            if ($result->isSuccess()) {
                $ticket = $result->getTicket();

                SummaryDocument::create([
                    'company_id' => $company->id,
                    'fecha_emision' => now()->format('Y-m-d'),
                    'fecha_operacion' => $invoice->fecha_emision,
                    'correlativo' => $correlativo,
                    'cantidad_documentos' => 1,
                    'ticket' => $ticket,
                    'sunat_estado' => 'ENVIADO',
                    'sunat_response' => json_encode(['ticket' => $ticket]),
                ]);

                $invoice->update([
                    'sunat_estado' => 'ANULADO',
                    'sunat_code' => $ticket,
                    'sunat_description' => 'ANULADO VÍA RESUMEN DIARIO. Ticket: ' . $ticket,
                ]);

                Log::info('Boleta voided via Summary', [
                    'invoice' => $invoice->full_number,
                    'ticket' => $ticket,
                ]);

                return [
                    'success' => true,
                    'ticket' => $ticket,
                    'description' => 'Boleta anulada por resumen diario. Ticket: ' . $ticket,
                ];
            } else {
                $error = $result->getError();
                return ['success' => false, 'description' => $error->getMessage() ?? 'Error desconocido'];
            }
        } catch (\Exception $e) {
            Log::error('Void boleta Summary Error: ' . $e->getMessage());
            return ['success' => false, 'description' => $e->getMessage()];
        }
    }

    public function sendNoteToSummary(InvoiceModel $note, InvoiceModel $originalInvoice, string $tipoDoc): array
    {
        $company = Company::getMainCompany();
        if (!$company) {
            return ['success' => false, 'description' => 'No hay empresa principal configurada'];
        }

        try {
            $this->setupSee($company);
        } catch (\Exception $e) {
            return ['success' => false, 'description' => $e->getMessage()];
        }

        try {
            $correlativo = $this->getNextCorrelativo($company);
            $cd = $this->getClientData($note->id ? $note : $originalInvoice);

            // Reference the original boleta
            $refDoc = new GreenterDocument();
            $refDoc->setTipoDoc('03');
            $refDoc->setSerieNro($originalInvoice->serie . '-' . str_pad($originalInvoice->numero, 8, '0', STR_PAD_LEFT));

            $detail = new SummaryDetail();
            $detail->setTipoDoc($tipoDoc); // '07' for credit note, '08' for debit note
            $detail->setSerieNro($note->serie . '-' . str_pad($note->numero, 8, '0', STR_PAD_LEFT));
            $detail->setClienteTipo($cd['tipo_doc']);
            $detail->setClienteNro($cd['num_doc']);
            $detail->setDocReferencia($refDoc);
            $detail->setEstado('1');
            $detail->setTotal($note->total);
            $detail->setMtoOperGravadas($note->gravado ?? $note->subtotal);
            $detail->setMtoOperInafectas(0);
            $detail->setMtoOperExoneradas(0);
            $detail->setMtoOperExportacion(0);
            $detail->setMtoOperGratuitas(0);
            $detail->setMtoIGV($note->igv);
            $detail->setPorcentajeIgv($company->getActiveIgvPercent());

            $summary = new Summary();
            $summary->setFecGeneracion(new \DateTime($note->fecha_emision));
            $summary->setFecResumen(new \DateTime());
            $summary->setCorrelativo($correlativo);
            $summary->setMoneda('PEN');
            $summary->setCompany($this->buildGreenterCompany($company));
            $summary->setDetails([$detail]);

            ini_set('default_socket_timeout', 12);
                $result = $this->see->send($summary);

            if ($result->isSuccess()) {
                $ticket = $result->getTicket();

                SummaryDocument::create([
                    'company_id' => $company->id,
                    'fecha_emision' => now()->format('Y-m-d'),
                    'fecha_operacion' => $note->fecha_emision,
                    'correlativo' => $correlativo,
                    'cantidad_documentos' => 1,
                    'ticket' => $ticket,
                    'sunat_estado' => 'ENVIADO',
                    'sunat_response' => json_encode(['ticket' => $ticket]),
                ]);

                $note->update([
                    'sunat_estado' => 'ENVIADO',
                    'sunat_code' => $ticket,
                    'sunat_description' => 'ENVIADO POR RESUMEN DIARIO. Ticket: ' . $ticket,
                ]);

                Log::info('Note sent via Summary', [
                    'note' => $note->full_number,
                    'ticket' => $ticket,
                ]);

                return [
                    'success' => true,
                    'ticket' => $ticket,
                    'description' => 'Documento enviado por resumen diario. Ticket: ' . $ticket,
                ];
            } else {
                $error = $result->getError();
                return ['success' => false, 'description' => $error->getMessage() ?? 'Error desconocido'];
            }
        } catch (\Exception $e) {
            Log::error('Summary Note Error: ' . $e->getMessage());
            return ['success' => false, 'description' => $e->getMessage()];
        }
    }
}
