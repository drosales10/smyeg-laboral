<?php

declare(strict_types=1);

namespace Tests\Feature\Vacaciones;

use App\Models\Feriado;
use App\Services\DiasFeriadosService;
use Tests\TestCase;

class FeriadosTest extends TestCase
{
    public function test_materializar_el_mismo_anio_dos_veces_no_falla(): void
    {
        $servicio = app(DiasFeriadosService::class);

        $primera = $servicio->materializarAnio(2019);
        $segunda = $servicio->materializarAnio(2019);

        $this->assertSame($primera, $segunda);
        $this->assertSame($primera, Feriado::whereYear('fecha', 2019)->count());
    }
}
