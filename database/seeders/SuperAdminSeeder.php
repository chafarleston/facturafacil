<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    // Hash bcrypt de la contraseña inicial del cajero; no se guarda en texto plano.
    private const HASH_CAJERO_DEFAULT = '$2y$10$Bu7QWvPikmjO8kSZIPMgZOAeN/KnZKSlkjPE/11NCGtI1zIFLfw/O';

    public function run()
    {
        User::where('email', 'superadmin@example.com')->delete();

        $user = User::firstOrNew(['email' => 'Caja@gmail.com']);
        if (! $user->exists || ! $user->password) {
            $user->password = self::HASH_CAJERO_DEFAULT;
        }
        $user->name = 'Cajero';
        $user->role = 'cajero';
        $user->save();

        $role = Role::where('slug', 'cajero')->first();
        if ($role && ! $user->roles()->where('role_id', $role->id)->exists()) {
            $user->roles()->attach($role->id);
        }
    }
}
