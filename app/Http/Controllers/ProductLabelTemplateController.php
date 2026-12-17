<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\ProductLabelTemplate;
use App\Services\ProductLabelService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductLabelTemplateController extends Controller
{
    public function __construct(private ProductLabelService $labelService)
    {
    }

    // Guarda una nueva plantilla de etiqueta para la empresa principal.
    public function store(Request $request)
    {
        return $this->saveTemplate($request, null);
    }

    // Actualiza una plantilla existente de la empresa principal.
    public function update(Request $request, ProductLabelTemplate $productLabelTemplate)
    {
        $this->ensureCompany($productLabelTemplate);

        return $this->saveTemplate($request, $productLabelTemplate);
    }

    // Elimina una plantilla de la empresa principal.
    public function destroy(Request $request, ProductLabelTemplate $productLabelTemplate)
    {
        $this->ensureCompany($productLabelTemplate);
        $sizeKey = $productLabelTemplate->size_key;
        $productLabelTemplate->delete();

        $message = 'Plantilla eliminada correctamente.';
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route('products.labels.index', ['tamano' => $sizeKey])->with('success', $message);
    }

    private function saveTemplate(Request $request, ?ProductLabelTemplate $template)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:80',
            'size_key' => ['required', Rule::in(array_keys($this->labelService->sizes()))],
            'diseno' => 'required|string|max:8000',
            'es_predeterminada' => 'nullable|boolean',
        ]);

        $company = Company::getMainCompany() ?? Company::first();
        if (!$company) {
            return $this->errorResponse($request, 'No hay empresa configurada.');
        }

        $decoded = json_decode((string) $validated['diseno'], true);
        if (!is_array($decoded)) {
            return $this->errorResponse($request, 'El diseño de la etiqueta no es válido.');
        }

        $size = $this->labelService->getSize($validated['size_key']);
        $layout = $this->labelService->normalizeLayout($decoded, $size);
        $nombre = trim($validated['nombre']);
        $esPredeterminada = $request->boolean('es_predeterminada');

        $duplicateQuery = ProductLabelTemplate::where('company_id', $company->id)
            ->where('size_key', $validated['size_key'])
            ->where('nombre', $nombre);

        if ($template) {
            $duplicateQuery->where('id', '!=', $template->id);
        }

        if ($duplicateQuery->exists()) {
            return $this->errorResponse($request, 'Ya existe una plantilla con ese nombre para esta medida.');
        }

        $template = $template ?: new ProductLabelTemplate(['company_id' => $company->id]);
        $isNew = !$template->exists;

        if ($esPredeterminada) {
            ProductLabelTemplate::where('company_id', $company->id)
                ->where('size_key', $validated['size_key'])
                ->when($template->exists, fn ($query) => $query->where('id', '!=', $template->id))
                ->update(['es_predeterminada' => false]);
        }

        $template->fill([
            'nombre' => $nombre,
            'size_key' => $validated['size_key'],
            'layout_json' => $layout,
            'es_predeterminada' => $esPredeterminada,
        ]);
        $template->save();
        $template->refresh();

        $message = $isNew ? 'Plantilla guardada correctamente.' : 'Plantilla actualizada correctamente.';
        $payload = [
            'success' => true,
            'message' => $message,
            'template' => [
                'id' => $template->id,
                'nombre' => $template->nombre,
                'size_key' => $template->size_key,
                'layout_json' => $template->layout_json,
                'es_predeterminada' => $template->es_predeterminada,
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return redirect()->route('products.labels.index', ['tamano' => $template->size_key])->with('success', $message);
    }

    private function ensureCompany(ProductLabelTemplate $template): void
    {
        $company = Company::getMainCompany() ?? Company::first();
        if (!$company || (int) $template->company_id !== (int) $company->id) {
            abort(404);
        }
    }

    private function errorResponse(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return back()->withInput()->with('error', $message);
    }
}
