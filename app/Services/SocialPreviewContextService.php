<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting;
use Illuminate\Support\Str;

class SocialPreviewContextService
{
    /**
     * Resuelve empresa, marca, colores y nombre visible para la tarjeta.
     */
    public function resolve(): array
    {
        $company = Company::getMainCompany();
        if (! $company) {
            throw new \RuntimeException('No hay empresa configurada para la vista previa.');
        }

        $web = app(WebBrandingService::class)->for($company);
        $background = app(SocialPreviewBackgroundService::class);
        $heroTitle = trim((string) Setting::web('hero_title', ''));
        $companyName = $heroTitle !== ''
            ? $heroTitle
            : trim((string) ($web['company_name'] ?: $company->razon_social ?: config('app.name')));
        if ($companyName === '') {
            $companyName = (string) config('app.name');
        }

        return [
            'company' => $company,
            'web' => $web,
            'primary' => $background->hexColor($web['primary_color'] ?? '#e94560', [233, 69, 96]),
            'secondary' => $background->hexColor($web['secondary_color'] ?? '#3a1c4a', [58, 28, 74]),
            'company_name' => $companyName,
        ];
    }

    /**
     * Textos de la tarjeta según el tipo de enlace compartido.
     */
    public function copyFor(string $type): array
    {
        $appName = (string) config('app.name', 'Realcomputer POS');

        return match ($type) {
            'menu' => [
                'eyebrow' => 'Menú Virtual',
                'subtitle' => 'Consulta nuestros menús, entradas y recomendaciones.',
            ],
            'autopedido' => [
                'eyebrow' => 'Autopedido',
                'subtitle' => 'Realiza tu pedido en línea de forma rápida y sencilla.',
            ],
            'precuenta' => [
                'eyebrow' => 'Precuenta',
                'subtitle' => 'Consulta el detalle de tu pedido.',
            ],
            'home' => [
                'eyebrow' => 'Sitio oficial',
                'subtitle' => $this->homeSubtitle(),
            ],
            default => [
                'eyebrow' => $appName,
                'subtitle' => 'Facturación electrónica, pedidos y gestión.',
            ],
        };
    }

    private function homeSubtitle(): string
    {
        $subtitle = trim(strip_tags((string) Setting::web('hero_subtitle', '')));
        if ($subtitle === '') {
            $subtitle = trim(strip_tags((string) Setting::web('meta_description', '')));
        }

        return $subtitle !== '' ? Str::limit($subtitle, 110) : 'Menú, productos y pedidos en línea.';
    }
}
