<?php

namespace App\Http\Controllers;

use App\Models\SummaryDocument;
use App\Services\GreenterService;
use App\Services\SummaryService;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('permission', 'send_sunat');
        $status = $request->get('status', '');
        $companyId = $request->get('company_id', \App\Models\Company::getMainCompany()->id);

        $summaries = SummaryDocument::where('company_id', $companyId)
            ->byStatus($status)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $pendingCount = SummaryDocument::where('company_id', $companyId)
            ->pending()
            ->count();

        // Envíos individuales (facturas, boletas, NC, ND)
        $individualSends = \App\Models\Invoice::where('company_id', $companyId)
            ->whereIn('sunat_estado', ['ACEPTADO', 'RECHAZADO', 'ENVIADO', 'ANULADO', 'PENDIENTE'])
            ->orderBy('updated_at', 'desc')
            ->limit(50)
            ->get();

        return view('sunat-summaries.index', compact('summaries', 'status', 'pendingCount', 'companyId', 'individualSends'));
    }

    public function checkStatus(SummaryDocument $summary)
    {
        $this->authorize('permission', 'send_sunat');
        if (!$summary->ticket) {
            return back()->with('error', 'Este resumen no tiene ticket asignado');
        }

        try {
            $summaryService = new SummaryService();
            $result = $summaryService->checkTicketStatus($summary->ticket);

            if ($result['success']) {
                return redirect()->route('sunat-summaries.index')
                    ->with('success', 'Resumen ' . $summary->correlativo . ' aceptado por SUNAT');
            } else {
                return redirect()->route('sunat-summaries.index')
                    ->with('info', 'Resumen ' . $summary->correlativo . ': ' . $result['description']);
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function downloadCdr(SummaryDocument $summary)
    {
        $this->authorize('permission', 'send_sunat');

        if (!$summary->cdr_path || !\Storage::exists($summary->cdr_path)) {
            if ($summary->ticket && $summary->sunat_estado === 'ENVIADO') {
                (new SummaryService())->checkTicketStatus($summary->ticket);
                $summary->refresh();
            }
        }

        if ($summary->cdr_path && \Storage::exists($summary->cdr_path)) {
            return \Storage::download($summary->cdr_path);
        }

        return back()->with('error', 'CDR no disponible para este resumen.');
    }

    public function checkAllPending()
    {
        $this->authorize('permission', 'send_sunat');
        try {
            $summaryService = new SummaryService();
            $pending = SummaryDocument::pending()->whereNotNull('ticket')->get();

            if ($pending->isEmpty()) {
                return redirect()->route('sunat-summaries.index')
                    ->with('info', 'No hay resúmenes pendientes');
            }

            $aceptados = 0;
            $errores = 0;

            foreach ($pending as $summary) {
                $result = $summaryService->checkTicketStatus($summary->ticket);
                if ($result['success']) {
                    $aceptados++;
                } else {
                    $errores++;
                }
            }

            return redirect()->route('sunat-summaries.index')
                ->with('success', "Procesados: {$pending->count()} | Aceptados: {$aceptados} | Pendientes: {$errores}");
        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function retryPending(GreenterService $greenterService, SummaryService $summaryService)
    {
        $this->authorize('permission', 'send_sunat');

        $base = \App\Models\Invoice::reintentableSunat()
            ->whereIn('tipo_documento', ['01', '03', '07', '08']);

        // Los demás RECHAZADO no entran al reintento masivo (se reenvían individualmente).
        $rechazados = \App\Models\Invoice::where('sunat_estado', 'RECHAZADO')
            ->whereIn('tipo_documento', ['01', '03', '07', '08'])
            ->where(function ($q) {
                $q->where('sunat_code', '!=', \App\Models\Invoice::CODIGO_ERROR_PERFIL)->orWhereNull('sunat_code');
            })
            ->count();

        $limite = now()->subDays(\App\Models\Invoice::DIAS_PLAZO_ENVIO - 1)->toDateString();

        $omitidos = (clone $base)
            ->whereDate('fecha_emision', '<', $limite)
            ->where(function ($q) {
                $q->where('sunat_code', '!=', \App\Models\Invoice::CODIGO_ERROR_PERFIL)->orWhereNull('sunat_code');
            })
            ->count();

        $invoices = $base->dentroDelPlazoOErrorPerfil()->get();

        if ($invoices->isEmpty()) {
            return redirect()->route('sunat-summaries.index')
                ->with('info', 'No hay documentos pendientes dentro del plazo de 3 días'
                    . ($omitidos > 0 ? " ({$omitidos} fuera del plazo)" : '')
                    . ($rechazados > 0 ? " | {$rechazados} rechazado(s) se reenvían desde el comprobante" : '')
                    . ' | Los 0111 (perfil SOL) sí se reintentan fuera del plazo');
        }

        $sent = 0;
        $errors = 0;
        $messages = [];

        foreach ($invoices as $invoice) {
            if ($invoice->tipo_documento === '03') {
                $result = $summaryService->sendBoletaToSummary($invoice);
            } elseif (in_array($invoice->tipo_documento, ['07', '08'], true)) {
                $result = $summaryService->retryNote($invoice);
            } else {
                $result = $greenterService->sendInvoice($invoice);
            }

            if ($result['success']) {
                $sent++;
            } else {
                $errors++;
                $messages[] = "{$invoice->full_number}: {$result['description']}";
            }
        }

        $msg = "{$sent} enviado(s), {$errors} con error(es)";
        if ($omitidos > 0) {
            $msg .= " | {$omitidos} omitido(s) por estar fuera del plazo de 3 días";
        }
        if ($rechazados > 0) {
            $msg .= " | {$rechazados} rechazado(s) no se reintentan aquí: reenvíelos desde el comprobante";
        }
        if (!empty($messages)) {
            $msg .= ' | ' . implode(' | ', array_slice($messages, 0, 3));
        }

        return redirect()->route('sunat-summaries.index')
            ->with($errors > 0 ? 'warning' : 'success', $msg);
    }

    public function sendDaily(SummaryService $summaryService)
    {
        $this->authorize('permission', 'send_sunat');
        $result = $summaryService->sendDailySummary(true);

        if ($result['success']) {
            return redirect()->route('sunat-summaries.index')
                ->with('success', $result['description']);
        }

        return redirect()->route('sunat-summaries.index')
            ->with('info', $result['description']);
    }
}
