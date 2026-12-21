<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting;

class VirtualMenuContextService
{
    /**
     * Resuelve empresa, datos, marca y estilo para el afiche o su editor.
     */
    public function resolve(?Company $company, ?string $styleOverride = null): array
    {
        $company = $company ?: Company::getMainCompany();
        $data = app(VirtualMenuDataService::class)->data();
        $branding = $company ? app(WebBrandingService::class)->for($company) : [];

        $companyName = trim((string) ($branding['company_name'] ?? ($company->nombre_comercial ?: $company->razon_social ?? '')));
        if ($companyName === '') {
            $companyName = 'Menú del Día';
        }

        $style = ($styleOverride !== null && in_array($styleOverride, VirtualMenuImageService::STYLES, true))
            ? $styleOverride
            : Setting::virtualMenuImageStyle();

        return compact('company', 'data', 'branding', 'companyName', 'style');
    }
}
