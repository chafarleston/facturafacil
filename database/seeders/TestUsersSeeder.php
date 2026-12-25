<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestUsersSeeder extends Seeder
{
    // Hashes bcrypt de las contraseñas demo; no se guardan contraseñas en texto plano.
    private const HASH_DEMO = '$2y$10$OBiehSPsmCaU8ZFZmZSxX.PTM41obvociw1pztWadp3/UDxWHx.Rq';

    private const HASH_ADMIN = '$2y$10$m/JYaXDioZs6M2/Fb4XsOecICdV6TFPKnViBEZDyH.hKjwh/YdxT2';

    private const HASH_MOZO = '$2y$10$aJQ8l6oDNU3ocnIEtrh0L.yKOdLKrz3lEtL1fwDR/B0bFjPLqEQiW';

    protected function syncRole(User $user, string $roleSlug): void
    {
        $role = Role::where('slug', $roleSlug)->first();
        if ($role && ! $user->roles()->where('role_id', $role->id)->exists()) {
            $user->roles()->attach($role->id);
        }
    }

    public function run()
    {
        // Demo normal user
        $company = \App\Models\Company::first();
        if (! $company) {
            $company = \App\Models\Company::firstOrCreate([
                'ruc' => '99999999999',
            ], [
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
            ]);
        }

        $user = $this->ensureUser('demo@example.com', 'Demo User', 'user', $company->id, self::HASH_DEMO);
        $this->syncRole($user, 'user');

        // Demo admin user
        $admin = $this->ensureUser('manager@example.com', 'Manager Admin', 'admin', $company->id, self::HASH_ADMIN);
        $this->syncRole($admin, 'admin');

        // Demo mozo user
        $mozo = $this->ensureUser('mozo@gmail.com', 'Mozo Restaurante', 'mozo', $company->id, self::HASH_MOZO);
        $this->syncRole($mozo, 'mozo');
    }

    /**
     * Crea el usuario demo con hash inicial; si ya existe, conserva su contraseña.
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
