<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductLabelTemplate;
use App\Services\ProductLabelService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductLabelController extends Controller
{
    public function __construct(private ProductLabelService $labelService)
    {
    }

    // Formulario para elegir productos, medida y formato de impresión.
    public function index(Request $request)
    {
        $company = Company::getMainCompany() ?? Company::first();
        $companyId = $request->get('company_id') ?? $company?->id;

        $categories = Category::where('company_id', $companyId)
            ->whereIn('estado', ['ACTIVO', 'ACT'])
            ->orderBy('nombre')
            ->get();

        $products = Product::with('category')
            ->where('company_id', $companyId)
            ->where('estado', 'ACTIVO')
            ->orderBy('descripcion')
            ->get();

        $sizes = $this->labelService->sizes();
        $modes = $this->labelService->modes();

        $layouts = [];
        foreach ($sizes as $sizeKey => $size) {
            $layouts[$sizeKey] = $this->labelService->defaultLayout($size);
        }

        $sample = $products->first();
        $sampleCode = $sample ? trim((string) ($sample->codigo_barras ?: $sample->codigo)) : '7501234567968';
        $preview = [
            'descripcion' => $sample?->descripcion ?: 'Producto de ejemplo',
            'precio' => 'S/ ' . number_format((float) ($sample?->precio ?? 12.5), 2),
            'barcode_text' => $sampleCode ?: '7501234567968',
            'barcode_image' => $this->labelService->previewBarcodeDataUri($sampleCode ?: '7501234567968'),
        ];

        $templates = ProductLabelTemplate::where('company_id', $companyId)
            ->orderBy('size_key')
            ->orderBy('nombre')
            ->get()
            ->map(fn ($template) => [
                'id' => $template->id,
                'nombre' => $template->nombre,
                'size_key' => $template->size_key,
                'layout_json' => $template->layout_json,
                'es_predeterminada' => (bool) $template->es_predeterminada,
            ])
            ->values();

        $oldInput = session()->hasOldInput();

        return view('products.labels.index', compact('companyId', 'categories', 'products', 'sizes', 'modes', 'layouts', 'preview', 'templates', 'oldInput'));
    }

    // Genera el PDF de etiquetas (vista previa en línea o descarga).
    public function pdf(Request $request)
    {
        $validated = $request->validate([
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'integer',
            'copies' => 'nullable|array',
            'copies.*' => 'nullable|integer|min:1|max:500',
            'tamano' => ['required', Rule::in(array_keys($this->labelService->sizes()))],
            'formato' => ['required', Rule::in(array_keys($this->labelService->modes()))],
            'modo_edicion' => 'nullable|boolean',
            'escala_texto' => 'nullable|numeric|min:0.5|max:1.5',
            'escala_codigo' => 'nullable|numeric|min:0.5|max:1.5',
            'texto_extra' => 'nullable|string|max:80',
            'modo_grafico' => 'nullable|boolean',
            'diseno' => 'nullable|string|max:8000',
            'accion' => 'nullable|in:ver,descargar',
        ]);

        $company = Company::getMainCompany() ?? Company::first();
        if (!$company) {
            return back()->withInput()->with('error', 'No hay empresa configurada.');
        }

        $products = Product::where('company_id', $company->id)
            ->where('estado', 'ACTIVO')
            ->whereIn('id', $validated['product_ids'])
            ->orderBy('descripcion')
            ->get();

        if ($products->isEmpty()) {
            return back()->withInput()->with('error', 'Seleccione al menos un producto activo para generar etiquetas.');
        }

        $copies = $validated['copies'] ?? [];
        $edition = [];
        if ($request->boolean('modo_edicion')) {
            $edition = [
                'escala_texto' => (float) ($validated['escala_texto'] ?? 1),
                'escala_codigo' => (float) ($validated['escala_codigo'] ?? 1),
                'texto_extra' => $validated['texto_extra'] ?? '',
            ];
        }

        $layout = null;
        if ($request->boolean('modo_grafico')) {
            $decoded = json_decode((string) ($validated['diseno'] ?? ''), true);
            if (!is_array($decoded)) {
                return back()->withInput()->with('error', 'El diseño de la etiqueta no es válido. Vuelva a abrir el editor gráfico.');
            }
            $layout = $decoded;
        }

        try {
            $result = $this->labelService->generatePdf(
                $products,
                $copies,
                $validated['tamano'],
                $validated['formato'],
                $edition,
                $layout
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            \Log::error('Error generando etiquetas: ' . $e->getMessage());
            return back()->withInput()->with('error', 'No se pudieron generar las etiquetas: ' . $e->getMessage());
        }

        $filename = 'etiquetas_' . now()->format('Ymd_His') . '.pdf';
        $disposition = ($validated['accion'] ?? 'ver') === 'descargar' ? 'attachment' : 'inline';

        return response($result['pdf'], 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', $disposition . '; filename="' . $filename . '"');
    }
}
