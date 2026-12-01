<?php

declare(strict_types=1);

namespace Tests\Feature\Vacaciones;

use App\Livewire\Vacaciones\CrearVacacion;
use App\Models\Empleado;
use App\Models\Patrono;
use App\Models\User;
use App\Models\Vacacion;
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
            ->assertCount('opcionesVacaciones', 3)
            ->assertSet('opcionesVacaciones.2.anio', 3)
            ->assertSet('opcionesVacaciones.2.adelanto', true)
            ->set('nro_vacacion', 2)
            ->assertSet('preview.anio_servicio', 2)
            ->assertSet('preview.periodo_desde', '2025-01-15')
            ->assertSet('preview.periodo_hasta', '2026-01-15')
            ->set('nro_vacacion', 3)
            ->assertSet('preview.anio_servicio', 3)
            ->assertSet('preview.periodo_hasta', '2027-01-15');
    }

    public function test_omite_del_combo_los_periodos_ya_calculados(): void
    {
        $patrono = Patrono::create([
            'rif' => 'J-91919193-1',
            'razon_social' => 'Patrono vacaciones registradas',
            'estado' => 'Activo',
        ]);
        $usuario = User::factory()->administrador()->create();
        $empleado = Empleado::create([
            'patrono_id' => $patrono->id,
            'nombres' => 'Trabajador',
            'apellidos' => 'Con vacación',
            'cedula' => 'V-91919193',
            'fecha_ingreso' => '2024-01-15',
            'tipo_contrato' => 'Indeterminado',
            'tipo_salario' => 'Fijo',
            'salario_inicial' => 300,
            'moneda' => 'USD',
            'estatus' => 'Activo',
        ]);

        Vacacion::create([
            'patrono_id' => $patrono->id,
            'empleado_id' => $empleado->id,
            'fecha_calculo' => '2025-01-15',
            'fecha_inicio' => '2025-01-15',
            'nro_vacacion' => 1,
            'periodo_desde' => '2024-01-15',
            'periodo_hasta' => '2025-01-15',
            'salario_normal' => 300,
            'moneda' => 'USD',
            'estatus_calculo' => 'por_aprobar',
            'estatus_vacacion' => 'pendiente',
        ]);

        $this->withSession(['patrono_id' => $patrono->id]);

        Livewire::actingAs($usuario)
            ->test(CrearVacacion::class)
            ->set('empleado_id', $empleado->id)
            ->assertCount('opcionesVacaciones', 2)
            ->assertSet('nro_vacacion', 2)
            ->assertSet('opcionesVacaciones.1.anio', 3)
            ->assertSet('opcionesVacaciones.1.adelanto', true)
            ->assertSet('preview.anio_servicio', 2);
    }
}
