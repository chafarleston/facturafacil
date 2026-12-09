<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\CostaRicaInvoiceService;
use Illuminate\Http\Request;
use Throwable;

/**
 * Endpoints para emitir comprobantes electrónicos de Costa Rica (Hacienda v4.4)
 * a través del microservicio Node, sin alterar el flujo SUNAT existente.
 */
class CostaRicaInvoiceController extends Controller
{
    public function preparar(Request $request, CostaRicaInvoiceService $service)
    {
        $this->authorize('permission', 'create_invoices');

        $data = $request->validate([
            'comprobante' => 'required|array',
        ]);

        try {
            return response()->json($service->preparar($data['comprobante']));
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function emitir(Request $request, CostaRicaInvoiceService $service)
    {
        $this->authorize('permission', 'create_invoices');

        $data = $request->validate([
            'comprobante' => 'nullable|array|required_without:invoice_id',
            'invoice_id' => 'nullable|integer|exists:invoices,id|required_without:comprobante',
            'overrides' => 'nullable|array',
        ]);

        try {
            if (!empty($data['invoice_id'])) {
                $invoice = Invoice::findOrFail($data['invoice_id']);
                $overrides = $data['overrides'] ?? $data['comprobante'] ?? [];
                return response()->json($service->emitirInvoice($invoice, $overrides));
            }

            return response()->json($service->emitir($data['comprobante']));
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function emitirInvoice(Invoice $invoice, Request $request, CostaRicaInvoiceService $service)
    {
        $this->authorize('permission', 'create_invoices');

        try {
            return response()->json($service->emitirInvoice($invoice, $request->input('overrides', [])));
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function estado(Invoice $invoice, CostaRicaInvoiceService $service)
    {
        $this->authorize('permission', 'view_invoices');

        try {
            return response()->json($service->estadoInvoice($invoice));
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }
}
