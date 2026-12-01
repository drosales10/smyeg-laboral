<?php

declare(strict_types=1);

namespace Tests\Feature\Vacaciones;

use App\Livewire\Vacaciones\CrearVacacion;
use App\Models\Empleado;
use App\Models\Patrono;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class CrearVacacionTest extends TestCase
{
    public function test_la_pantalla_de_creacion_carga_correctamente(): void
    {
        $patrono = Patrono::create([
            'rif' => 'J-91919191-1',
            'razon_social' => 'Patrono vacaciones',
            'estado' => 'Activo',
        ]);
        $usuario = User::factory()->administrador()->create();

        $this->actingAs($usuario)
            ->withSession(['patrono_id' => $patrono->id])
            ->get(route('vacaciones.create'))
            ->assertOk();

        $empleado = Empleado::create([
            'patrono_id' => $patrono->id,
            'nombres' => 'Trabajador',
            'apellidos' => 'Vacaciones',
            'cedula' => 'V-91919191',
            'fecha_ingreso' => '2024-01-15',
            'tipo_contrato' => 'Indeterminado',
            'tipo_salario' => 'Fijo',
            'salario_inicial' => 300,
            'moneda' => 'USD',
            'estatus' => 'Activo',
        ]);

        Livewire::actingAs($usuario)
            ->test(CrearVacacion::class)
            ->set('empleado_id', $empleado->id)
            ->assertHasNoErrors();
    }

    public function test_permite_elegir_el_numero_de_vacacion_y_calcula_su_periodo(): void
    {
        $patrono = Patrono::create([
            'rif' => 'J-91919192-1',
            'razon_social' => 'Patrono vacaciones número',
            'estado' => 'Activo',
        ]);
        $usuario = User::factory()->administrador()->create();
        $empleado = Empleado::create([
            'patrono_id' => $patrono->id,
            'nombres' => 'Trabajador',
            'apellidos' => 'Dos vacaciones',
            'cedula' => 'V-91919192',
            'fecha_ingreso' => '2024-01-15',
            'tipo_contrato' => 'Indeterminado',
            'tipo_salario' => 'Fijo',
            'salario_inicial' => 300,
            'moneda' => 'USD',
            'estatus' => 'Activo',
        ]);

        $this->withSession(['patrono_id' => $patrono->id]);

        Livewire::actingAs($usuario)
            ->test(CrearVacacion::class)
            ->set('empleado_id', $empleado->id)
            ->assertSet('nro_vacacion', 1)
            ->assertCount('opcionesVacaciones', 2)
            ->set('nro_vacacion', 2)
            ->assertSet('preview.anio_servicio', 2)
            ->assertSet('preview.periodo_desde', '2025-01-15')
            ->assertSet('preview.periodo_hasta', '2026-01-15');
    }
}
