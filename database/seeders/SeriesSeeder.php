<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Serie;
use App\Models\Company;

class SeriesSeeder extends Seeder
{
    public function run()
    {
        $company = Company::first();
        if (!$company) {
            $company = Company::create([
                'ruc' => '99999999999',
                'razon_social' => 'Realcomputer SAC',
                'nombre_comercial' => 'Realcomputer SAC',
                'direccion' => 'Calle Sucre #589 Sullana',
                'departamento' => 'Piura',
                'provincia' => 'Sullana',
                'distrito' => 'Sullana',
                'ubigeo' => '200601',
                'telefono' => '927530091',
                'email' => 'rcharles84@gmail.com',
                'estado' => 1,
                'soap_type_id' => 1,
            ]);
        }

        // Crea solo las series que falten; no reinicia correlativos existentes.
        Serie::ensureDefaultsForCompany($company->id);
    }
}
