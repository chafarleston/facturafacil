<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\GreenterService;
use App\Services\SummaryService;
use Illuminate\Http\Request;

class SunatController extends Controller
{
    private function guard(Request $request): void
    {
        $ip = $request->ip();
        $fromLoopback = in_array($ip, ['127.0.0.1', '::1'], true);

        $expected = (string) env('INTERNAL_AUTH_TOKEN', '');
        $provided = (string) $request->header('X-Internal-Token', '');
        $tokenOk = $expected !== '' && hash_equals($expected, $provided);

        if (! $fromLoopback && ! $tokenOk) {
            abort(403);
        }
    }

    public function send(Request $request, Invoice $invoice)
    {
        $this->guard($request);

        if ($invoice->tipo_documento === 'NV') {
            return response()->json([
                'success' => false,
                'message' => 'Las notas de venta no se envían a SUNAT.',
                'sunat_estado' => $invoice->sunat_estado,
            ], 422);
        }

        if (in_array($invoice->sunat_estado, ['ACEPTADO', 'ENVIADO', 'ANULADO'], true)) {
            return response()->json([
                'success' => true,
                'message' => 'El comprobante ya fue procesado.',
                'sunat_estado' => $invoice->sunat_estado,
            ]);
        }

        $invoice->load(['company', 'customer', 'items']);

        try {
            if ($invoice->tipo_documento === '03') {
                $result = app(SummaryService::class)->sendBoletaToSummary($invoice);
            } else {
                $result = (new GreenterService())->sendInvoice($invoice);
            }

            return response()->json([
                'success' => $result['success'] ?? false,
                'message' => $result['description'] ?? 'Respuesta de SUNAT',
                'sunat_estado' => $invoice->fresh()->sunat_estado,
                'sunat_code' => $result['code'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar: '.$e->getMessage(),
                'sunat_estado' => $invoice->fresh()?->sunat_estado,
            ]);
        }
    }

    public function pdf(Request $request, Invoice $invoice)
    {
        $this->guard($request);

        $format = (string) $request->query('format', 'A4');
        $service = new GreenterService();
        $invoice->load(['company', 'customer', 'items']);

        $pdf = $format === '80mm'
            ? $service->generateTicketPdf($invoice)
            : $service->generatePdf($invoice);

        return response($pdf, 200)->header('Content-Type', 'application/pdf');
    }

    public function xml(Request $request, Invoice $invoice)
    {
        $this->guard($request);

        if ($invoice->xml_firmado) {
            return response($invoice->xml_firmado, 200)
                ->header('Content-Type', 'application/xml');
        }

        return response('XML no disponible', 404);
    }

    public function cdr(Request $request, Invoice $invoice)
    {
        $this->guard($request);

        $cdrPath = $invoice->cdr_path;

        if (! $cdrPath) {
            $name = $invoice->serie.'-'.str_pad($invoice->numero, 8, '0', STR_PAD_LEFT);
            foreach (['sunat/'.$name.'_cdr.zip', 'sunat/'.$name.'.zip'] as $candidate) {
                if (file_exists(storage_path('app/'.$candidate))) {
                    $cdrPath = $candidate;
                    break;
                }
            }
        }

        if ($cdrPath && file_exists(storage_path('app/'.$cdrPath))) {
            return response()->file(storage_path('app/'.$cdrPath));
        }

        return response('CDR no disponible', 404);
    }
}
