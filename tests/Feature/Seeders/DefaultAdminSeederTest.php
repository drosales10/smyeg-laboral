<?php

namespace Tests\Feature\Seeders;

use App\Enums\RolUsuario;
use App\Models\User;
use Database\Seeders\DefaultAdminSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DefaultAdminSeederTest extends TestCase
{
    public function test_crea_al_administrador_predeterminado_con_rol_administrador(): void
    {
        User::where('email', 'admin@scl.local')->delete();

        $this->seed(DefaultAdminSeeder::class);

        $usuario = User::where('email', 'admin@scl.local')->firstOrFail();

        $this->assertSame(RolUsuario::Administrador, $usuario->rol);
    }

    public function test_repara_el_rol_del_administrador_existente_sin_cambiar_su_contrasena(): void
    {
        $usuario = User::factory()->consulta()->create([
            'email' => 'admin@scl.local',
            'password' => Hash::make('ContrasenaOriginal123!'),
        ]);

        $this->seed(DefaultAdminSeeder::class);

        $usuario->refresh();

        $this->assertSame(RolUsuario::Administrador, $usuario->rol);
        $this->assertTrue(Hash::check('ContrasenaOriginal123!', $usuario->password));
    }
}
