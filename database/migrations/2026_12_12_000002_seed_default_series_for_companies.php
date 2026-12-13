<?php

use App\Models\Serie;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Agrega las series faltantes (incluye guía, retención y percepción)
        // sin reiniciar los correlativos de las series existentes.
        DB::table('companies')->orderBy('id')->pluck('id')->each(function ($companyId) {
            Serie::ensureDefaultsForCompany((int) $companyId);
        });
    }

    public function down(): void
    {
        // No se eliminan series: podrían tener comprobantes emitidos.
    }
};
