<?php

declare(strict_types=1);

namespace Tests\Feature\Reportes;

use App\Models\Empleado;
use App\Models\Patrono;
use App\Models\PrestacionSocial;
use App\Models\User;
use Tests\TestCase;

class PrestacionesReporteTest extends TestCase
{
    public function test_muestra_capital_e_intereses_por_trabajador(): void
    {
        [$patrono, $empleado] = $this->crearEscenario();

        $this->actingAs(User::factory()->administrador()->create())
            ->withSession(['patrono_id' => $patrono->id])
            ->get(route('reportes.prestaciones.index'))
            ->assertOk()
            ->assertSee('Reporte de Prestaciones Sociales')
            ->assertSee($empleado->nombre_completo)
            ->assertSee('1.500,00')
            ->assertSee('125,50');

        $this->actingAs(User::factory()->administrador()->create())
            ->withSession(['patrono_id' => $patrono->id])
            ->get(route('reportes.prestaciones.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_ordena_por_capital_y_filtra_por_fecha_de_ingreso(): void
    {
        [$patrono, $empleado] = $this->crearEscenario();
        $segundo = Empleado::create([
            'patrono_id' => $patrono->id,
            'nombres' => 'Segundo',
            'apellidos' => 'Trabajador',
            'cedula' => 'V-71717172',
            'fecha_ingreso' => '2026-01-10',
            'tipo_contrato' => 'Indeterminado',
            'tipo_salario' => 'Fijo',
            'salario_inicial' => 300,
            'moneda' => 'USD',
            'estatus' => 'Activo',
        ]);

        PrestacionSocial::create([
            'patrono_id' => $patrono->id,
            'empleado_id' => $segundo->id,
            'periodo' => '2026-10',
            'fecha_cierre' => '2026-11-14',
            'salario_integral_diario' => 10,
            'moneda' => 'USD',
            'capital_final' => 2400,
            'interes_pendiente_final' => 50,
            'saldo_final' => 2450,
            'es_proyeccion' => false,
        ]);

        $this->actingAs(User::factory()->administrador()->create())
            ->withSession(['patrono_id' => $patrono->id])
            ->get(route('reportes.prestaciones.index', ['orden' => 'capital', 'direccion' => 'desc']))
            ->assertViewHas('empleados', fn ($paginador) => $paginador->first()->id === $segundo->id);

        $this->actingAs(User::factory()->administrador()->create())
            ->withSession(['patrono_id' => $patrono->id])
            ->get(route('reportes.prestaciones.index', ['desde' => '2026-01-01']))
            ->assertDontSee($empleado->nombre_completo)
            ->assertSee($segundo->nombre_completo);
    }

    /** @return array{0:Patrono, 1:Empleado} */
    private function crearEscenario(): array
    {
        $patrono = Patrono::create([
            'rif' => 'J-71717171-1',
            'razon_social' => 'Patrono reporte',
            'estado' => 'Activo',
        ]);

        $empleado = Empleado::create([
            'patrono_id' => $patrono->id,
            'nombres' => 'Trabajador',
            'apellidos' => 'Reporte',
            'cedula' => 'V-71717171',
            'fecha_ingreso' => '2024-01-15',
            'tipo_contrato' => 'Indeterminado',
            'tipo_salario' => 'Fijo',
            'salario_inicial' => 300,
            'moneda' => 'USD',
            'estatus' => 'Activo',
        ]);

        PrestacionSocial::create([
            'patrono_id' => $patrono->id,
            'empleado_id' => $empleado->id,
            'periodo' => '2026-10',
            'fecha_cierre' => '2026-11-14',
            'salario_integral_diario' => 10,
            'moneda' => 'USD',
            'capital_final' => 1500,
            'interes_pendiente_final' => 125.50,
            'saldo_final' => 1625.50,
            'es_proyeccion' => false,
        ]);

        return [$patrono, $empleado];
    }
}
