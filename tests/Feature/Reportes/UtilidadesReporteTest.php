<?php

declare(strict_types=1);

namespace Tests\Feature\Reportes;

use App\Models\BonificacionFinAno;
use App\Models\Empleado;
use App\Models\Patrono;
use App\Models\User;
use Tests\TestCase;

class UtilidadesReporteTest extends TestCase
{
    public function test_muestra_las_utilidades_por_trabajador_y_permite_filtrar_por_anio(): void
    {
        [$patrono, $empleado] = $this->crearEscenario();

        $bonificacion = BonificacionFinAno::create([
            'patrono_id' => $patrono->id,
            'empleado_id' => $empleado->id,
            'anio' => 2026,
            'periodo_inicio' => '2026-01-01',
            'periodo_fin' => '2026-12-31',
            'meses_laborados' => 12,
            'dias_base' => 30,
            'dias_a_pagar' => 30,
            'bono_usd' => 300,
            'bono_bs' => 9000,
            'neto' => 298.50,
            'total_asignaciones' => 300,
            'total_deducciones' => 1.50,
            'moneda' => 'USD',
            'estatus' => 'calculado',
        ]);

        $this->actingAs(User::factory()->administrador()->create())
            ->withSession(['patrono_id' => $patrono->id])
            ->get(route('reportes.utilidades.index', ['anio' => 2026]))
            ->assertOk()
            ->assertSee('Reporte de Utilidades')
            ->assertSee($empleado->nombre_completo)
            ->assertSee('300,00')
            ->assertSee('298,50');

        $this->actingAs(User::factory()->administrador()->create())
            ->withSession(['patrono_id' => $patrono->id])
            ->get(route('reportes.utilidades.pdf', ['anio' => 2026]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertSame(2026, $bonificacion->fresh()->anio);
    }

    /** @return array{0:Patrono, 1:Empleado} */
    private function crearEscenario(): array
    {
        $patrono = Patrono::create([
            'rif' => 'J-81818181-1',
            'razon_social' => 'Patrono utilidades',
            'estado' => 'Activo',
        ]);

        $empleado = Empleado::create([
            'patrono_id' => $patrono->id,
            'nombres' => 'Trabajador',
            'apellidos' => 'Utilidades',
            'cedula' => 'V-81818181',
            'fecha_ingreso' => '2024-01-15',
            'tipo_contrato' => 'Indeterminado',
            'tipo_salario' => 'Fijo',
            'salario_inicial' => 300,
            'moneda' => 'USD',
            'estatus' => 'Activo',
        ]);

        return [$patrono, $empleado];
    }
}
