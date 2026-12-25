<?php

namespace Database\Seeders;

use App\Models\CashRegister;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Floor;
use App\Models\Product;
use App\Models\RestaurantOrder;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class E2ETestSeeder extends Seeder
{
    public const FLOOR_NAME = 'E2E';
    public const TABLE_NAME = 'E2E Mesa';
    public const PRODUCT_NAME = 'E2E Producto';
    public const PRODUCT_CODE = 'E2E-001';
    public const CUSTOMER_NAME = 'E2E Cliente Cobro';
    public const CUSTOMER_DOCUMENT = '70000001';
    public const USER_A_EMAIL = 'e2e.a@example.com';
    public const USER_B_EMAIL = 'e2e.b@example.com';
    // Hash bcrypt de la contraseña de prueba E2E (solo local/testing).
    private const PASSWORD_HASH = '$2y$10$dVzbiKrbg8l.2h3TPBGHR.q48pXZsXT./1r/7/XVn7MqVntyR/vhC';

    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new RuntimeException('E2ETestSeeder solo puede ejecutarse en local/testing.');
        }

        DB::transaction(function () {
            $company = Company::where('is_main', true)->first()
                ?? Company::whereIn('estado', ['ACTIVO', 1])->first()
                ?? Company::first();

            if (!$company) {
                throw new RuntimeException('No hay empresa configurada para las pruebas E2E.');
            }

            $userA = User::updateOrCreate(
                ['email' => self::USER_A_EMAIL],
                [
                    'name' => 'E2E Usuario A',
                    'password' => self::PASSWORD_HASH,
                    'role' => 'admin',
                    'company_id' => $company->id,
                ]
            );

            CashRegister::firstOrCreate(
                ['company_id' => $company->id, 'estado' => 'ABIERTA'],
                [
                    'user_id' => $userA->id,
                    'monto_apertura' => 0,
                    'fecha_apertura' => now(),
                ]
            );

            User::updateOrCreate(
                ['email' => self::USER_B_EMAIL],
                [
                    'name' => 'E2E Usuario B',
                    'password' => self::PASSWORD_HASH,
                    'role' => 'admin',
                    'company_id' => $company->id,
                ]
            );

            $floor = Floor::updateOrCreate(
                ['company_id' => $company->id, 'name' => self::FLOOR_NAME],
                ['order' => 0, 'status' => 'ACTIVE']
            );

            $table = RestaurantTable::updateOrCreate(
                ['company_id' => $company->id, 'name' => self::TABLE_NAME],
                [
                    'floor_id' => $floor->id,
                    'slug' => 'e2e-mesa',
                    'capacity' => 4,
                    'status' => 'AVAILABLE',
                    'is_for_kiosko' => false,
                    'locked_by' => null,
                    'locked_at' => null,
                ]
            );

            // Limpia solo los pedidos de la mesa de prueba para que el escenario sea repetible.
            RestaurantOrder::where('table_id', $table->id)->delete();

            $table->update([
                'status' => 'AVAILABLE',
                'locked_by' => null,
                'locked_at' => null,
            ]);

            Product::updateOrCreate(
                ['company_id' => $company->id, 'codigo' => self::PRODUCT_CODE],
                [
                    'descripcion' => self::PRODUCT_NAME,
                    'precio' => 10,
                    'igv_percent' => 18,
                    'stock' => 100,
                    'estado' => 'ACTIVO',
                    'kds_destination' => 'cocina',
                ]
            );

            Customer::updateOrCreate(
                ['company_id' => $company->id, 'documento_numero' => self::CUSTOMER_DOCUMENT],
                [
                    'documento_tipo' => '1',
                    'nombre' => self::CUSTOMER_NAME,
                    'estado' => 'ACTIVO',
                ]
            );

            Cache::forget('restaurant_products_' . $company->id);
            Cache::forget('restaurant_categories_' . $company->id);
            Cache::forget('restaurant_customers_' . $company->id);
        });
    }
}
