<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DefaultAdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('ADMIN_PASSWORD') ?: Str::password(24, symbols: false);

        $user = User::firstOrCreate(
            ['email' => 'admin@scl.local'],
            [
                'name' => 'Administrador',
                'rol' => RolUsuario::Administrador,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        if (! $user->wasRecentlyCreated && $user->rol !== RolUsuario::Administrador) {
            $user->update(['rol' => RolUsuario::Administrador]);
        }

        if ($user->wasRecentlyCreated && $this->command) {
            $this->command->warn('Administrador creado: admin@scl.local');
            $this->command->warn('Contraseña generada (guárdala y cámbiala): '.$password);
        }
    }
}
