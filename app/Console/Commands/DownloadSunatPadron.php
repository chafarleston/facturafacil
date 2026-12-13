<?php

namespace App\Console\Commands;

use App\Services\SunatCustomerStatusService;
use App\Services\SunatPadronImporter;
use App\Services\SunatPadronUpdateService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use ZipArchive;

class DownloadSunatPadron extends Command
{
    protected $signature = 'sunat:download-padron';
    protected $description = 'Descarga e importa el padrón reducido de SUNAT';

    public function handle(SunatPadronImporter $importer, SunatCustomerStatusService $statusService, SunatPadronUpdateService $update): int
    {
        if (!class_exists(ZipArchive::class)) {
            $mensaje = 'La extensión ZIP de PHP no está habilitada. Habilite extension=zip y reinicie Laragon/Apache.';
            $update->error($mensaje);
            $this->error($mensaje);
            return self::FAILURE;
        }

        // Evita que la tarea semanal y una solicitud del panel corran a la vez.
        $lock = $update->lock();
        if (!$lock) {
            $this->warn('Ya hay una actualización del padrón en curso.');
            return self::SUCCESS;
        }

        try {
            $update->cleanupTemporaries();
            $update->start();

            $this->info('Descargando padrón reducido de SUNAT...');
            $update->progress(5, 'descargando', 'Descargando el ZIP del padrón desde SUNAT...');

            $zipUrl = 'http://www2.sunat.gob.pe/padron_reducido_ruc.zip';
            $zipPath = storage_path('app/sunat_padron.zip');
            $extractPath = storage_path('app/');

            $this->info('Descargando archivo ZIP...');
            $response = Http::timeout(600)->get($zipUrl);

            if (!$response->successful() || strlen($response->body()) <= 1000) {
                $mensaje = 'No se pudo descargar el padrón.';
                $update->error($mensaje);
                $this->error($mensaje);
                return self::FAILURE;
            }

            File::put($zipPath, $response->body());
            $zipSize = number_format(filesize($zipPath) / 1024 / 1024, 2) . ' MB';
            $this->info('Archivo ZIP descargado: ' . $zipSize);

            $this->info('Extrayendo archivo...');
            $update->progress(20, 'extrayendo', 'ZIP descargado (' . $zipSize . '). Extrayendo...');

            $zip = new ZipArchive();

            if ($zip->open($zipPath) !== true) {
                $mensaje = 'No se pudo abrir el ZIP del padrón.';
                $update->error($mensaje);
                $this->error($mensaje);
                return self::FAILURE;
            }

            $zip->extractTo($extractPath);
            $zip->close();

            if (File::exists($zipPath)) {
                File::delete($zipPath);
                $this->info('Archivo ZIP eliminado');
            }

            $files = glob(storage_path('app/*.txt'));
            foreach ($files as $file) {
                if (stripos($file, 'padron') === false && stripos($file, 'ruc') === false) {
                    continue;
                }

                $this->info('Padrón encontrado: ' . basename($file));
                $this->info('Importando a SQLite...');

                $totalBytes = max(1, filesize($file));
                $update->progress(32, 'importando', 'Importando el padrón a SQLite...');

                // El progreso se calcula por bytes leídos del TXT (35% a 90%).
                $result = $importer->import($file, null, true, function ($count, $bytes = 0) use ($update, $totalBytes) {
                    $percent = 35 + (int) round((min($bytes, $totalBytes) / $totalBytes) * 55);
                    $update->progress($percent, 'importando', 'Importando: ' . number_format($count) . ' registros...', [
                        'records' => $count,
                    ]);
                });

                $this->info('Padrón importado: ' . number_format($result['records']) . ' registros');
                $this->info('Base: ' . $result['path']);
                $this->info('Tamaño: ' . $result['size']);

                $this->info('Sincronizando estados SUNAT de clientes...');
                $update->progress(92, 'sincronizando', 'Padrón importado. Sincronizando estados SUNAT de clientes...');

                try {
                    $summary = $statusService->syncAll();

                    $this->line('Clientes revisados: ' . number_format($summary['checked']));
                    $this->line('Activos: ' . number_format($summary['active']));
                    $this->line('Bloqueados: ' . number_format($summary['blocked']));
                    $this->line('No encontrados: ' . number_format($summary['not_found']));

                    $update->progress(97, 'sincronizando', 'Clientes sincronizados. Finalizando...', [
                        'blocked' => $summary['blocked'],
                    ]);
                } catch (\Throwable $e) {
                    $this->warn('El padrón se importó, pero no se pudieron sincronizar los clientes: ' . $e->getMessage());
                }

                $mensaje = 'Padrón actualizado: ' . number_format($result['records']) . ' registros';
                $update->success($mensaje, ['records' => $result['records']]);
                $this->info('Proceso completado correctamente');

                return self::SUCCESS;
            }

            $mensaje = 'No se encontró el archivo TXT del padrón después de extraer el ZIP.';
            $update->error($mensaje);
            $this->error($mensaje);
            return self::FAILURE;
        } catch (\Throwable $e) {
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }

            $update->error('Error: ' . $e->getMessage());
            $this->error('Error: ' . $e->getMessage());
            return self::FAILURE;
        } finally {
            $update->unlock($lock);
        }
    }
}
