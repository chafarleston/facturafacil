<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Setting;
use App\Services\ColorContrastService;
use App\Services\ImageOptimizer;
use App\Services\VirtualMenuDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WebsiteController extends Controller
{
    /**
     * Valores de la web pública (settings con defaults de la empresa).
     */
    private function defaults(): array
    {
        $company = Company::getMainCompany();
        $template = Setting::web('template', 'modern');
        $primaryColor = Setting::web('primary_color', '#e94560') ?: '#e94560';
        $secondaryColor = Setting::web('secondary_color', '#3a1c4a') ?: '#3a1c4a';

        if ($template === 'chifa') {
            if ($primaryColor === '#e94560') {
                $primaryColor = '#9e1b1b';
            }
            if ($secondaryColor === '#3a1c4a') {
                $secondaryColor = '#d4af37';
            }
        }

        return [
            'template' => $template,
            'layout' => Setting::web('layout', 'default'),
            'font' => Setting::web('font', 'Poppins'),
            'primary_color' => $primaryColor,
            'secondary_color' => $secondaryColor,
            'cta_text' => ColorContrastService::readableText($primaryColor),
            'meta_description' => Setting::web('meta_description', ''),
            'logo' => Setting::web('logo', ''),
            'logo_height' => (int) Setting::web('logo_height', 56),
            'show_autopedido' => Setting::web('show_autopedido', '1') === '1',
            'slider_enabled' => Setting::web('slider_enabled', '1') === '1',
            'slide_1_image' => Setting::web('slide_1_image', ''),
            'slide_1_title' => Setting::web('slide_1_title', ''),
            'slide_1_text' => Setting::web('slide_1_text', ''),
            'slide_2_image' => Setting::web('slide_2_image', ''),
            'slide_2_title' => Setting::web('slide_2_title', ''),
            'slide_2_text' => Setting::web('slide_2_text', ''),
            'slide_3_image' => Setting::web('slide_3_image', ''),
            'slide_3_title' => Setting::web('slide_3_title', ''),
            'slide_3_text' => Setting::web('slide_3_text', ''),
            'hero_title' => trim((string) Setting::web('hero_title', '')) ?: ($company->nombre_comercial ?: $company->razon_social ?: config('app.name')),
            'hero_subtitle' => Setting::web('hero_subtitle', ''),
            'hero_description' => Setting::web('hero_description', ''),
            'hero_image' => Setting::web('hero_image', ''),
            'about_title' => Setting::web('about_title', 'Nosotros'),
            'about_text' => Setting::web('about_text', ''),
            'about_image' => Setting::web('about_image', ''),
            'features_title' => Setting::web('features_title', '¿Por qué elegirnos?'),
            'feature_1_title' => Setting::web('feature_1_title', 'Calidad garantizada'),
            'feature_1_text' => Setting::web('feature_1_text', 'Ingredientes frescos y preparación cuidadosa en cada pedido.'),
            'feature_2_title' => Setting::web('feature_2_title', 'Atención personalizada'),
            'feature_2_text' => Setting::web('feature_2_text', 'Te atendemos con la calidez que mereces.'),
            'feature_3_title' => Setting::web('feature_3_title', 'Pedidos fáciles'),
            'feature_3_text' => Setting::web('feature_3_text', 'Pide por WhatsApp y recibe donde estés.'),
            'show_catalog' => Setting::web('show_catalog', '1') === '1',
            'show_prices' => Setting::web('show_prices', '1') === '1',
            'catalog_title' => Setting::web('catalog_title', 'Nuestros Productos'),
            'gallery_title' => Setting::web('gallery_title', 'Galería'),
            'phone' => Setting::web('phone', $company->telefono ?? ''),
            'email' => Setting::web('email', $company->email ?? ''),
            'address' => Setting::web('address', $company->direccion ?? ''),
            'whatsapp' => Setting::web('whatsapp', ''),
            'facebook' => Setting::web('facebook', ''),
            'instagram' => Setting::web('instagram', ''),
            'footer_text' => Setting::web('footer_text', ''),
        ];
    }

    public function index()
    {
        if (! Setting::isWebsiteEnabled()) {
            return redirect('/login');
        }

        $company = Company::getMainCompany();
        $web = $this->defaults();

        $virtualMenu = Setting::isVirtualMenuEnabled()
            ? app(VirtualMenuDataService::class)->data()
            : ['menus' => [], 'seconds' => [], 'recommended' => [], 'imageUrl' => null, 'imageOnly' => false];
        $virtualMenus = $virtualMenu['menus'];
        $virtualSeconds = $virtualMenu['seconds'];
        $virtualRecommended = $virtualMenu['recommended'] ?? [];
        $virtualMenuImage = $virtualMenu['imageUrl'] ?? null;
        $virtualMenuImageOnly = (bool) ($virtualMenu['imageOnly'] ?? false);

        $categories = Category::where('company_id', $company->id)
            ->whereIn('estado', ['ACTIVO', 'ACT'])
            ->orderBy('nombre')
            ->get();

        $products = Product::where('company_id', $company->id)
            ->where('estado', 'ACTIVO')
            ->orderBy('descripcion')
            ->get();

        $categoryNames = $categories->pluck('nombre', 'id');
        $gallery = $products->filter(fn ($p) => (bool) $p->imagen_url)->take(8)->values();
        $logoUrl = $web['logo'] ? asset('storage/' . $web['logo']) : $company->getLogoUrl();

        $slides = [];
        for ($i = 1; $i <= 3; $i++) {
            $image = $web["slide_{$i}_image"] ?? '';
            $title = $web["slide_{$i}_title"] ?? '';
            $text = $web["slide_{$i}_text"] ?? '';
            $imageExists = $image && Storage::disk('public')->exists($image);

            if ($image || $title || $text) {
                $slides[] = [
                    'image' => $imageExists ? asset('storage/' . $image) : null,
                    'title' => $title,
                    'text' => $text,
                ];
            }
        }

        $templates = ['modern', 'elegant', 'minimal', 'classic', 'dark', 'tropical', 'chifa'];
        $template = in_array($web['template'], $templates, true) ? $web['template'] : 'modern';

        $layouts = ['default', 'bento', 'split', 'masonry', 'hero-full', 'editorial'];
        $layout = in_array($web['layout'] ?? 'default', $layouts, true) ? $web['layout'] : 'default';

        $data = compact('company', 'web', 'categories', 'products', 'categoryNames', 'gallery', 'logoUrl', 'slides', 'virtualMenus', 'virtualSeconds', 'virtualRecommended', 'virtualMenuImage', 'virtualMenuImageOnly', 'template', 'layout');

        // Plantilla original: mantiene su diseño tal cual. Con layout distinto, usa el shell combinable.
        if ($layout !== 'default') {
            return view('website.partials.layout-shell', $data);
        }

        return view('website.templates.' . $template, $data);
    }

    public function toggle()
    {
        Setting::setWebsiteEnabled(! Setting::isWebsiteEnabled());

        return back()->with('success', Setting::isWebsiteEnabled()
            ? 'Página web habilitada'
            : 'Página web deshabilitada');
    }

    public function edit()
    {
        $company = Company::getMainCompany();
        $web = $this->defaults();

        return view('website.settings', compact('company', 'web'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'meta_description' => 'nullable|string|max:300',
            'hero_title' => 'nullable|string|max:150',
            'hero_subtitle' => 'nullable|string|max:200',
            'hero_description' => 'nullable|string|max:2000',
            'hero_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'about_title' => 'nullable|string|max:150',
            'about_text' => 'nullable|string|max:5000',
            'about_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'features_title' => 'nullable|string|max:150',
            'feature_1_title' => 'nullable|string|max:100',
            'feature_1_text' => 'nullable|string|max:300',
            'feature_2_title' => 'nullable|string|max:100',
            'feature_2_text' => 'nullable|string|max:300',
            'feature_3_title' => 'nullable|string|max:100',
            'feature_3_text' => 'nullable|string|max:300',
            'catalog_title' => 'nullable|string|max:150',
            'gallery_title' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:250',
            'whatsapp' => 'nullable|string|max:50',
            'facebook' => 'nullable|string|max:250',
            'instagram' => 'nullable|string|max:250',
            'footer_text' => 'nullable|string|max:500',
            'primary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'template' => 'nullable|in:modern,elegant,minimal,classic,dark,tropical,chifa',
            'layout' => 'nullable|in:default,bento,split,masonry,hero-full,editorial',
            'font' => 'nullable|in:Poppins,Montserrat,Raleway,Playfair Display,Lora,Nunito',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'logo_height' => 'nullable|integer|min:32|max:120',
            'slide_1_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'slide_2_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'slide_3_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'slide_1_title' => 'nullable|string|max:150',
            'slide_1_text' => 'nullable|string|max:300',
            'slide_2_title' => 'nullable|string|max:150',
            'slide_2_text' => 'nullable|string|max:300',
            'slide_3_title' => 'nullable|string|max:150',
            'slide_3_text' => 'nullable|string|max:300',
        ]);

        $textKeys = [
            'meta_description', 'hero_title', 'hero_subtitle', 'hero_description', 'about_title', 'about_text',
            'features_title', 'feature_1_title', 'feature_1_text', 'feature_2_title', 'feature_2_text',
            'feature_3_title', 'feature_3_text',
            'catalog_title', 'gallery_title', 'phone', 'email', 'address', 'whatsapp', 'facebook', 'instagram',
            'footer_text', 'primary_color', 'secondary_color', 'template', 'layout', 'font',
            'slide_1_title', 'slide_1_text', 'slide_2_title', 'slide_2_text', 'slide_3_title', 'slide_3_text',
        ];

        foreach ($textKeys as $key) {
            Setting::setWeb($key, $validated[$key] ?? '');
        }

        Setting::setWeb('logo_height', (int) ($validated['logo_height'] ?? 56));

        Setting::setWeb('show_catalog', $request->boolean('show_catalog') ? '1' : '0');
        Setting::setWeb('show_prices', $request->boolean('show_prices') ? '1' : '0');
        Setting::setWeb('show_autopedido', $request->boolean('show_autopedido') ? '1' : '0');
        Setting::setWeb('slider_enabled', $request->boolean('slider_enabled') ? '1' : '0');

        // Imágenes: reemplazar, conservar o eliminar
        $imageFields = [
            'hero_image' => ['max' => 1600, 'quality' => 82],
            'about_image' => ['max' => 1200, 'quality' => 82],
            'logo' => ['max' => 600, 'quality' => 90],
            'slide_1_image' => ['fit' => [1600, 600], 'quality' => 82],
            'slide_2_image' => ['fit' => [1600, 600], 'quality' => 82],
            'slide_3_image' => ['fit' => [1600, 600], 'quality' => 82],
        ];

        foreach ($imageFields as $field => $config) {
            $current = Setting::web($field);

            if ($request->hasFile($field)) {
                if ($current) {
                    Storage::disk('public')->delete($current);
                }

                if (isset($config['fit'])) {
                    $optimizer = new ImageOptimizer();
                    Setting::setWeb($field, $optimizer->optimizeFit(
                        $request->file($field),
                        'website',
                        $config['fit'][0],
                        $config['fit'][1],
                        $config['quality']
                    ));
                } else {
                    $optimizer = new ImageOptimizer($config['max'], $config['quality']);
                    Setting::setWeb($field, $optimizer->optimize($request->file($field), 'website'));
                }
            } elseif ($request->boolean('remove_' . $field)) {
                if ($current) {
                    Storage::disk('public')->delete($current);
                }
                Setting::setWeb($field, '');
            }
        }

        return redirect()->route('website.edit')
            ->with('success', 'Configuración de la página web guardada correctamente.');
    }
}
