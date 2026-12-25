<?php

namespace App\Http\Controllers;

use App\Services\SocialPreviewImageService;

class SocialPreviewController extends Controller
{
    private const TYPES = ['home', 'default', 'menu', 'autopedido', 'precuenta'];

    /**
     * Devuelve la imagen pública usada por Open Graph / WhatsApp para los enlaces.
     */
    public function image(string $type = 'home')
    {
        if (! in_array($type, self::TYPES, true)) {
            $type = 'default';
        }

        try {
            $binary = app(SocialPreviewImageService::class)->render($type);
        } catch (\Throwable $e) {
            \Log::error('Error generando vista previa social: '.$e->getMessage());
            abort(500);
        }

        return response($binary, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Length' => (string) strlen($binary),
            'Content-Disposition' => 'inline; filename="og-'.$type.'.jpg"',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
