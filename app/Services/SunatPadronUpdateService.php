<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

/**
 * Controla la actualización del padrón SUNAT en segundo plano:
 * solicitud desde el panel, estado/progreso y bloqueo del proceso.
 */
class SunatPadronUpdateService
{
    private const DIR = 'padron';
    private const REQUEST_FILE = 'update_request.json';
    private const STATUS_FILE = 'update_status.json';
    private const LOCK_FILE = 'update.lock';

    // Estado actual de la actualización (idle, queued, running, success, error).
    public function status(): array
    {
        $path = $this->path(self::STATUS_FILE);

        if (is_file($path)) {
            $data = json_decode((string) @file_get_contents($path), true);
            if (is_array($data)) {
                return array_merge($this->defaults(), $data);
            }
        }

        return $this->defaults();
    }

    public function defaults(): array
    {
        return [
            'status' => 'idle',
            'stage' => null,
            'message' => null,
            'percent' => 0,
            'records' => null,
            'requested_at' => null,
            'started_at' => null,
            'finished_at' => null,
        ];
    }

    // Indica si hay una solicitud pendiente de que el programador la tome.
    public function requestPending(): bool
    {
        return is_file($this->path(self::REQUEST_FILE));
    }

    // Registra la solicitud; devuelve false si ya hay una en curso o en cola.
    public function request(?int $userId = null): bool
    {
        if ($this->requestPending() || $this->isRunning()) {
            return false;
        }

        $requestedAt = now()->toDateTimeString();

        $this->write(self::REQUEST_FILE, [
            'requested_at' => $requestedAt,
            'user_id' => $userId,
        ]);

        $this->write(self::STATUS_FILE, array_merge($this->defaults(), [
            'status' => 'queued',
            'stage' => 'en_cola',
            'message' => 'Actualización en cola. Se iniciará en el próximo minuto.',
            'percent' => 2,
            'requested_at' => $requestedAt,
        ]));

        return true;
    }

    // Toma la solicitud pendiente y la elimina (solo el worker debe llamarlo).
    public function pullRequest(): ?array
    {
        $path = $this->path(self::REQUEST_FILE);

        if (!is_file($path)) {
            return null;
        }

        $data = json_decode((string) @file_get_contents($path), true) ?: [];
        @unlink($path);

        return $data;
    }

    // Considera en ejecución solo si el proceso empezó hace menos de 45 minutos.
    public function isRunning(): bool
    {
        $status = $this->status();

        if (($status['status'] ?? '') !== 'running' || empty($status['started_at'])) {
            return false;
        }

        $started = strtotime((string) $status['started_at']);

        return $started !== false && $started > now()->subMinutes(45)->getTimestamp();
    }

    public function start(): void
    {
        $current = $this->status();

        $this->write(self::STATUS_FILE, array_merge($current, [
            'status' => 'running',
            'stage' => 'iniciando',
            'message' => 'Iniciando actualización del padrón...',
            'percent' => 3,
            'started_at' => now()->toDateTimeString(),
        ]));
    }

    // Actualiza el progreso mientras corre el comando.
    public function progress(int $percent, string $stage, string $message, array $extra = []): void
    {
        $this->write(self::STATUS_FILE, array_merge($this->status(), $extra, [
            'status' => 'running',
            'stage' => $stage,
            'message' => $message,
            'percent' => max(0, min(99, $percent)),
        ]));
    }

    public function success(string $message, array $extra = []): void
    {
        $this->write(self::STATUS_FILE, array_merge($this->status(), $extra, [
            'status' => 'success',
            'stage' => 'completado',
            'message' => $message,
            'percent' => 100,
            'finished_at' => now()->toDateTimeString(),
        ]));

        $this->writeLastRun('success', $message);
    }

    public function error(string $message): void
    {
        $this->write(self::STATUS_FILE, array_merge($this->status(), [
            'status' => 'error',
            'stage' => 'error',
            'message' => $message,
            'finished_at' => now()->toDateTimeString(),
        ]));

        $this->writeLastRun('error', $message);
    }

    // Bloqueo exclusivo para que no corran dos descargas/importaciones a la vez.
    public function lock()
    {
        $path = $this->path(self::LOCK_FILE);
        File::ensureDirectoryExists(dirname($path));

        $handle = fopen($path, 'c');
        if (!$handle) {
            return null;
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return null;
        }

        return $handle;
    }

    public function unlock($handle): void
    {
        if (is_resource($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    // Elimina temporales de importaciones interrumpidas (por defecto de más de 30 min).
    public function cleanupTemporaries(int $olderThanMinutes = 30): int
    {
        $removed = 0;

        foreach (glob($this->path('sunat_padron.sqlite.tmp-*')) ?: [] as $file) {
            if (is_file($file) && filemtime($file) < now()->subMinutes($olderThanMinutes)->getTimestamp()) {
                @unlink($file);
                $removed++;
            }
        }

        return $removed;
    }

    // Compatibilidad con el panel anterior, que leía este archivo.
    private function writeLastRun(string $status, string $message): void
    {
        @file_put_contents(storage_path('app/padron_last_run.json'), json_encode([
            'status' => $status,
            'message' => $message,
            'timestamp' => now()->toDateTimeString(),
        ], JSON_UNESCAPED_UNICODE));
    }

    private function write(string $file, array $data): void
    {
        $path = $this->path($file);
        File::ensureDirectoryExists(dirname($path));

        $tmp = $path . '.tmp';
        file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        @rename($tmp, $path);
    }

    private function path(string $file): string
    {
        return storage_path('app/' . self::DIR . '/' . $file);
    }
}
