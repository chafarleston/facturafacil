<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Serie;
use App\Services\GreenterService;
use App\Services\InventoryService;
use App\Services\SunatCustomerStatusService;
use App\Services\SummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use NumberFormatter;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('permission', 'view_invoices');
        $companyId = $request->company_id ?? \App\Models\Company::getMainCompany()->id;
        $tipoDocumento = $request->type;
        
        $query = Invoice::with(['customer', 'company'])
            ->where('company_id', $companyId);
        
        if ($tipoDocumento) {
            $query->where('tipo_documento', $tipoDocumento);
        }
        
        $invoices = $query
            ->orderBy('fecha_emision', 'desc')
            ->orderByRaw('COALESCE(hora_emision, "00:00:00") desc')
            ->orderBy('serie', 'desc')
            ->orderBy('numero', 'desc')
            ->paginate(15);

        return view('invoices.index', compact('invoices', 'companyId', 'tipoDocumento'));
    }

    public function create(Request $request)
    {
        $this->authorize('permission', 'create_invoices');
        $mainCompany = \App\Models\Company::getMainCompany();
        if (!$mainCompany) {
            abort(400, 'No hay empresa principal configurada');
        }
        
        $companyId = $mainCompany->id;
        
        $cajaAbierta = \App\Models\CashRegister::where('company_id', $companyId)
            ->where('estado', 'ABIERTA')
            ->where('user_id', auth()->id())
            ->first();
            
        if (!$cajaAbierta) {
            return redirect()->route('cashregisters.index')
                ->with('error', 'No se pueden generar ventas mientras no haya apertura de caja');
        }
        
        $company = $mainCompany;
        $customers = Customer::where('company_id', $companyId)->where('estado', 'ACTIVO')->get();
        $products = Product::where('estado', 'ACTIVO')->select('id', 'codigo', 'codigo_barras', 'descripcion', 'precio', 'stock')->get();
        $series = Serie::where('company_id', $companyId)->where('estado', 'ACTIVO')->get();

        return view('invoices.create', compact('company', 'customers', 'products', 'series'));
    }

    public function store(Request $request, SunatCustomerStatusService $statusService)
    {
        $this->authorize('permission', 'create_invoices');
        $itemsInput = $request->input('items');
        
        $itemsArray = [];
        
        if (is_array($itemsInput)) {
            foreach ($itemsInput as $idx => $item) {
                if (is_string($item)) {
                    $itemsArray[] = json_decode($item, true);
                } else {
                    $itemsArray[] = $item;
                }
            }
        }

        $tipoDoc = $request->tipo_documento;
        
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'tipo_documento' => 'required|in:01,03,NV',
            'serie_id' => 'required|exists:series,id',
            'fecha_emision' => 'required|date',
            'metodo_pago' => 'nullable|string|max:50',
            'referencia_pago' => 'nullable|string|max:100',
        ], [
            'company_id.required' => 'Falta company_id',
            'tipo_documento.required' => 'Falta tipo de documento',
            'serie_id.required' => 'Falta serie',
            'fecha_emision.required' => 'Falta fecha',
        ]);

        $customerId = $request->customer_id;
        
        if (!$customerId || empty($customerId)) {
            $customerData = $request->input('customer_data', []);
            if (empty($customerData['documento_numero']) || empty($customerData['nombre'])) {
                return back()->withErrors(['customer' => 'Ingrese datos del cliente']);
            }
            
            $docNumero = $customerData['documento_numero'];
            $docTipo = $customerData['documento_tipo'] ?? '1';
            
            if ($tipoDoc === '01') {
                if (strlen($docNumero) !== 11) {
                    return back()->withErrors(['customer' => 'Las facturas requieren RUC de 11 dígitos']);
                }
                if ($docTipo !== '6') {
                    return back()->withErrors(['customer' => 'Las facturas requieren tipo de documento RUC (6)']);
                }
            }
            
            $error = $statusService->customerValidationError($docTipo, $docNumero);
            if ($error) {
                return back()->withErrors(['customer' => $error]);
            }

            $customer = Customer::create([
                'company_id' => $validated['company_id'],
                'documento_tipo' => $docTipo,
                'documento_numero' => $docNumero,
                'nombre' => $customerData['nombre'],
                'direccion' => $customerData['direccion'] ?? '',
                'ubigeo' => $customerData['ubigeo'] ?? null,
                'estado' => 'ACTIVO',
            ]);

            $statusService->syncCustomer($customer);

            $customerId = $customer->id;
        } else {
            $customer = Customer::find($customerId);

            if (!$customer) {
                return back()->withErrors(['customer' => 'Cliente no encontrado']);
            }

            if ($tipoDoc === '01') {
                $docNumero = $customer->documento_numero;
                $docTipo = $customer->documento_tipo;
                if (strlen($docNumero) !== 11) {
                    return back()->withErrors(['customer' => 'Las facturas requieren RUC de 11 dígitos']);
                }
                if ($docTipo !== '6') {
                    return back()->withErrors(['customer' => 'Las facturas requieren tipo de documento RUC (6)']);
                }
            }

            $error = $statusService->billingValidationError((string) $tipoDoc, $customer);
            if ($error) {
                return back()->withErrors(['customer' => $error]);
            }
        }

        if (empty($itemsArray)) {
            return back()->withErrors(['items' => 'Agregue productos']);
        }

        $company = Company::findOrFail($validated['company_id']);
        $serie = Serie::findOrFail($validated['serie_id']);
        $numero = $serie->getNextNumber();

        $subtotal = 0;
        $igvTotal = 0;
        $itemsData = [];

        foreach ($itemsArray as $item) {
            $product = Product::findOrFail($item['product_id']);
            
            // El precio que ingresa el usuario puede venir como Con IGV o Sin IGV. Preferimos Con IGV si proviene.
            $precioConIgv = $item['precio_con_igv'] ?? $item['precio'] ?? 0;
            $precioVenta = round($item['cantidad'] * $precioConIgv, 2);
            $igvRate = $company->getIgvRate();
            $base = round($precioVenta / (1 + $igvRate), 2);
            $igv = round($precioVenta - $base, 2);
            
            $subtotal += $base;
            $igvTotal += $igv;

            $itemsData[] = [
                'product_id' => $product->id,
                'codigo' => $product->codigo,
                'descripcion' => $product->descripcion,
                'cantidad' => $item['cantidad'],
                'umedida' => $product->umedida_codigo,
                'precio_unitario' => $precioConIgv, // Precio con IGV
                'precio_venta' => $precioVenta,
                'igv' => $igv,
                'tipo_afectacion' => $product->tipo_afectacion,
                'igv_percent' => $product->igv_percent,
            ];
        }
        
        // Redondear totales finales
        $subtotal = round($subtotal, 2);
        $igvTotal = round($igvTotal, 2);
        $total = round($subtotal + $igvTotal, 2);
        
        $formatter = new NumberFormatter('es', NumberFormatter::SPELLOUT);
        $totalLetras = ucfirst($formatter->formatCurrency($total, 'PEN'));

        $excludeFromTotals = (isset($validated['tipo_documento']) && $validated['tipo_documento'] === 'NV');
        $invoice = Invoice::create([
            'company_id' => $validated['company_id'],
            'customer_id' => $customerId,
            'tipo_documento' => $validated['tipo_documento'],
            'serie' => $serie->serie,
            'numero' => $numero,
            'fecha_emision' => $validated['fecha_emision'],
            'hora_emision' => now()->format('H:i:s'),
            'moneda' => $validated['moneda'] ?? 'PEN',
            'gravado' => $subtotal,
            'subtotal' => $subtotal,
            'igv' => $igvTotal,
            'total' => $total,
            'total_letras' => $totalLetras,
            'sunat_estado' => 'PENDIENTE',
            'exclude_from_totals' => $excludeFromTotals,
            'metodo_pago' => $request->metodo_pago ?? 'EFECTIVO',
            'referencia_pago' => $request->referencia_pago,
        ]);

        foreach ($itemsData as $item) {
            $invoice->items()->create($item);
        }

        // El stock se descuenta al concretar la venta, no al seleccionar productos.
        DB::transaction(function () use ($itemsArray, $invoice) {
            $inventory = app(InventoryService::class);

            foreach ($itemsArray as $item) {
                $product = Product::with('components.component')->find($item['product_id']);
                if (!$product) {
                    continue;
                }

                if ($product->is_composite) {
                    foreach ($product->components as $component) {
                        if ($component->component) {
                            $inventory->sale(
                                $component->component,
                                (float) $component->quantity * (float) $item['cantidad'],
                                $invoice,
                                'Venta ' . $invoice->full_number . ' - ' . $product->descripcion
                            );
                        }
                    }
                } else {
                    $inventory->sale(
                        $product,
                        (float) $item['cantidad'],
                        $invoice,
                        'Venta ' . $invoice->full_number
                    );
                }
            }
        });

        $serie->incrementNumber();

        // Compute and save hash for data integrity
        $hashSource = json_encode([
            'serie' => $serie->serie,
            'numero' => $numero,
            'fecha_emision' => $validated['fecha_emision'],
            'subtotal' => $subtotal,
            'igv' => $igvTotal,
            'total' => $total,
            'customer' => $customerId,
        ]);
        $hash = hash('sha256', $hashSource);
        $invoice->update(['codigo_hash' => $hash]);

        $invoice->load('customer');

        // Envío inmediato: solo facturas (01) se envían al momento; boletas van al Resumen Diario (09:00)
        $sunatResult = null;
        if ($tipoDoc === '01') {
            try {
                $sunatResult = (new \App\Services\GreenterService())->sendInvoice($invoice->fresh());
            } catch (\Exception $e) {
                \Log::error('Manual envío inmediato factura error: ' . $e->getMessage());
                $sunatResult = ['success' => false, 'code' => 'EXCEPTION', 'description' => $e->getMessage()];
            }
        }

        $autoPrint = false;

        $responseData = [
            'success' => true,
            'invoice' => [
                'id' => $invoice->id,
                'full_number' => $invoice->full_number,
                'numero' => $invoice->numero,
                'tipo_documento' => $invoice->tipo_documento,
                'serie' => $invoice->serie,
                'fecha_emision' => $invoice->fecha_emision,
                'total' => $invoice->total,
                'metodo_pago' => $invoice->metodo_pago,
                'referencia_pago' => $invoice->referencia_pago,
                'customer_name' => $invoice->customer ? $invoice->customer->nombre : 'Cliente Varios',
                'sunat' => $sunatResult,
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json($responseData);
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Documento creado: ' . $invoice->full_number)
            ->with('sunat_sent', $sunatResult)
            ->with('auto_print', $autoPrint);
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('permission', 'view_invoices');
        $invoice->load(['company', 'customer', 'items']);
        return view('invoices.show', compact('invoice'));
    }

    // Ensure PDF generation uses proper PDF headers
    public function generatePdf(Invoice $invoice)
    {
        $this->authorize('permission', 'view_invoices');
        $greenterService = new \App\Services\GreenterService();
        $pdfContent = $greenterService->generatePdf($invoice);
        return response($pdfContent)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="factura-' . $invoice->full_number . '.pdf"');
    }

    public function generateTicketPdf(Invoice $invoice)
    {
        $this->authorize('permission', 'view_invoices');
        $greenterService = new \App\Services\GreenterService();
        $pdfContent = $greenterService->generateTicketPdf($invoice);
        return response($pdfContent)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="ticket-' . $invoice->full_number . '.pdf"');
    }

    public function downloadXml(Invoice $invoice)
    {
        $this->authorize('permission', 'view_invoices');
        if ($invoice->xml_firmado) {
            $filename = $invoice->serie . '-' . str_pad($invoice->numero, 8, '0', STR_PAD_LEFT) . '.xml';
            return response()->make($invoice->xml_firmado, 200, [
                'Content-Type' => 'application/xml',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ]);
        }
        
        return back()->with('error', 'XML no disponible');
    }

    public function downloadPdf(Invoice $invoice)
    {
        return response()->download(storage_path('app/' . $invoice->pdf_path));
    }

    public function downloadCdr(Invoice $invoice)
    {
        $this->authorize('permission', 'view_invoices');
        // Check database cdr_path
        $cdrPath = $invoice->cdr_path;

        // Boletas: el CDR pertenece al Resumen Diario (mismo ticket)
        if (!$cdrPath && $invoice->sunat_code) {
            $summary = \App\Models\SummaryDocument::where('ticket', $invoice->sunat_code)->first();
            $cdrPath = $summary?->cdr_path;
        }

        // If not in DB, check common locations
        if (!$cdrPath) {
            $filename = $invoice->serie . '-' . str_pad($invoice->numero, 8, '0', STR_PAD_LEFT);
            
            // Try multiple file patterns
            $possibleFiles = [
                'sunat/' . $filename . '_cdr.zip',
                'sunat/' . $filename . '.zip',
            ];
            
            foreach ($possibleFiles as $path) {
                if (file_exists(storage_path('app/' . $path))) {
                    $cdrPath = $path;
                    break;
                }
            }
        }
        
        if ($cdrPath && file_exists(storage_path('app/' . $cdrPath))) {
            return response()->download(storage_path('app/' . $cdrPath));
        }
        
        return back()->with('error', 'CDR no disponible. El entorno beta de SUNAT no siempre retorna CDR.');
    }

    public function sendToSunat(Invoice $invoice)
    {
        $this->authorize('permission', 'send_sunat');
        // Nota de Venta no se envía a SUNAT
        if (isset($invoice->tipo_documento) && $invoice->tipo_documento === 'NV') {
            return back()->with('success', 'Nota de Venta no se envía a SUNAT');
        }

        // Evitar reenvío: si ya fue enviado o anulado, SUNAT rechaza duplicados
        if (in_array($invoice->sunat_estado, ['ACEPTADO', 'ENVIADO', 'ANULADO'])) {
            return back()->with('error', 'El comprobante ya fue enviado o anulado (' . $invoice->sunat_estado . '). No se reenvía a SUNAT.');
        }
        // Boletas se envían mediante Resumen Diario
        if ($invoice->tipo_documento === '03') {
            try {
                $summaryService = new SummaryService();
                $response = $summaryService->sendBoletaToSummary($invoice);

                if ($response['success']) {
                    return back()->with('success', 'Boleta enviada a SUNAT mediante resumen diario. Ticket: ' . ($response['ticket'] ?? ''));
                } else {
                    return back()->with('error', 'Error SUNAT: ' . ($response['description'] ?? 'Error desconocido'));
                }
            } catch (\Exception $e) {
                \Log::error('Error sending boleta to SUNAT: ' . $e->getMessage());
                return back()->with('error', 'Error al enviar boleta a SUNAT: ' . $e->getMessage());
            }
        }

        // Facturas se envían individualmente
        try {
            \Log::info('Sending to SUNAT via Greenter', ['invoice' => $invoice->full_number, 'company' => $invoice->company->ruc]);
            
            $greenterService = new GreenterService();
            $response = $greenterService->sendInvoice($invoice);
            
            \Log::info('SUNAT response', $response);
            
            if ($response['success']) {
                return back()->with('success', 'Documento enviado a SUNAT. Código: ' . ($response['code'] ?? ''));
            } else {
                return back()->with('error', 'Error SUNAT: ' . ($response['description'] ?? 'Error desconocido'));
            }
        } catch (\Exception $e) {
            \Log::error('Error sending to SUNAT: ' . $e->getMessage());
            return back()->with('error', 'Error al enviar a SUNAT: ' . $e->getMessage());
        }
    }

    
    
    public function destroy(Request $request, Invoice $invoice)
    {
        $this->authorize('permission', 'send_sunat');
        $restoreStock = $request->boolean('restore_stock');

        try {
            // Boletas se anulan mediante Resumen Diario
            if ($invoice->tipo_documento === '03') {
                $summaryService = new SummaryService();
                $result = $summaryService->voidBoleta($invoice);

                if ($result['success'] && $restoreStock) {
                    app(InventoryService::class)->restoreSale($invoice, null, 'Reposición por baja de boleta');
                }

                if ($result['success']) {
                    return back()->with('success', 'Boleta anulada vía resumen diario. Ticket: ' . ($result['ticket'] ?? ''));
                } else {
                    return back()->with('error', 'Error al anular boleta: ' . ($result['description'] ?? 'Error desconocido'));
                }
            }

            // Facturas se anulan mediante Comunicación de Baja
            $greenterService = new GreenterService();
            $result = $greenterService->voidInvoice($invoice);
            
            if ($result['success'] && $restoreStock) {
                app(InventoryService::class)->restoreSale($invoice, null, 'Reposición por baja de factura');
            }

            if ($result['success']) {
                return back()->with('success', 'Documento dado de baja en SUNAT. Código: ' . ($result['code'] ?? ''));
            } else {
                return back()->with('error', 'Error al dar de baja: ' . ($result['description'] ?? 'Error desconocido'));
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Error al dar de baja: ' . $e->getMessage());
        }
    }
    
    public function creditNoteForm(Invoice $invoice)
    {
        $this->authorize('permission', 'send_sunat');
        return view('invoices.credit-note', compact('invoice'));
    }

    // Nota de Venta impresiones
    public function printNvA4(Invoice $invoice)
    {
        $this->authorize('permission', 'view_invoices');
        if ($invoice->tipo_documento !== 'NV') {
            abort(404);
        }
        return view('invoices.print_nv_a4', compact('invoice'));
    }

    public function printNvTicket(Invoice $invoice)
    {
        $this->authorize('permission', 'view_invoices');
        if ($invoice->tipo_documento !== 'NV') {
            abort(404);
        }
        return view('invoices.print_nv_ticket', compact('invoice'));
    }

    public function nvIndex(Request $request)
    {
        // Use the existing index but force NV filter
        $request->merge(['type' => 'NV']);
        return $this->index($request);
    }
    
    public function sendCreditNote(Request $request, Invoice $invoice)
    {
        $this->authorize('permission', 'send_sunat');
        $request->validate([
            'motivo' => 'required',
            'descripcion' => 'required'
        ]);
        
        try {
            $greenterService = new GreenterService();
            $result = $greenterService->sendCreditNote($invoice, $request->motivo, $request->descripcion);
            
            if ($result['success'] && $request->boolean('restore_stock')) {
                app(InventoryService::class)->restoreSale($invoice, null, 'Reposición por nota de crédito');
            }

            if ($result['success']) {
                return redirect()->route('invoices.index')
                    ->with('success', 'Nota de crédito generada. Ref: ' . ($result['note_number'] ?? ''));
            } else {
                return back()->with('error', 'Error al generar nota: ' . ($result['description'] ?? 'Error desconocido'));
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function debitNoteForm(Invoice $invoice)
    {
        $this->authorize('permission', 'send_sunat');
        return view('invoices.debit-note', compact('invoice'));
    }

    public function sendDebitNote(Request $request, Invoice $invoice)
    {
        $this->authorize('permission', 'send_sunat');
        $request->validate([
            'motivo' => 'required',
            'descripcion' => 'required'
        ]);
        
        try {
            $greenterService = new GreenterService();
            $result = $greenterService->sendDebitNote($invoice, $request->motivo, $request->descripcion);
            
            if ($result['success']) {
                return redirect()->route('invoices.index')
                    ->with('success', 'Nota de débito generada. Ref: ' . ($result['note_number'] ?? ''));
            } else {
                return back()->with('error', 'Error al generar nota: ' . ($result['description'] ?? 'Error desconocido'));
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
}
