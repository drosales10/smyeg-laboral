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
