<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Setting;
use App\Services\ImageOptimizer;
use App\Services\VirtualMenuDataService;
use App\Services\VirtualMenuEditorService;
use App\Services\VirtualMenuImageService;
use App\Services\VirtualMenuLayoutNormalizer;
use App\Services\VirtualMenuWatermarkService;
use App\Services\VirtualPrebillQrService;
use App\Services\WebBrandingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VirtualMenuController extends Controller
{
    private function authorizeSettings(): void
    {
        $this->authorize('permission', 'view_restaurant');
    }

    private function publicUrl(): string
    {
        $domain = Setting::virtualMenuDomain();

        return $domain !== ''
            ? rtrim($domain, '/').'/menuvirtual'
            : url('/menuvirtual');
    }

    public function index()
    {
        $this->authorizeSettings();

        $company = Company::getMainCompany();
        $menuNames = array_pad(Setting::virtualMenuNames(), 5, '');
        $secondNames = array_pad(Setting::virtualMenuSecondNames(), 5, '');
        $menuPrices = array_pad(Setting::virtualMenuPrices(), 5, '');
        $recommendedNames = array_pad(Setting::virtualMenuRecommendedNames(), 3, '');
        $recommendedPrices = array_pad(Setting::virtualMenuRecommendedPrices(), 3, '');
        $enabled = Setting::isVirtualMenuEnabled();
        $domain = Setting::virtualMenuDomain();
        $publicUrl = $this->publicUrl();
        $qr = VirtualPrebillQrService::dataUri($publicUrl, 320);
        $menuImage = Setting::virtualMenuImage();
        $menuImageUrl = ($menuImage !== '' && Storage::disk('public')->exists($menuImage))
            ? asset('storage/'.$menuImage)
            : null;
        $menuImageOnly = Setting::virtualMenuImageOnly();
        $useGeneratedImage = Setting::virtualMenuUseGeneratedImage();
        $imageStyle = Setting::virtualMenuImageStyle();
        $generatedBackground = Setting::virtualMenuGeneratedBackground();
        $generatedBackgroundUrl = ($generatedBackground !== '' && Storage::disk('public')->exists($generatedBackground))
            ? asset('storage/'.$generatedBackground)
            : null;
        $watermarkSettings = app(VirtualMenuWatermarkService::class)->settings();
        $watermark = $watermarkSettings['image'];
        $watermarkUrl = ($watermark !== '' && Storage::disk('public')->exists($watermark))
            ? asset('storage/'.$watermark)
            : null;
        $watermarkPosition = $watermarkSettings['position'];
        $watermarkOpacity = $watermarkSettings['opacity'];
        $watermarkSize = $watermarkSettings['size'];
        $generatedImageVersion = app(VirtualMenuDataService::class)->data()['generatedVersion'];
        $savedImageLayout = Setting::virtualMenuImageLayout();
        $posterEditor = app(VirtualMenuEditorService::class)->editorData($company, $imageStyle, $savedImageLayout);

        return view('virtualmenu.index', compact(
            'company',
            'menuNames',
            'secondNames',
            'menuPrices',
            'recommendedNames',
            'recommendedPrices',
            'enabled',
            'domain',
            'publicUrl',
            'qr',
            'menuImageUrl',
            'menuImageOnly',
            'useGeneratedImage',
            'imageStyle',
            'generatedBackgroundUrl',
            'watermarkUrl',
            'watermarkPosition',
            'watermarkOpacity',
            'watermarkSize',
            'generatedImageVersion',
            'savedImageLayout',
            'posterEditor'
        ));
    }

    public function update(Request $request)
    {
        $this->authorizeSettings();

        $request->validate([
            'enabled' => 'nullable|boolean',
            'domain' => 'required|url|max:255',
            'menu_names' => 'nullable|array|max:5',
            'menu_names.*' => 'nullable|string|max:150',
            'second_names' => 'nullable|array|max:5',
            'second_names.*' => 'nullable|string|max:150',
            'menu_prices' => 'nullable|array|max:5',
            'menu_prices.*' => 'nullable|numeric|min:0|max:999999.99',
            'recommended_names' => 'nullable|array|max:3',
            'recommended_names.*' => 'nullable|string|max:150',
            'recommended_prices' => 'nullable|array|max:3',
            'recommended_prices.*' => 'nullable|numeric|min:0|max:999999.99',
            'menu_image' => 'nullable|image|mimetypes:image/jpeg,image/png,image/webp|max:5120',
            'remove_menu_image' => 'nullable|boolean',
            'menu_image_only' => 'nullable|boolean',
            'use_generated_image' => 'nullable|boolean',
            'image_style' => 'nullable|in:moderno,clasico,trama,formas,oscuro',
            'generated_background' => 'nullable|image|mimetypes:image/jpeg,image/png,image/webp|max:5120',
            'remove_generated_background' => 'nullable|boolean',
            'watermark_image' => 'nullable|image|mimetypes:image/jpeg,image/png,image/webp|max:5120',
            'remove_watermark_image' => 'nullable|boolean',
            'watermark_position' => 'nullable|in:center,tile,top-left,top-right,bottom-left,bottom-right',
            'watermark_opacity' => 'nullable|integer|min:5|max:90',
            'watermark_size' => 'nullable|integer|min:10|max:100',
            'image_layout' => 'nullable|string|max:60000',
        ]);

        $layoutProvided = $request->exists('image_layout');
        $layoutToSave = null;
        if ($layoutProvided) {
            $rawLayout = trim((string) $request->input('image_layout'));
            if ($rawLayout !== '') {
                $decodedLayout = json_decode($rawLayout, true);
                if (! is_array($decodedLayout)) {
                    return back()->withInput()->with('error', 'El diseño gráfico del afiche no es válido.');
                }
                $layoutToSave = app(VirtualMenuLayoutNormalizer::class)->normalizeDesign($decodedLayout);
            }
        }

        $menuNames = collect($request->input('menu_names', []))
            ->map(fn ($name) => trim((string) $name))
            ->take(5)
            ->values()
            ->all();
        while (count($menuNames) < 5) {
            $menuNames[] = '';
        }

        $secondNames = collect($request->input('second_names', []))
            ->map(fn ($name) => trim((string) $name))
            ->take(5)
            ->values()
            ->all();
        while (count($secondNames) < 5) {
            $secondNames[] = '';
        }

        $menuPrices = collect($request->input('menu_prices', []))
            ->map(fn ($price) => is_numeric($price) ? round((float) $price, 2) : 0)
            ->take(5)
            ->values()
            ->all();
        while (count($menuPrices) < 5) {
            $menuPrices[] = 0;
        }

        $recommendedNames = collect($request->input('recommended_names', []))
            ->map(fn ($name) => trim((string) $name))
            ->take(3)
            ->values()
            ->all();
        while (count($recommendedNames) < 3) {
            $recommendedNames[] = '';
        }

        $recommendedPrices = collect($request->input('recommended_prices', []))
            ->map(fn ($price) => is_numeric($price) ? round((float) $price, 2) : 0)
            ->take(3)
            ->values()
            ->all();
        while (count($recommendedPrices) < 3) {
            $recommendedPrices[] = 0;
        }

        $currentImage = Setting::virtualMenuImage();
        $newImage = $currentImage;

        if ($request->hasFile('menu_image')) {
            try {
                $newImage = (new ImageOptimizer(1600, 90))->optimize($request->file('menu_image'), 'menu-virtual');
            } catch (\Throwable $e) {
                return back()->withInput()->with('error', 'No se pudo procesar la imagen del menú: '.$e->getMessage());
            }

            if ($currentImage !== '' && $currentImage !== $newImage) {
                Storage::disk('public')->delete($currentImage);
            }
        } elseif ($request->boolean('remove_menu_image')) {
            if ($currentImage !== '') {
                Storage::disk('public')->delete($currentImage);
            }
            $newImage = '';
        }

        $currentBackground = Setting::virtualMenuGeneratedBackground();
        $newBackground = $currentBackground;

        if ($request->hasFile('generated_background')) {
            try {
                $newBackground = (new ImageOptimizer(1600, 88))->optimize($request->file('generated_background'), 'menu-virtual/backgrounds');
            } catch (\Throwable $e) {
                return back()->withInput()->with('error', 'No se pudo procesar el fondo del menú: '.$e->getMessage());
            }

            if ($currentBackground !== '' && $currentBackground !== $newBackground) {
                Storage::disk('public')->delete($currentBackground);
            }
        } elseif ($request->boolean('remove_generated_background')) {
            if ($currentBackground !== '') {
                Storage::disk('public')->delete($currentBackground);
            }
            $newBackground = '';
        }

        $watermarkSettings = app(VirtualMenuWatermarkService::class)->settings();
        $currentWatermark = $watermarkSettings['image'];
        $newWatermark = $currentWatermark;

        if ($request->hasFile('watermark_image')) {
            try {
                $newWatermark = (new ImageOptimizer(1200, 90))->optimize($request->file('watermark_image'), 'menu-virtual/watermarks');
            } catch (\Throwable $e) {
                return back()->withInput()->with('error', 'No se pudo procesar la marca de agua: '.$e->getMessage());
            }

            if ($currentWatermark !== '' && $currentWatermark !== $newWatermark) {
                Storage::disk('public')->delete($currentWatermark);
            }
        } elseif ($request->boolean('remove_watermark_image')) {
            if ($currentWatermark !== '') {
                Storage::disk('public')->delete($currentWatermark);
            }
            $newWatermark = '';
        }

        Setting::setVirtualMenuEnabled($request->boolean('enabled'));
        Setting::setVirtualMenuDomain($request->input('domain'));
        Setting::setVirtualMenuNames($menuNames);
        Setting::setVirtualMenuSecondNames($secondNames);
        Setting::setVirtualMenuPrices($menuPrices);
        Setting::setVirtualMenuRecommendedNames($recommendedNames);
        Setting::setVirtualMenuRecommendedPrices($recommendedPrices);
        Setting::setVirtualMenuImage($newImage);
        Setting::setVirtualMenuImageOnly($request->boolean('menu_image_only'));
        Setting::setVirtualMenuUseGeneratedImage($request->boolean('use_generated_image'));
        Setting::setVirtualMenuImageStyle((string) ($request->input('image_style') ?: 'moderno'));
        Setting::setVirtualMenuGeneratedBackground($newBackground);
        app(VirtualMenuWatermarkService::class)->saveSettings([
            'image' => $newWatermark,
            'position' => (string) ($request->input('watermark_position') ?: 'center'),
            'opacity' => (int) $request->input('watermark_opacity', $watermarkSettings['opacity']),
            'size' => (int) $request->input('watermark_size', $watermarkSettings['size']),
        ]);
        if ($layoutProvided) {
            Setting::setVirtualMenuImageLayout($layoutToSave);
        }

        return redirect()->route('virtual-menu.index')
            ->with('success', 'Menú Virtual actualizado correctamente.');
    }

    /**
     * Devuelve la imagen generada del menú virtual (vista previa/descarga en admin).
     */
    public function image(Request $request)
    {
        $this->authorizeSettings();

        $style = $request->query('style');
        if (! is_string($style) || ! in_array($style, VirtualMenuImageService::STYLES, true)) {
            $style = null;
        }

        $binary = app(VirtualMenuImageService::class)->render(null, $style);
        $download = $request->boolean('download');

        return response($binary, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="menu-virtual.jpg"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * Genera una vista previa del afiche con el diseño/estilo aún no guardados.
     */
    public function previewImage(Request $request)
    {
        $this->authorizeSettings();

        $style = $request->input('style');
        if (! is_string($style) || ! in_array($style, VirtualMenuImageService::STYLES, true)) {
            $style = null;
        }

        $layout = null;
        if ($request->exists('layout')) {
            $raw = $request->input('layout');
            if (is_string($raw)) {
                if (strlen($raw) > 100000) {
                    abort(422);
                }
                $raw = trim($raw) === '' ? [] : json_decode($raw, true);
            }
            if (! is_array($raw)) {
                abort(422);
            }
            $layout = app(VirtualMenuLayoutNormalizer::class)->normalizeDesign($raw);
        }

        $binary = app(VirtualMenuImageService::class)->render(null, $style, $layout);

        return response($binary, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Devuelve la imagen generada del menú virtual para la página pública.
     */
    public function publicImage()
    {
        if (! Setting::isVirtualMenuEnabled()) {
            abort(404);
        }

        $binary = app(VirtualMenuImageService::class)->render();

        return response($binary, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    public function show()
    {
        if (! Setting::isVirtualMenuEnabled()) {
            abort(404);
        }

        $company = Company::getMainCompany();
        $data = app(VirtualMenuDataService::class)->data();
        $menus = $data['menus'];
        $seconds = $data['seconds'];
        $recommended = $data['recommended'];
        $menuImageUrl = $data['imageUrl'];
        $menuImageOnly = $data['imageOnly'];

        $web = app(WebBrandingService::class)->for($company);

        return view('virtualmenu.show', compact('company', 'menus', 'seconds', 'recommended', 'menuImageUrl', 'menuImageOnly', 'web'));
    }
}
