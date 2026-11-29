<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BonificacionFinAno;
use App\Models\Empleado;
use App\Models\Patrono;
use App\Services\PrestacionesSocialesService;
use App\Services\UtilidadesService;
use App\Services\VacacionesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReportesController extends Controller
{
    public function __construct(
        private VacacionesService $service = new VacacionesService,
        private PrestacionesSocialesService $prestaciones = new PrestacionesSocialesService,
        private UtilidadesService $utilidades = new UtilidadesService,
    ) {}

    private function patronoActual(): Patrono
    {
        return Patrono::findOrFail((int) session('patrono_id'));
    }

    private function filtros(Request $request): array
    {
        return [
            'ano' => $request->filled('ano') ? (int) $request->get('ano') : null,
            'empleado_id' => $request->filled('empleado_id') ? (int) $request->get('empleado_id') : null,
            'estatus_calculo' => in_array($request->get('estatus_calculo'), ['por_aprobar', 'aprobada', 'no_aprobada'], true)
                ? $request->get('estatus_calculo')
                : null,
            'estatus_vacacion' => in_array($request->get('estatus_vacacion'), ['pendiente', 'pagada', 'disfrutada'], true)
                ? $request->get('estatus_vacacion')
                : null,
        ];
    }

    /** Reporte de vacaciones (historial + estadísticas), bajo contexto patrono. */
    public function vacaciones(Request $request): View
    {
        $patrono = $this->patronoActual();
        $filtros = $this->filtros($request);
        $porPagina = (int) min(max($request->integer('porPagina', 15), 5), 100);

        $vacaciones = $this->service->reporteVacaciones($patrono, $filtros, $porPagina);
        $estadisticas = $this->service->estadisticasVacaciones($patrono, $filtros);

        $empleados = $patrono->empleados()
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get(['id', 'nombres', 'apellidos', 'cedula']);

        return view('reportes.vacaciones.index', compact(
            'patrono', 'vacaciones', 'estadisticas', 'empleados', 'porPagina'
        ));
    }

    /** Exporta el reporte a PDF institucional en Letter (apaisado). */
    public function vacacionesPdf(Request $request)
    {
        $patrono = $this->patronoActual();
        $filtros = $this->filtros($request);

        $vacaciones = $this->service->reporteVacacionesExport($patrono, $filtros)
            ->map(function ($v) {
                $recibo = $v->recibos()->latest('fecha_emision')->first();

                return [
                    'trabajador' => $v->empleado->nombre_completo ?? '—',
                    'cedula' => $v->empleado->cedula ?? '—',
                    'periodo_trabajado' => $v->periodo_desde->format('d/m/Y').' — '.$v->periodo_hasta->format('d/m/Y'),
                    'disfrute' => $v->fecha_inicio_real?->format('d/m/Y').' — '.$v->fecha_fin_real?->format('d/m/Y'),
                    'reintegro' => $v->fecha_reintegro?->format('d/m/Y') ?? '—',
                    'dias_vacaciones' => $v->diasHabilesDisfrute(),
                    'dias_bono' => $v->diasHabilesBono(),
                    'salario_normal' => $v->salario_normal,
                    'moneda' => $v->moneda,
                    'estatus_calculo' => $v->labelEstatusCalculo(),
                    'estatus_vacacion' => $v->labelEstatusVacacion(),
                    'neto' => $recibo ? (float) $recibo->neto : null,
                ];
            })
            ->values();

        $estadisticas = $this->service->estadisticasVacaciones($patrono, $filtros);

        $pdf = Pdf::loadView('reportes.vacaciones.pdf', [
            'patrono' => $patrono,
            'vacaciones' => $vacaciones,
            'estadisticas' => $estadisticas,
        ])->setPaper('letter', 'landscape');

        return $pdf->download('reporte-vacaciones-'.$patrono->razon_social.'.pdf');
    }

    /** Listado de capital e intereses de prestaciones por trabajador. */
    public function prestaciones(Request $request): View
    {
        $patrono = $this->patronoActual();
        $filtros = $this->filtrosPrestaciones($request);
        $porPagina = (int) min(max($request->integer('porPagina', 15), 5), 100);

        [$todos, $resumenTodos] = $this->empleadosPrestacionesOrdenados($patrono, $filtros);
        $empleados = $this->paginarReporte($todos, $porPagina);
        $resumen = $this->prestaciones->saldosConCierrePara($empleados->getCollection());

        $totales = $this->totalesPrestaciones($resumenTodos);
        $ordenes = $this->ordenesPrestaciones();

        return view('reportes.prestaciones.index', compact(
            'patrono', 'empleados', 'resumen', 'totales', 'filtros', 'porPagina', 'ordenes'
        ));
    }

    /** Exporta el reporte de capital e intereses a PDF. */
    public function prestacionesPdf(Request $request)
    {
        $patrono = $this->patronoActual();
        $filtros = $this->filtrosPrestaciones($request);

        [$empleados, $resumen] = $this->empleadosPrestacionesOrdenados($patrono, $filtros);
        $totales = $this->totalesPrestaciones($resumen);

        return Pdf::loadView('reportes.prestaciones.pdf', compact(
            'patrono', 'empleados', 'resumen', 'totales', 'filtros'
        ))->setPaper('letter', 'landscape')
            ->download('reporte-prestaciones-'.(Str::slug($patrono->razon_social) ?: 'patrono').'.pdf');
    }

    /** @return array{buscar:string, estatus:?string, desde:?string, hasta:?string, orden:string, direccion:string} */
    private function filtrosPrestaciones(Request $request): array
    {
        $orden = in_array($request->get('orden'), array_keys($this->ordenesPrestaciones()), true)
            ? (string) $request->get('orden')
            : 'trabajador';

        return [
            'buscar' => trim((string) $request->get('buscar')),
            'estatus' => in_array($request->get('estatus'), ['Activo', 'Inactivo', 'Suspendido'], true)
                ? (string) $request->get('estatus')
                : null,
            'desde' => $request->date('desde')?->toDateString(),
            'hasta' => $request->date('hasta')?->toDateString(),
            'orden' => $orden,
            'direccion' => $request->get('direccion') === 'desc' ? 'desc' : 'asc',
        ];
    }

    /** @return array<string, string> */
    private function ordenesPrestaciones(): array
    {
        return [
            'trabajador' => 'Trabajador',
            'ingreso' => 'Fecha de ingreso',
            'estatus' => 'Estatus',
            'cierre' => 'Calculado hasta',
            'capital' => 'Capital',
            'intereses' => 'Intereses',
            'saldo' => 'Total',
        ];
    }

    private function consultaPrestaciones(Patrono $patrono, array $filtros)
    {
        return $patrono->empleados()
            ->when($filtros['buscar'] !== '', function ($query) use ($filtros) {
                $buscar = $filtros['buscar'];
                $query->where(function ($q) use ($buscar) {
                    $q->where('nombres', 'like', "%{$buscar}%")
                        ->orWhere('apellidos', 'like', "%{$buscar}%")
                        ->orWhere('cedula', 'like', "%{$buscar}%");
                });
            })
            ->when($filtros['estatus'] !== null, fn ($query) => $query->where('estatus', $filtros['estatus']))
            ->when($filtros['desde'] !== null, fn ($query) => $query->whereDate('fecha_ingreso', '>=', $filtros['desde']))
            ->when($filtros['hasta'] !== null, fn ($query) => $query->whereDate('fecha_ingreso', '<=', $filtros['hasta']));
    }

    /**
     * @return array{0:Collection<int, Empleado>, 1:array<int, array>}
     */
    private function empleadosPrestacionesOrdenados(Patrono $patrono, array $filtros): array
    {
        $empleados = $this->consultaPrestaciones($patrono, $filtros)->get();
        $resumen = $this->prestaciones->saldosConCierrePara($empleados);
        $descendente = $filtros['direccion'] === 'desc';

        $empleados = $empleados->sortBy(function (Empleado $empleado) use ($filtros, $resumen) {
            $fila = $resumen[$empleado->id] ?? [];

            return match ($filtros['orden']) {
                'ingreso' => $empleado->fecha_ingreso?->timestamp ?? 0,
                'estatus' => (string) $empleado->estatus,
                'cierre' => $fila['cierre']?->timestamp ?? 0,
                'capital' => (float) ($fila['capital'] ?? 0),
                'intereses' => (float) ($fila['intereses'] ?? 0),
                'saldo' => (float) ($fila['saldo'] ?? 0),
                default => Str::lower($empleado->nombre_completo),
            };
        }, SORT_REGULAR, $descendente)->values();

        return [$empleados, $resumen];
    }

    private function paginarReporte(Collection $items, int $porPagina): LengthAwarePaginator
    {
        $pagina = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $items->forPage($pagina, $porPagina)->values(),
            $items->count(),
            $porPagina,
            $pagina,
            ['path' => request()->url(), 'query' => request()->except('page')]
        );
    }

    /** @return array<string, array{capital:float, intereses:float, saldo:float}> */
    private function totalesPrestaciones(iterable $resumen): array
    {
        $totales = [];

        foreach ($resumen as $fila) {
            $moneda = $fila['moneda'] ?: 'USD';
            $totales[$moneda] ??= ['capital' => 0.0, 'intereses' => 0.0, 'saldo' => 0.0];
            $totales[$moneda]['capital'] += (float) $fila['capital'];
            $totales[$moneda]['intereses'] += (float) $fila['intereses'];
            $totales[$moneda]['saldo'] += (float) $fila['saldo'];
        }

        return $totales;
    }

    /** Listado de utilidades por trabajador, filtrado por año. */
    public function utilidades(Request $request): View
    {
        $patrono = $this->patronoActual();
        $filtros = $this->filtrosUtilidades($request);
        $porPagina = (int) min(max($request->integer('porPagina', 15), 5), 100);

        $todas = $this->utilidadesOrdenadas($patrono, $filtros);
        $bonificaciones = $this->paginarReporte($todas, $porPagina);
        $totales = $this->totalesUtilidades($todas);
        $anios = $this->utilidades->aniosDisponibles((int) $patrono->id);
        $ordenes = $this->ordenesUtilidades();

        return view('reportes.utilidades.index', compact(
            'patrono', 'bonificaciones', 'totales', 'anios', 'filtros', 'porPagina', 'ordenes'
        ));
    }

    /** Exporta el reporte de utilidades a PDF. */
    public function utilidadesPdf(Request $request)
    {
        $patrono = $this->patronoActual();
        $filtros = $this->filtrosUtilidades($request);
        $bonificaciones = $this->utilidadesOrdenadas($patrono, $filtros);
        $totales = $this->totalesUtilidades($bonificaciones);

        return Pdf::loadView('reportes.utilidades.pdf', compact(
            'patrono', 'bonificaciones', 'totales', 'filtros'
        ))->setPaper('letter', 'landscape')
            ->download('reporte-utilidades-'.(Str::slug($patrono->razon_social) ?: 'patrono').'.pdf');
    }

    /** @return array{anio:string, buscar:string, estatus:?string, moneda:?string, orden:string, direccion:string} */
    private function filtrosUtilidades(Request $request): array
    {
        $anio = $request->string('anio')->toString();
        $anio = $anio === '' || $anio === 'todos' ? 'todos' : (string) max((int) $anio, 2000);

        return [
            'anio' => $anio,
            'buscar' => trim((string) $request->get('buscar')),
            'estatus' => in_array($request->get('estatus'), ['calculado', 'aprobado'], true)
                ? (string) $request->get('estatus')
                : null,
            'moneda' => in_array($request->get('moneda'), ['USD', 'BS'], true)
                ? (string) $request->get('moneda')
                : null,
            'orden' => in_array($request->get('orden'), array_keys($this->ordenesUtilidades()), true)
                ? (string) $request->get('orden')
                : 'trabajador',
            'direccion' => $request->get('direccion') === 'desc' ? 'desc' : 'asc',
        ];
    }

    /** @return array<string, string> */
    private function ordenesUtilidades(): array
    {
        return [
            'trabajador' => 'Trabajador',
            'anio' => 'Año',
            'meses' => 'Meses',
            'dias' => 'Días',
            'monto' => 'Monto utilidades',
            'neto' => 'Neto',
            'estatus' => 'Estatus',
        ];
    }

    private function consultaUtilidades(Patrono $patrono, array $filtros)
    {
        return BonificacionFinAno::with('empleado')
            ->where('patrono_id', $patrono->id)
            ->when($filtros['anio'] !== 'todos', fn ($query) => $query->where('anio', (int) $filtros['anio']))
            ->when($filtros['estatus'] !== null, fn ($query) => $query->where('estatus', $filtros['estatus']))
            ->when($filtros['moneda'] !== null, fn ($query) => $query->where('moneda', $filtros['moneda']))
            ->when($filtros['buscar'] !== '', function ($query) use ($filtros) {
                $buscar = $filtros['buscar'];
                $query->whereHas('empleado', function ($q) use ($buscar) {
                    $q->where('nombres', 'like', "%{$buscar}%")
                        ->orWhere('apellidos', 'like', "%{$buscar}%")
                        ->orWhere('cedula', 'like', "%{$buscar}%");
                });
            });
    }

    /** @return Collection<int, BonificacionFinAno> */
    private function utilidadesOrdenadas(Patrono $patrono, array $filtros): Collection
    {
        $bonificaciones = $this->consultaUtilidades($patrono, $filtros)->get();
        $descendente = $filtros['direccion'] === 'desc';

        return $bonificaciones->sortBy(function (BonificacionFinAno $b) use ($filtros) {
            $monto = $b->moneda === 'USD' ? (float) $b->bono_usd : (float) $b->bono_bs;

            return match ($filtros['orden']) {
                'anio' => (int) $b->anio,
                'meses' => (float) $b->meses_laborados,
                'dias' => (float) $b->dias_a_pagar,
                'monto' => $monto,
                'neto' => (float) $b->neto,
                'estatus' => (string) $b->estatus,
                default => Str::lower($b->empleado?->nombre_completo ?? ''),
            };
        }, SORT_REGULAR, $descendente)->values();
    }

    /** @return array{USD: array{monto:float, neto:float}, BS: array{monto:float, neto:float}} */
    private function totalesUtilidades(iterable $bonificaciones): array
    {
        $totales = [
            'USD' => ['monto' => 0.0, 'neto' => 0.0],
            'BS' => ['monto' => 0.0, 'neto' => 0.0],
        ];

        foreach ($bonificaciones as $b) {
            $moneda = $b->moneda === 'USD' ? 'USD' : 'BS';
            $monto = $b->moneda === 'USD' ? (float) $b->bono_usd : (float) $b->bono_bs;
            $totales[$moneda]['monto'] += $monto;
            $totales[$moneda]['neto'] += (float) $b->neto;
        }

        return $totales;
    }
}
