<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preventa_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'tipo']);
        });

        // Inicializa la secuencia con el mayor numero historico por empresa/tipo.
        $maximos = [];

        $preventas = DB::table('preventas')
            ->select(['company_id', 'tipo', 'numero'])
            ->orderBy('id')
            ->get();

        foreach ($preventas as $preventa) {
            if (!preg_match('/(\d+)$/', (string) $preventa->numero, $matches)) {
                continue;
            }

            $key = $preventa->company_id . '|' . $preventa->tipo;
            $numero = (int) $matches[1];

            if (!isset($maximos[$key]) || $numero > $maximos[$key]) {
                $maximos[$key] = $numero;
            }
        }

        foreach ($maximos as $key => $numero) {
            [$companyId, $tipo] = explode('|', $key);

            DB::table('preventa_sequences')->insert([
                'company_id' => (int) $companyId,
                'tipo' => $tipo,
                'last_number' => $numero,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('preventa_sequences');
    }
};
