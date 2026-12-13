<?php

namespace App\Console\Commands;

use App\Services\SunatPadronUpdateService;
use Illuminate\Console\Command;

class RunSunatPadronUpdate extends Command
{
    protected $signature = 'sunat:padron-queue';
    protected $description = 'Ejecuta la actualización del padrón SUNAT solicitada desde el panel';

    public function handle(SunatPadronUpdateService $update): int
    {
        if (!$update->requestPending()) {
            return self::SUCCESS;
        }

        if ($update->isRunning()) {
            $this->info('Ya hay una actualización del padrón en curso; se reintenta en el próximo minuto.');
            return self::SUCCESS;
        }

        $request = $update->pullRequest();

        if (!$request) {
            return self::SUCCESS;
        }

        $this->info('Procesando solicitud de actualización del padrón...');

        $exitCode = $this->call('sunat:download-padron');

        if ($exitCode !== 0) {
            // El comando ya escribe el error; se asegura de no dejar el estado en cola.
            $status = $update->status();

            if (($status['status'] ?? '') === 'queued') {
                $update->error('La actualización terminó con código ' . $exitCode . '.');
            }
        }

        return self::SUCCESS;
    }
}
