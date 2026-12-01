<?php

declare(strict_types=1);

namespace Tests\Feature\Patronos;

use App\Livewire\Entidades\CrearPatrono;
use App\Models\Patrono;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class RifOpcionalTest extends TestCase
{
    public function test_crea_un_patrono_sin_rif_desde_livewire(): void
    {
        $usuario = User::factory()->administrador()->create();

        Livewire::actingAs($usuario)
            ->test(CrearPatrono::class)
            ->set('rif', '')
            ->set('razon_social', 'Patrono sin RIF')
            ->set('deposito_liquidacion_trimestre', 'completo')
            ->call('guardar')
            ->assertHasNoErrors();

        $patrono = Patrono::where('razon_social', 'Patrono sin RIF')->firstOrFail();

        $this->assertNull($patrono->rif);
    }

    public function test_crea_un_patrono_sin_rif_por_http(): void
    {
        $usuario = User::factory()->administrador()->create();

        $this->actingAs($usuario)
            ->post(route('patronos.store'), [
                'rif' => '',
                'razon_social' => 'Patrono HTTP sin RIF',
                'deposito_tipo' => 'contabilidad',
                'deposito_liquidacion_trimestre' => 'completo',
            ])
            ->assertRedirect(route('patronos.index'));

        $patrono = Patrono::where('razon_social', 'Patrono HTTP sin RIF')->firstOrFail();

        $this->assertNull($patrono->rif);
    }
}
