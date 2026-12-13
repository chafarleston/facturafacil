<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\SunatCustomerStatusService;
use App\Services\SunatPadronService;
use App\Services\SunatPadronUpdateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class SunatPadronController extends Controller
{
    public function index(SunatPadronUpdateService $updateService)
    {
        $padronInfo = $this->getPadronInfo();
        $syncInfo = $this->getSyncInfo();
        $updateStatus = $updateService->status();

        return view('sunat-padron.index', compact('padronInfo', 'syncInfo', 'updateStatus'));
    }

    public function downloadInfo(): RedirectResponse
    {
        return redirect()->route('sunat-padron.index')
            ->with('error', 'Para actualizar el padrón use el botón "Actualizar Padrón". La URL /sunat-padron/download no se debe abrir directamente; la descarga e importación solo se inician desde el formulario.');
    }

    // Estado de la actualización en segundo plano (lo consulta el panel por AJAX).
    public function status(SunatPadronUpdateService $service): JsonResponse
    {
        return response()
            ->json($service->status())
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function syncCustomers(SunatCustomerStatusService $service): RedirectResponse
    {
        try {
            $summary = $service->syncAll();

            return redirect()->route('sunat-padron.index')->with(
                'success',
                'Estados SUNAT sincronizados. Revisados: ' . number_format($summary['checked'])
                . ' · Activos: ' . number_format($summary['active'])
                . ' · Bloqueados: ' . number_format($summary['blocked'])
                . ' · No encontrados: ' . number_format($summary['not_found'])
            );
        } catch (\Throwable $e) {
            return redirect()->route('sunat-padron.index')
                ->with('error', 'No se pudieron sincronizar los clientes: ' . $e->getMessage());
        }
    }

    // Programa la actualización; el trabajo pesado lo ejecuta el scheduler (sunat:padron-queue).
    public function download(SunatPadronUpdateService $service): RedirectResponse
    {
        return $this->programarActualizacion($service, 'sunat-padron.index');
    }

    // Compatibilidad con el botón de Empresa: también se ejecuta en segundo plano.
    public function downloadPadron(SunatPadronUpdateService $service): RedirectResponse
    {
        return $this->programarActualizacion($service, null);
    }

    private function programarActualizacion(SunatPadronUpdateService $service, ?string $route): RedirectResponse
    {
        $destino = $route ? redirect()->route($route) : redirect()->back();

        try {
            if ($service->isRunning()) {
                return $destino->with('error', 'Ya hay una actualización del padrón en curso. Espere a que termine.');
            }

            if (!$service->request(auth()->id())) {
                return $destino->with('error', 'Ya hay una actualización del padrón en cola. Espere a que termine.');
            }

            $mensaje = 'Actualización programada. El proceso corre en segundo plano y el estado se actualiza automáticamente.';
            $destino->with('success', $mensaje);

            // El botón de Empresa usa la clave "status" para mostrar el resultado.
            return $route ? $destino : $destino->with('status', $mensaje);
        } catch (\Throwable $e) {
            return $destino->with('error', 'No se pudo programar la actualización: ' . $e->getMessage());
        }
    }

    private function getSyncInfo(): array
    {
        $lastSync = Customer::whereNotNull('sunat_checked_at')->max('sunat_checked_at');

        return [
            'blocked' => Customer::where('documento_tipo', '6')
                ->where('sunat_bloqueado', true)
                ->count(),
            'last_sync' => $lastSync
                ? \Carbon\Carbon::parse($lastSync)->format('d/m/Y H:i:s')
                : null,
        ];
    }

    private function getPadronInfo(): array
    {
        $stats = app(SunatPadronService::class)->stats();

        if (!$stats['exists']) {
            return [
                'exists' => false,
                'driver_missing' => !SunatPadronService::driverAvailable(),
                'message' => SunatPadronService::driverAvailable()
                    ? 'El padrón no está importado en SQLite.'
                    : 'El servidor web no tiene habilitada la extensión pdo_sqlite.',
            ];
        }

        return [
            'exists' => true,
            'file' => basename(SunatPadronService::RELATIVE_PATH),
            'size' => $stats['size'],
            'records' => number_format($stats['records']),
            'last_modified' => $stats['last_modified'],
        ];
    }
}
