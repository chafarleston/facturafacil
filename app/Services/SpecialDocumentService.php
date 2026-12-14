<?php

namespace App\Services;

use App\Models\Company;
use App\Models\SpecialDocument;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company as GreenterCompany;
use Greenter\Model\Retention\Retention;
use Greenter\Model\Retention\RetentionDetail;
use Greenter\Model\Retention\Payment;
use Greenter\Model\Retention\Exchange;
use Greenter\Model\Despatch\Despatch;
use Greenter\Model\Despatch\AdditionalDoc;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Direction;
use Greenter\Model\Despatch\Driver;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Despatch\Transportist;
use Greenter\Model\Despatch\Vehicle;
use Greenter\Model\Perception\Perception;
use Greenter\Model\Perception\PerceptionDetail;
use Greenter\Sunat\GRE\Api\AuthApi;
use Greenter\Sunat\GRE\Api\CpeApi;
use Greenter\Sunat\GRE\ApiException as GreApiException;
use Greenter\Sunat\GRE\Configuration as GreConfiguration;
use Greenter\Sunat\GRE\Model\CpeDocument;
use Greenter\Sunat\GRE\Model\CpeDocumentArchivo;
use Greenter\Sunat\GRE\Model\CpeError;
use Greenter\Sunat\GRE\Model\CpeErrorValidation;
use Greenter\XMLSecLibs\Certificate\X509Certificate;
use Greenter\XMLSecLibs\Certificate\X509ContentType;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\Zip\ZipFly;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SpecialDocumentService
{
    private $see;

    private function setupSee(Company $company, string $serviceType = 'factura')
    {
        $certField = $company->certificado_path ?? $company->certificate;
        if (!$certField) throw new \Exception('No hay certificado configurado');

        // Try PEM first (no password needed, OpenSSL 3.0 compatible)
        $pemPath = storage_path('app/certificates/' . $company->ruc . '_certificate.pem');
        if (file_exists($pemPath)) {
            $pemContent = file_get_contents($pemPath);
            $this->see = new \Greenter\See();
            $this->see->setCertificate($pemContent);
        } else {
            $pfxPath = storage_path('app/certificates/' . $certField);
            if (!file_exists($pfxPath)) $pfxPath = storage_path('app/' . $certField);
            if (!file_exists($pfxPath)) throw new \Exception('Certificado no encontrado');

            $password = $company->certificado_password;
            if (!$password) throw new \Exception('Contraseña del certificado no configurada');

            $pfxContent = file_get_contents($pfxPath);
            $cert = new X509Certificate($pfxContent, $password);
            $pemContent = $cert->export(X509ContentType::PEM);
            $this->see = new \Greenter\See();
            $this->see->setCertificate($pemContent);
        }

        $sunatUser = $company->soapUserForSee();
        $sunatPassword = $company->soap_password ?? $company->certificado_password ?? '';
        $this->see->setClaveSOL($company->ruc, $sunatUser, $sunatPassword);

        $production = $company->soap_type_id == 2;

        if ($serviceType === 'guia') {
            $this->see->setService($production ? SunatEndpoints::GUIA_PRODUCCION : SunatEndpoints::GUIA_BETA);
        } elseif ($serviceType === 'retencion') {
            $this->see->setService($production ? SunatEndpoints::RETENCION_PRODUCCION : SunatEndpoints::RETENCION_BETA);
        } else {
            $this->see->setService($production ? SunatEndpoints::FE_PRODUCCION : SunatEndpoints::FE_BETA);
        }
    }

    private function buildGreenterCompany(Company $company): GreenterCompany
    {
        $gc = new GreenterCompany();
        $gc->setRuc($company->ruc);
        $gc->setRazonSocial($company->razon_social);
        $gc->setNombreComercial($company->nombre_comercial ?? $company->razon_social);
        $addr = new Address();
        $addr->setUbigueo($company->ubigeo ?? '150101');
        $addr->setDepartamento($company->departamento ?? 'LIMA');
        $addr->setProvincia($company->provincia ?? 'LIMA');
        $addr->setDistrito($company->distrito ?? 'LIMA');
        $addr->setUrbanizacion('-');
        $addr->setDireccion($company->direccion);
        $addr->setCodLocal($company->codigoEstablecimientoSunat());
        $gc->setAddress($addr);
        return $gc;
    }

    private function buildClient($entityData): Client
    {
        $client = new Client();
        $client->setTipoDoc($entityData['tipo_doc'] ?? '6');
        $client->setNumDoc($entityData['num_doc'] ?? '');
        $client->setRznSocial($entityData['razon_social'] ?? '');
        if (!empty($entityData['direccion'])) {
            $addr = new Address();
            $addr->setDireccion($entityData['direccion']);
            $client->setAddress($addr);
        }
        return $client;
    }

    private function buildTransportist(SpecialDocument $doc): ?Transportist
    {
        if (!$doc->transportista_num_doc) {
            return null;
        }

        $transportista = new Transportist();
        $transportista->setTipoDoc($doc->transportista_tipo_doc ?: '6');
        $transportista->setNumDoc($doc->transportista_num_doc);
        $transportista->setRznSocial($doc->transportista_razon_social ?: '');
        $transportista->setNroMtc($doc->transportista_nro_mtc ?: '');

        return $transportista;
    }

    private function buildVehicle(SpecialDocument $doc): ?Vehicle
    {
        if (!$doc->vehiculo_placa) {
            return null;
        }

        $vehiculo = new Vehicle();
        $vehiculo->setPlaca($doc->vehiculo_placa);
        $vehiculo->setNroCirculacion($doc->vehiculo_nro_circulacion ?: null);
        $vehiculo->setCodEmisor($doc->vehiculo_cod_emisor ?: null);
        $vehiculo->setNroAutorizacion($doc->vehiculo_nro_autorizacion ?: null);

        // Semirremolque / vehículo secundario (placa adjunta).
        if ($doc->vehiculo_placa_semirremolque) {
            $secundario = new Vehicle();
            $secundario->setPlaca($doc->vehiculo_placa_semirremolque);
            $vehiculo->setSecundarios([$secundario]);
        }

        return $vehiculo;
    }

    private function buildDriver(SpecialDocument $doc): ?Driver
    {
        if (!$doc->chofer_num_doc) {
            return null;
        }

        $chofer = new Driver();
        $chofer->setTipo('Principal');
        $chofer->setTipoDoc($doc->chofer_tipo_doc ?: '1');
        $chofer->setNroDoc($doc->chofer_num_doc);
        $chofer->setNombres($doc->chofer_nombres ?: '');
        $chofer->setApellidos($doc->chofer_apellidos ?: '');
        $chofer->setLicencia($doc->chofer_licencia ?: '');

        return $chofer;
    }

    public function sendRetention(SpecialDocument $doc): array
    {
        $company = Company::getMainCompany();
        if (!$company) return ['success' => false, 'description' => 'No hay empresa principal'];

        try {
            $this->setupSee($company);
        } catch (\Exception $e) {
            return ['success' => false, 'description' => $e->getMessage()];
        }

        try {
            $entity = $doc->entity;
            $retencion = new Retention();
            $retencion->setSerie($doc->serie);
            $retencion->setCorrelativo(str_pad($doc->numero, 8, '0', STR_PAD_LEFT));
            $retencion->setFechaEmision(new \DateTime($doc->fecha_emision));
            $retencion->setCompany($this->buildGreenterCompany($company));
            $retencion->setProveedor($this->buildClient([
                'tipo_doc' => $entity->tipo_doc,
                'num_doc' => $entity->num_doc,
                'razon_social' => $entity->razon_social,
                'direccion' => $entity->direccion,
            ]));
            $retencion->setRegimen($doc->regimen ?? '01');
            $retencion->setTasa($doc->tasa ?? 3);
            $retencion->setImpRetenido($doc->imp_retenido ?? $doc->total);
            $retencion->setImpPagado($doc->imp_pagado ?? $doc->total);
            $retencion->setObservacion($doc->observacion ?? '');

            $result = $this->see->send($retencion);

            if ($result->isSuccess()) {
                $xmlContent = $this->see->getFactory()->getLastXml();
                $doc->update([
                    'sunat_estado' => 'ACEPTADO',
                    'sunat_code' => '0',
                    'xml_content' => $xmlContent,
                ]);
                return ['success' => true, 'description' => 'Retención enviada correctamente'];
            } else {
                $error = $result->getError();
                $doc->update(['sunat_estado' => 'RECHAZADO', 'sunat_code' => $error->getCode()]);
                return ['success' => false, 'description' => $error->getMessage()];
            }
        } catch (\Exception $e) {
            Log::error('Retention Error: ' . $e->getMessage());
            return ['success' => false, 'description' => $e->getMessage()];
        }
    }

    public function sendDespatch(SpecialDocument $doc): array
    {
        $company = Company::getMainCompany();
        if (!$company) return ['success' => false, 'description' => 'No hay empresa principal'];

        try {
            $this->setupSee($company, 'guia');
        } catch (\Exception $e) {
            return ['success' => false, 'description' => $e->getMessage()];
        }

        try {
            $entity = $doc->entity;
            if (!$entity) {
                return ['success' => false, 'description' => 'La guía no tiene destinatario.'];
            }

            if ((float) ($doc->peso_total ?? 0) <= 0) {
                return ['success' => false, 'description' => 'La guía debe tener un peso total mayor a cero.'];
            }

            $despatch = $this->buildDespatch($doc, $company);

            $creds = $this->greCredentials($company);

            if (!$creds['client_id'] || !$creds['client_secret'] || $creds['user'] === '' || $creds['password'] === '') {
                return [
                    'success' => false,
                    'description' => 'Configure las credenciales GRE: usuario, clave, Client ID y Client Secret.',
                ];
            }

            $xmlContent = $this->see->getXmlSigned($despatch);
            if (!$xmlContent) {
                return ['success' => false, 'description' => 'No se pudo generar el XML firmado de la guía.'];
            }

            $fileBase = $company->ruc . '-09-' . $doc->serie . '-' . str_pad($doc->numero, 8, '0', STR_PAD_LEFT);
            $zipContent = (new ZipFly())->compress($fileBase . '.xml', $xmlContent);

            if (!$zipContent) {
                return ['success' => false, 'description' => 'No se pudo generar el ZIP de la guía.'];
            }

            try {
                $api = $this->greApi($company, $creds);
            } catch (\Throwable $e) {
                return ['success' => false, 'description' => $this->greErrorDescription($e)];
            }

            $archivo = (new CpeDocumentArchivo())
                ->setNomArchivo($fileBase . '.zip')
                ->setArcGreZip(base64_encode($zipContent))
                ->setHashZip(hash('sha256', $zipContent));

            $response = $api->enviarCpe(
                $fileBase,
                (new CpeDocument())->setArchivo($archivo)
            );

            $ticket = $response->getNumTicket();

            $doc->update([
                'sunat_estado' => 'ENVIADO',
                'sunat_code' => 'GRE',
                'sunat_description' => 'ENVIADO A GRE. Ticket: ' . ($ticket ?: 'sin ticket'),
                'xml_content' => $xmlContent,
                'ticket' => $ticket,
            ]);

            return [
                'success' => true,
                'code' => $ticket,
                'description' => 'Guía enviada a SUNAT GRE. Ticket: ' . ($ticket ?: 'sin ticket'),
            ];
        } catch (\Throwable $e) {
            $descripcion = $this->greErrorDescription($e);
            if ($e instanceof GreApiException && (int) $e->getCode() === 401) {
                $this->forgetGreToken($company);
            }
            Log::error('Despatch GRE Error: ' . $descripcion);
            $doc->update([
                'sunat_estado' => 'RECHAZADO',
                'sunat_code' => 'GRE_ERROR',
                'sunat_description' => $descripcion,
            ]);
            return ['success' => false, 'description' => $descripcion];
        }
    }

    // Credenciales GRE según el entorno (Beta=Nubefact, Producción=SUNAT).
    private function greCredentials(Company $company): array
    {
        $esBeta = (string) $company->soap_type_id === '01';
        $cfg = $esBeta ? config('services.gre.beta') : config('services.gre.prod');
        $user = trim((string) ($esBeta ? ($cfg['username'] ?? '') : ($company->soap_username ?? '')));
        $password = (string) ($esBeta ? ($cfg['password'] ?? '') : ($company->soap_password ?? ''));

        return [
            'client_id' => $company->gre_client_id,
            'client_secret' => $company->gre_client_secret,
            'user' => $user,
            'password' => $password,
            'api_user' => str_starts_with($user, (string) $company->ruc) ? $user : $company->ruc . $user,
            'auth_host' => $cfg['auth_host'] ?? ($esBeta ? 'https://gre-test.nubefact.com/v1' : GreConfiguration::HOST_SEGURIDAD),
            'api_host' => $cfg['api_host'] ?? ($esBeta ? 'https://gre-test.nubefact.com/v1' : GreConfiguration::HOST_CPE),
            'scope' => $cfg['scope'] ?? 'https://api-cpe.sunat.gob.pe',
        ];
    }

    private function greApi(Company $company, ?array $creds = null): CpeApi
    {
        $creds = $creds ?? $this->greCredentials($company);
        $token = $this->greToken($company, $creds);

        $config = (new GreConfiguration())
            ->setAccessToken($token)
            ->setHost($creds['api_host']);

        return new CpeApi(new \GuzzleHttp\Client(), $config);
    }

    // Token GRE cacheado (se renueva poco antes de expirar).
    private function greToken(Company $company, array $creds): string
    {
        $key = $this->greTokenCacheKey($company, $creds);

        $cached = Cache::get($key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $authConfig = (new GreConfiguration())->setHost($creds['auth_host']);
        $authApi = new AuthApi(new \GuzzleHttp\Client(), $authConfig);
        $tokenResult = $authApi->getToken(
            'password',
            $creds['scope'],
            $creds['client_id'],
            $creds['client_secret'],
            $creds['api_user'],
            $creds['password']
        );

        $token = $tokenResult->getAccessToken();
        if (!$token) {
            throw new \RuntimeException('SUNAT GRE no devolvió un token de acceso.');
        }

        $expires = (int) $tokenResult->getExpiresIn();
        $ttl = $expires > 120 ? $expires - 60 : 300;
        Cache::put($key, $token, now()->addSeconds($ttl));

        return $token;
    }

    private function forgetGreToken(Company $company, ?array $creds = null): void
    {
        $creds = $creds ?? $this->greCredentials($company);
        Cache::forget($this->greTokenCacheKey($company, $creds));
    }

    private function greTokenCacheKey(Company $company, array $creds): string
    {
        return 'gre_token_' . $company->id . '_' . md5(implode('|', [
            (string) $company->soap_type_id,
            (string) $creds['auth_host'],
            (string) $creds['api_user'],
            (string) $creds['client_id'],
            (string) $creds['client_secret'],
            (string) $creds['scope'],
        ]));
    }

    // Extrae el detalle de un error de la API GRE (422/500 de SUNAT o Nubefact).
    private function greErrorDescription(\Throwable $e): string
    {
        if ($e instanceof GreApiException) {
            $obj = $e->getResponseObject();

            if ($obj instanceof CpeErrorValidation) {
                $detalles = [];
                foreach (($obj->getErrors() ?? []) as $detail) {
                    if (is_object($detail) && method_exists($detail, 'getCod') && method_exists($detail, 'getMsg')) {
                        $detalles[] = trim($detail->getCod() . ': ' . $detail->getMsg());
                    }
                }
                if (!empty($detalles)) {
                    return implode(' | ', $detalles);
                }
                $msg = trim((string) $obj->getMsg());
                if ($msg !== '') {
                    return trim((string) $obj->getCod() . ': ' . $msg);
                }
            }

            if ($obj instanceof CpeError) {
                $msg = trim((string) $obj->getMsg());
                if ($msg !== '') {
                    return trim((string) $obj->getCod() . ': ' . $msg);
                }
            }

            $body = $e->getResponseBody();
            if (is_string($body) && $body !== '') {
                $decoded = json_decode($body, true);
                if (is_array($decoded)) {
                    $msg = $decoded['msg'] ?? $decoded['message'] ?? null;
                    $cod = $decoded['cod'] ?? null;
                    if ($msg) {
                        return trim(($cod ? $cod . ': ' : '') . $msg);
                    }
                }
                return substr($body, 0, 300);
            }
        }

        return $e->getMessage();
    }

    // Consulta el ticket GRE y guarda el CDR si SUNAT lo devuelve.
    public function checkDespatchTicket(SpecialDocument $doc): array
    {
        $company = Company::getMainCompany();
        if (!$company) {
            return ['success' => false, 'description' => 'No hay empresa principal'];
        }
        if (!$doc->ticket) {
            return ['success' => false, 'description' => 'La guía no tiene ticket GRE.'];
        }

        try {
            $api = $this->greApi($company);
            $status = $api->consultarEnvio($doc->ticket);
            $codigo = (string) $status->getCodRespuesta();
            $arcCdr = $status->getArcCdr();

            $cdrPath = null;
            if ($arcCdr) {
                $filename = 'R-' . $company->ruc . '-09-' . $doc->serie . '-' . str_pad($doc->numero, 8, '0', STR_PAD_LEFT) . '.zip';
                $cdrPath = 'sunat/' . $filename;
                \Storage::put($cdrPath, base64_decode($arcCdr));
            }

            $estado = match ($codigo) {
                '0' => 'ACEPTADO',
                '98' => 'ENVIADO',
                default => 'RECHAZADO',
            };

            $error = null;
            $errorObj = $status->getError();
            if ($errorObj && method_exists($errorObj, 'getDesError')) {
                $numError = method_exists($errorObj, 'getNumError') ? $errorObj->getNumError() : null;
                $error = trim(($numError ? $numError . ': ' : '') . $errorObj->getDesError());
            }

            $doc->update([
                'sunat_estado' => $estado,
                'sunat_code' => $codigo,
                'sunat_description' => $estado === 'ACEPTADO' ? 'ACEPTADO POR GRE' : ($error ?: ('GRE: ' . $codigo)),
                'cdr_path' => $cdrPath ?: $doc->cdr_path,
            ]);

            return [
                'success' => $estado === 'ACEPTADO',
                'code' => $codigo,
                'description' => $estado === 'ACEPTADO' ? 'Guía aceptada por GRE' : ($error ?: ('Estado GRE: ' . $codigo)),
                'cdr_path' => $cdrPath,
                'status' => $status,
            ];
        } catch (\Throwable $e) {
            $descripcion = $this->greErrorDescription($e);
            if ($e instanceof GreApiException && (int) $e->getCode() === 401) {
                $this->forgetGreToken($company);
            }
            Log::error('GRE consultar error: ' . $descripcion);
            return ['success' => false, 'description' => $descripcion];
        }
    }

    // Construye la guía UBL 2022 con el código de establecimiento del punto de partida.
    private function buildDespatch(SpecialDocument $doc, Company $company): Despatch
    {
        $entity = $doc->entity;
        $esPublico = ($doc->mod_traslado ?: '01') === '01';

        $despatch = new Despatch();
        $despatch->setVersion('2022');
        $despatch->setTipoDoc('09');
        $despatch->setSerie($doc->serie);
        $despatch->setCorrelativo(str_pad($doc->numero, 8, '0', STR_PAD_LEFT));
        $despatch->setFechaEmision(new \DateTime($doc->fecha_emision));
        $despatch->setObservacion($doc->observacion);
        $despatch->setCompany($this->buildGreenterCompany($company));
        $despatch->setDestinatario($this->buildClient([
            'tipo_doc' => $entity->tipo_doc,
            'num_doc' => $entity->num_doc,
            'razon_social' => $entity->razon_social,
            'direccion' => $entity->direccion,
        ]));

        // Comprador (venta con entrega a terceros).
        if ($doc->comprador_num_doc) {
            $despatch->setComprador($this->buildClient([
                'tipo_doc' => $doc->comprador_tipo_doc ?: '6',
                'num_doc' => $doc->comprador_num_doc,
                'razon_social' => $doc->comprador_razon_social ?: '',
                'direccion' => '',
            ]));
        }

        // Documentos relacionados al transporte (catálogo 61: factura, boleta, guía, DAM, etc.).
        $addDocs = [];
        if ($doc->rel_doc_tipo && $doc->rel_doc_numero) {
            $rel = new AdditionalDoc();
            $rel->setTipo($doc->rel_doc_tipo);
            $rel->setTipoDesc(match ((string) $doc->rel_doc_tipo) {
                '01' => 'Factura',
                '03' => 'Boleta de Venta',
                '04' => 'Liquidación de Compra',
                '09' => 'Guía de Remisión Remitente',
                '12' => 'Ticket o cinta de máquina registradora',
                '31' => 'Guía de Remisión Transportista',
                '50' => 'Declaración Aduanera de Mercancías',
                '52' => 'Declaración Simplificada',
                '80' => 'Constancia de Depósito - Detracción',
                '91' => 'Manifiesto de Carga',
                default => 'Otros',
            });
            $rel->setNro($doc->rel_doc_numero);
            $rel->setEmisor($company->ruc);
            $addDocs[] = $rel;
        }
        if (!empty($addDocs)) {
            $despatch->setAddDocs($addDocs);
        }

        $shipment = new Shipment();
        $shipment->setCodTraslado($doc->cod_traslado ?: '01');
        $shipment->setDesTraslado($doc->des_traslado ?: null);
        $shipment->setModTraslado($doc->mod_traslado ?: '01');
        $shipment->setFecTraslado(new \DateTime($doc->fecha_traslado ?: $doc->fecha_emision));
        $shipment->setPesoTotal((float) $doc->peso_total);
        $shipment->setUndPesoTotal($doc->und_peso_total ?: 'KGM');

        // Regla SUNAT 3617: en transporte público (01) se exige la fecha de entrega
        // al transportista y debe ser mayor a la fecha de emisión.
        if ($esPublico) {
            $emision = new \DateTime($doc->fecha_emision);
            if ($doc->fecha_entrega_transportista) {
                $entrega = new \DateTime($doc->fecha_entrega_transportista);
            } else {
                $entrega = new \DateTime($doc->fecha_traslado ?: $doc->fecha_emision);
                if ($entrega <= $emision) {
                    $entrega = (clone $emision)->modify('+1 day');
                }
            }
            $shipment->setFecEntregaBienes($entrega);
        }

        if ($doc->indicador_m1_l) {
            $shipment->setIndicadores(['SUNAT_Envio_IndicadorTrasladoVehiculoM1L']);
        }

        if ($doc->num_bultos) {
            $shipment->setNumBultos((int) $doc->num_bultos);
        }

        $partida = new Direction(
            $doc->ubigeo_partida ?: $company->ubigeo,
            $doc->dir_partida ?: $company->direccion
        );
        $partida->setCodLocal($company->codigoEstablecimientoSunat());
        $partida->setRuc($company->ruc);
        $shipment->setPartida($partida);

        $shipment->setLlegada(new Direction(
            $doc->ubigeo_llegada ?: '150101',
            $doc->dir_llegada ?: $entity->direccion
        ));

        if ($esPublico) {
            // En transporte público el vehículo y el conductor son del transportista.
            if ($transportista = $this->buildTransportist($doc)) {
                $shipment->setTransportista($transportista);
            }
        } else {
            if ($vehiculo = $this->buildVehicle($doc)) {
                $shipment->setVehiculo($vehiculo);
            }
            if ($chofer = $this->buildDriver($doc)) {
                $shipment->setChoferes([$chofer]);
            }
        }

        $despatch->setEnvio($shipment);

        $items = [];
        foreach ($doc->items as $item) {
            $detail = new DespatchDetail();
            $detail->setCantidad($item->cantidad);
            $detail->setUnidad($item->unidad);
            $detail->setDescripcion($item->descripcion);
            $detail->setCodigo($item->codigo ?? '');
            $items[] = $detail;
        }
        $despatch->setDetails($items);

        return $despatch;
    }

    public function sendPerception(SpecialDocument $doc): array
    {
        $company = Company::getMainCompany();
        if (!$company) return ['success' => false, 'description' => 'No hay empresa principal'];

        try {
            $this->setupSee($company);
        } catch (\Exception $e) {
            return ['success' => false, 'description' => $e->getMessage()];
        }

        try {
            $entity = $doc->entity;
            $percepcion = new Perception();
            $percepcion->setSerie($doc->serie);
            $percepcion->setCorrelativo(str_pad($doc->numero, 8, '0', STR_PAD_LEFT));
            $percepcion->setFechaEmision(new \DateTime($doc->fecha_emision));
            $percepcion->setCompany($this->buildGreenterCompany($company));
            $percepcion->setProveedor($this->buildClient([
                'tipo_doc' => $entity->tipo_doc,
                'num_doc' => $entity->num_doc,
                'razon_social' => $entity->razon_social,
                'direccion' => $entity->direccion,
            ]));
            $percepcion->setRegimen('01');
            $percepcion->setTasa(2);
            $percepcion->setImpPercepcion($doc->total);
            $percepcion->setImpTotalPagar($doc->total);

            $result = $this->see->send($percepcion);

            if ($result->isSuccess()) {
                $xmlContent = $this->see->getFactory()->getLastXml();
                $doc->update([
                    'sunat_estado' => 'ACEPTADO',
                    'sunat_code' => '0',
                    'xml_content' => $xmlContent,
                ]);
                return ['success' => true, 'description' => 'Percepción enviada correctamente'];
            } else {
                $error = $result->getError();
                $doc->update(['sunat_estado' => 'RECHAZADO', 'sunat_code' => $error->getCode()]);
                return ['success' => false, 'description' => $error->getMessage()];
            }
        } catch (\Exception $e) {
            Log::error('Perception Error: ' . $e->getMessage());
            return ['success' => false, 'description' => $e->getMessage()];
        }
    }
}
