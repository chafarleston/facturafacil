<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class VirtualMenuDataService
{
    public function data(): array
    {
        $menuNames = array_pad(Setting::virtualMenuNames(), 5, '');
        $secondNames = array_pad(Setting::virtualMenuSecondNames(), 5, '');
        $menuPrices = array_pad(Setting::virtualMenuPrices(), 5, 0);
        $recommendedNames = array_pad(Setting::virtualMenuRecommendedNames(), 3, '');
        $recommendedPrices = array_pad(Setting::virtualMenuRecommendedPrices(), 3, 0);

        $menus = [];
        foreach ($menuNames as $index => $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $second = trim((string) ($secondNames[$index] ?? ''));

            $menus[] = [
                'number' => $index + 1,
                'main_name' => $name,
                'second_name' => $second !== '' ? $second : null,
                'price' => (float) ($menuPrices[$index] ?? 0),
            ];
        }

        $seconds = [];
        foreach ($secondNames as $index => $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $menuName = trim((string) ($menuNames[$index] ?? ''));

            $seconds[] = [
                'number' => $index + 1,
                'name' => $name,
                'menu_number' => $menuName !== '' ? $index + 1 : null,
            ];
        }

        $recommended = [];
        foreach ($recommendedNames as $index => $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $recommended[] = [
                'number' => $index + 1,
                'name' => $name,
                'price' => (float) ($recommendedPrices[$index] ?? 0),
            ];
        }

        $imagePath = Setting::virtualMenuImage();
        $uploadedImageUrl = ($imagePath !== '' && Storage::disk('public')->exists($imagePath))
            ? asset('storage/'.$imagePath)
            : null;
        $imageOnly = Setting::virtualMenuImageOnly();
        $useGenerated = Setting::virtualMenuUseGeneratedImage();

        $company = Company::getMainCompany();
        $imageStyle = Setting::virtualMenuImageStyle();
        $generatedBackground = Setting::virtualMenuGeneratedBackground();
        $versionSource = json_encode([
            $menuNames, $secondNames, $menuPrices, $recommendedNames, $recommendedPrices,
            Setting::web('logo', ''), Setting::web('primary_color', ''), Setting::web('secondary_color', ''),
            $company?->nombre_comercial, $company?->razon_social,
            $company?->telefono, $company?->direccion, $company?->logo,
            $imageStyle, $generatedBackground, Setting::virtualMenuImageLayout(),
            app(VirtualMenuWatermarkService::class)->settings(),
        ]);
        $generatedVersion = substr(md5((string) $versionSource), 0, 10);

        $imageUrl = $useGenerated
            ? route('virtual-menu.image.public', ['v' => $generatedVersion])
            : $uploadedImageUrl;

        return compact(
            'menus',
            'seconds',
            'recommended',
            'imageUrl',
            'imageOnly',
            'uploadedImageUrl',
            'useGenerated',
            'generatedVersion'
        );
    }
}
