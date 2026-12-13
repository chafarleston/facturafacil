<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // API GRE (guías de remisión). Por defecto SUNAT; se puede apuntar a un servicio de pruebas.
    'gre' => [
        'auth_host' => env('GRE_AUTH_HOST', 'https://api-seguridad.sunat.gob.pe/v1'),
        'api_host' => env('GRE_API_HOST', 'https://api-cpe.sunat.gob.pe/v1'),
        'scope' => env('GRE_SCOPE', 'https://api-cpe.sunat.gob.pe'),
        // Credenciales GRE opcionales; si están vacías se usan las de la empresa.
        'username' => env('GRE_USERNAME'),
        'password' => env('GRE_PASSWORD'),
    ],

    // Facturación electrónica de Costa Rica (microservicio Node facturaelectronica-cr)
    'cr_invoice' => [
        'url' => env('CR_INVOICE_URL', 'http://127.0.0.1:9200'),
        'key' => env('CR_INVOICE_KEY'),
        'timeout' => env('CR_INVOICE_TIMEOUT', 45),
        'cedula' => env('CR_CEDULA'),
        'actividad' => env('CR_ACTIVIDAD'),
        // JSON: {"provincia":"1","canton":"01","distrito":"01","barrio":"...","otrasSenas":"..."}
        'ubicacion' => env('CR_UBICACION'),
        'correo' => env('CR_EMISOR_CORREO'),
        'proveedor_sistemas' => env('CR_PROVEEDOR_SISTEMAS', '3101000000'),
        'iva_percent' => env('CR_IVA_PERCENT', 13),
        'cabys_default' => env('CR_CABYS_DEFAULT'),
        'moneda' => env('CR_MONEDA', 'CRC'),
        'sucursal' => env('CR_SUCURSAL', '001'),
        'terminal' => env('CR_TERMINAL', '00001'),
    ],

];
