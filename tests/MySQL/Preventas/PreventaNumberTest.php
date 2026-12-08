<?php

namespace Tests\MySQL\Preventas;

use App\Http\Middleware\SystemLock;
use App\Models\Company;
use App\Models\Preventa;
use App\Services\PreventaNumberService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PreventaNumberTest extends TestCase
{
    use DatabaseTransactions;

    public function test_la_numeracion_continua_desde_el_mayor_numero_existente(): void
    {
        $this->withoutMiddleware(SystemLock::class);

        $company = Company::create([
            'ruc' => '20100000002',
            'razon_social' => 'Empresa Numeracion E2E',
            'estado' => 'ACTIVO',
        ]);
        $company->is_main = true;
        $company->save();
        Company::clearCache();

        Preventa::create([
            'company_id' => $company->id,
            'tipo' => Preventa::TIPO_COTIZACION,
            'numero' => 'COT-00010',
            'cliente_nombre' => 'Cliente',
            'titulo' => 'Numero existente',
            'estado' => 'BORRADOR',
            'fecha' => now()->format('Y-m-d'),
        ]);

        $service = app(PreventaNumberService::class);

        $this->assertSame('COT-00011', $service->next($company->id, Preventa::TIPO_COTIZACION));
        $this->assertSame('COT-00012', $service->next($company->id, Preventa::TIPO_COTIZACION));

        $sequence = DB::table('preventa_sequences')
            ->where('company_id', $company->id)
            ->where('tipo', Preventa::TIPO_COTIZACION)
            ->first();

        $this->assertSame(12, (int) $sequence->last_number);
    }
}
