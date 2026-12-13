<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Services\GreenterService;
use App\Services\SummaryService;
use Illuminate\Console\Command;

class RetryPendingInvoices extends Command
{
    protected $signature = 'sunat:retry-pending
        {--type=all : Tipo de documento (01=factura, 03=boleta, all=todos)}
        {--pending-only : Reintentar solo PENDIENTE/ERROR (excluye RECHAZADO)}';
    protected $description = 'Reenvía facturas/boletas pendientes a SUNAT';

    public function handle()
    {
        $type = $this->option('type');

        // El ciclo automático usa --pending-only para no reintentar rechazados a diario.
        $estados = $this->option('pending-only')
            ? ['PENDIENTE', 'ERROR']
            : ['PENDIENTE', 'ERROR', 'RECHAZADO'];

        $query = Invoice::whereIn('sunat_estado', $estados)
            ->whereIn('tipo_documento', ['01', '03', '07', '08']);

        if ($type !== 'all') {
            $query->where('tipo_documento', $type);
        }

        // SUNAT: solo 3 días calendario desde la fecha de emisión (incluida).
        $limite = now()->subDays(Invoice::DIAS_PLAZO_ENVIO - 1)->toDateString();
        $omitidos = (clone $query)->whereDate('fecha_emision', '<', $limite)->count();

        if ($omitidos > 0) {
            $this->warn("Se omiten {$omitidos} documento(s) fuera del plazo de " . Invoice::DIAS_PLAZO_ENVIO . " días (emitidos antes del {$limite}).");
        }

        $invoices = $query->dentroDelPlazoEnvio()->get();

        if ($invoices->isEmpty()) {
            $this->info('No hay documentos pendientes');
            return 0;
        }

        $this->info("Procesando {$invoices->count()} documento(s)...");
        $sent = 0;
        $errors = 0;

        foreach ($invoices as $invoice) {
            $this->line("  {$invoice->full_number} ({$invoice->tipo_documento})... ");

            if ($invoice->tipo_documento === '03') {
                $summaryService = new SummaryService();
                $result = $summaryService->sendBoletaToSummary($invoice);
            } elseif ($invoice->tipo_documento === '01') {
                $greenterService = new GreenterService();
                $result = $greenterService->sendInvoice($invoice);
            } elseif (in_array($invoice->tipo_documento, ['07', '08'], true)) {
                $result = (new SummaryService())->retryNote($invoice);
            } else {
                $this->warn("Tipo no soportado: {$invoice->tipo_documento}");
                continue;
            }

            if ($result['success']) {
                $this->info("✅ Enviado");
                $sent++;
            } else {
                $this->warn("⚠️ {$result['description']}");
                $errors++;
            }
        }

        $this->info("Resultado: {$sent} enviados, {$errors} con errores");
        return $errors > 0 ? 1 : 0;
    }
}
