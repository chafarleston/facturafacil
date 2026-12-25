<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    // Hashes bcrypt por defecto; no se guardan contraseñas en texto plano en el seeder.
    private const HASH_ADMIN_DEFAULT = '$2y$10$QeymumC1.ov52chjmogGkeoVB2KXqVoK5aen1c2klRsbQ/QiYZU.2';

    private const HASH_DEMO = '$2y$10$OBiehSPsmCaU8ZFZmZSxX.PTM41obvociw1pztWadp3/UDxWHx.Rq';

    private const HASH_MAIN_DEFAULT = '$2y$10$sd0B/qoJTG3csArDDDO4Aeo0ODFuowuffsZRUpLLqqbrx4.3kYi/a';

    public function run()
    {
        $adminEmail = env('ADMIN_EMAIL', 'admin@example.com');
        $adminName = env('ADMIN_NAME', 'Administrador');

        // Permite definir un hash propio o, por compatibilidad, una contraseña en entorno para usuarios nuevos.
        $adminPasswordHash = env('ADMIN_PASSWORD_HASH');
        if (! $adminPasswordHash) {
            $adminPasswordHash = env('ADMIN_PASSWORD')
                ? Hash::make(env('ADMIN_PASSWORD'))
                : self::HASH_ADMIN_DEFAULT;
        }
        $mainPasswordHash = env('ADMIN_MAIN_PASSWORD_HASH') ?: self::HASH_MAIN_DEFAULT;

        // Ensure a company exists and assign to admin
        $company = Company::firstOrCreate(
            ['ruc' => '99999999999'],
            [
                'razon_social' => 'Demo Company',
                'nombre_comercial' => 'Demo Company',
                'direccion' => 'Lima',
                'departamento' => 'Lima',
                'provincia' => 'Lima',
                'distrito' => 'LIMA',
                'ubigeo' => '150101',
                'telefono' => '999999999',
                'email' => 'demo@local',
                'estado' => 1,
                'soap_type_id' => 1,
            ]
        );

        $this->ensureUser($adminEmail, $adminName, 'admin', $company->id, $adminPasswordHash);

        // Ensure a non-admin demo user exists
        $this->ensureUser('demo@example.com', 'Demo User', 'user', $company->id, self::HASH_DEMO);

        // Adicional: crear/asegurar otro administrador especifico
        $this->ensureUser('rcharles84@gmail.com', 'Administrador', 'admin', $company->id, $mainPasswordHash);
    }

    /**
     * Crea el usuario con su hash inicial; si ya existe, conserva su contraseña actual.
     */
    private function ensureUser(string $email, string $name, string $role, int $companyId, string $passwordHash): User
    {
        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists || ! $user->password) {
            $user->password = $passwordHash;
        }
        $user->name = $name;
        $user->role = $role;
        $user->company_id = $companyId;
        $user->save();

        return $user;
    }
}
