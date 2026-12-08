<?php

namespace App\Services;

use App\Models\Preventa;
use Illuminate\Support\Facades\DB;

class PreventaNumberService
{
    public function next(int $companyId, string $tipo): string
    {
        return DB::transaction(function () use ($companyId, $tipo) {
            $prefix = Preventa::PREFIJOS[$tipo] ?? 'PRE';
            $now = now();

            $ultimo = Preventa::where('company_id', $companyId)
                ->where('tipo', $tipo)
                ->orderByDesc('id')
                ->value('numero');

            $ultimoNumero = 0;

            if ($ultimo && preg_match('/(\d+)$/', (string) $ultimo, $matches)) {
                $ultimoNumero = (int) $matches[1];
            }

            DB::table('preventa_sequences')->insertOrIgnore([
                'company_id' => $companyId,
                'tipo' => $tipo,
                'last_number' => $ultimoNumero,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $sequence = DB::table('preventa_sequences')
                ->where('company_id', $companyId)
                ->where('tipo', $tipo)
                ->lockForUpdate()
                ->first();

            $next = (int) $sequence->last_number + 1;

            DB::table('preventa_sequences')
                ->where('id', $sequence->id)
                ->update([
                    'last_number' => $next,
                    'updated_at' => $now,
                ]);

            return $prefix . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
        });
    }
}
