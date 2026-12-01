<?php

declare(strict_types=1);

namespace App\Livewire\Vacaciones;

use App\Models\Empleado;
use App\Models\Patrono;
use App\Models\Vacacion;
use App\Services\DiasFeriadosService;
use App\Services\VacacionesService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

class CrearVacacion extends Component
{
    public int $empleado_id = 0;

    public string $fecha_inicio = '';

    public int $nro_vacacion = 0;

    /** @var array<int, array{anio:int, aniversario:string, adelanto:bool}> */
    public array $opcionesVacaciones = [];

    public ?array $preview = null;

    public ?string $error = null;

    public bool $guardando = false;

    public function mount(): void
    {
        Gate::authorize('gestionar');
    }

    public function updatedEmpleadoId(): void
    {
        $this->preview = null;
        $this->error = null;
        $this->fecha_inicio = '';
        $this->nro_vacacion = 0;
        $this->opcionesVacaciones = [];

        if ($this->empleado_id) {
            $this->calcular();
        }
    }

    public function updatedNroVacacion(): void
    {
        $this->fecha_inicio = '';
        $this->calcular();
    }

    public function updatedFechaInicio(): void
    {
        if ($this->empleado_id) {
            $this->calcular();
        }
    }

    public function calcular(): void
    {
        $this->preview = null;
        $this->error = null;

        $service = app(VacacionesService::class);
        $empleado = Empleado::with('patrono')->find($this->empleado_id);

        if (! $empleado || (int) $empleado->patrono_id !== (int) session('patrono_id')) {
            $this->error = 'Seleccione un trabajador del patrono activo.';

            return;
        }
        if (! $empleado->estaActivo()) {
            $this->error = 'El trabajador está inactivo (ya liquidado): no se pueden efectuar nuevos cálculos.';

            return;
        }
        if (! $empleado->fecha_ingreso) {
            $this->error = 'El trabajador no tiene registrada la fecha de ingreso.';

            return;
        }
        if ((int) $service->aniosServicio($empleado) < 1) {
            $this->error = 'El trabajador debe haber completado al menos un año de servicio.';

            return;
        }

        $this->prepararOpcionesVacaciones($empleado, $service);

        if ($this->opcionesVacaciones === []) {
            $this->error = 'Todos los períodos de vacaciones vencidos ya tienen un cálculo registrado.';

            return;
        }

        if ($this->nro_vacacion < 1) {
            $this->error = 'Seleccione el número de vacación a crear.';

            return;
        }

        // Fecha inicio sugerida: fin del periodo trabajado del número elegido
        // (día en que nace el derecho a disfrutar esas vacaciones).
        $periodo = $service->periodoDeNumero($empleado, $this->nro_vacacion);
        $sugerida = $periodo['periodo_hasta']->format('Y-m-d');

        if (! $this->fecha_inicio) {
            $this->fecha_inicio = $sugerida;
        }

        if (! $this->fechaInicioValida($empleado)) {
            return;
        }

        $this->preview = $service->calcular(
            $empleado,
            (int) $service->aniosServicio($empleado),
            $this->fecha_inicio ?: $sugerida,
            $this->nro_vacacion
        );
    }

    public function guardar(): void
    {
        Gate::authorize('gestionar');

        $this->guardando = true;
        $this->error = null;

        $service = app(VacacionesService::class);
        $empleado = Empleado::with('patrono')->find($this->empleado_id);

        if (! $empleado || (int) $empleado->patrono_id !== (int) session('patrono_id')) {
            $this->error = 'Seleccione un trabajador del patrono activo.';
            $this->guardando = false;

            return;
        }
        if (! $empleado->estaActivo()) {
            $this->error = 'El trabajador está inactivo (ya liquidado): no se pueden efectuar nuevos cálculos.';
            $this->guardando = false;

            return;
        }

        if ($this->fecha_inicio && ! $this->fechaInicioValida($empleado)) {
            $this->guardando = false;

            return;
        }

        $carga = $this->preview ?? $service->calcular(
            $empleado,
            (int) $service->aniosServicio($empleado),
            $this->fecha_inicio ?: null,
            $this->nro_vacacion ?: null
        );

        $yaExiste = Vacacion::where('patrono_id', $empleado->patrono_id)
            ->where('empleado_id', $empleado->id)
            ->where('periodo_desde', $carga['periodo_desde'])
            ->where('periodo_hasta', $carga['periodo_hasta'])
            ->whereIn('estatus_vacacion', ['pendiente', 'pagada', 'disfrutada'])
            ->exists();

        if ($yaExiste) {
            $this->error = 'Ese periodo de vacaciones ya está registrado ('.
                Carbon::parse($carga['periodo_desde'])->format('d/m/Y').' — '.
                Carbon::parse($carga['periodo_hasta'])->format('d/m/Y').').';
            $this->guardando = false;

            return;
        }

        $eliminada = Vacacion::onlyTrashed()
            ->where('patrono_id', $empleado->patrono_id)
            ->where('empleado_id', $empleado->id)
            ->where('periodo_desde', $carga['periodo_desde'])
            ->where('periodo_hasta', $carga['periodo_hasta'])
            ->exists();

        if ($eliminada) {
            $this->error = 'Existe un periodo de vacaciones eliminado con esas fechas. Restáurelo desde la papelera.';
            $this->guardando = false;

            return;
        }

        try {
            DB::transaction(function () use ($empleado, $carga) {
                Vacacion::create([
                    'patrono_id' => $empleado->patrono_id,
                    'empleado_id' => $empleado->id,
                    'fecha_calculo' => now()->toDateString(),
                    'fecha_inicio' => $carga['fecha_inicio_user'],
                    'fecha_inicio_real' => $carga['fecha_inicio_real'],
                    'fecha_fin_real' => $carga['fecha_fin_real'],
                    'fecha_reintegro' => $carga['fecha_reintegro'],
                    'nro_vacacion' => $carga['anio_servicio'],
                    'periodo_desde' => $carga['periodo_desde'],
                    'periodo_hasta' => $carga['periodo_hasta'],
                    'dias_vacaciones' => (int) $carga['dias_vacaciones_base'],
                    'dias_adicionales' => (int) $carga['dias_vacaciones_adic'],
                    'dias_bono' => (int) $carga['dias_bono_base'],
                    'dias_bono_adicionales' => (int) $carga['dias_bono_adic'],
                    'dias_descanso' => (int) $carga['dias_descanso'],
                    'dias_feriados' => (int) $carga['dias_feriados'],
                    'feriados_descanso_en_periodo' => $carga['feriados_en_periodo'],
                    'salario_normal' => $carga['salario_normal'],
                    'moneda' => $carga['moneda'],
                    'estatus_calculo' => 'por_aprobar',
                    'estatus_vacacion' => 'pendiente',
                ]);
            });

            $this->reset(['empleado_id', 'fecha_inicio', 'nro_vacacion', 'opcionesVacaciones', 'preview']);
            $this->dispatch('vacacion-creada');
            $this->redirect(route('vacaciones.index'));
        } catch (QueryException $e) {
            $this->error = 'No se pudo guardar: ese periodo ya estaba registrado (dato duplicado).';
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }

        $this->guardando = false;
    }

    private function prepararOpcionesVacaciones(Empleado $empleado, VacacionesService $service): void
    {
        if ($this->opcionesVacaciones !== []) {
            if ($this->nro_vacacion < 1) {
                $this->asignarNumeroVacacionPredeterminado($empleado, $service);
            }

            return;
        }

        // Incluye solo los períodos vencidos que aún no tengan un cálculo
        // activo registrado para este trabajador.
        $aniosCompletados = (int) $service->aniosServicio($empleado);
        $registrados = Vacacion::where('empleado_id', $empleado->id)
            ->whereIn('estatus_vacacion', ['pendiente', 'pagada', 'disfrutada'])
            ->whereIn('estatus_calculo', ['por_aprobar', 'aprobada'])
            ->pluck('nro_vacacion')
            ->map(fn ($numero) => (int) $numero)
            ->all();

        $this->opcionesVacaciones = [];

        for ($numero = 1; $numero <= $aniosCompletados; $numero++) {
            if (in_array($numero, $registrados, true)) {
                continue;
            }

            $periodo = $service->periodoDeNumero($empleado, $numero);
            $this->opcionesVacaciones[] = [
                'anio' => $numero,
                'aniversario' => $periodo['periodo_hasta']->toDateString(),
                'adelanto' => false,
            ];
        }

        // Período adicional para adelantar la vacación que está por vencer.
        $siguiente = $aniosCompletados + 1;
        if (! in_array($siguiente, $registrados, true)) {
            $periodo = $service->periodoDeNumero($empleado, $siguiente);
            $this->opcionesVacaciones[] = [
                'anio' => $siguiente,
                'aniversario' => $periodo['periodo_hasta']->toDateString(),
                'adelanto' => true,
            ];
        }

        $this->asignarNumeroVacacionPredeterminado($empleado, $service);
    }

    private function asignarNumeroVacacionPredeterminado(Empleado $empleado, VacacionesService $service): void
    {
        $numeros = array_column($this->opcionesVacaciones, 'anio');

        if ($numeros === []) {
            $this->nro_vacacion = 0;

            return;
        }

        $this->nro_vacacion = (int) $numeros[0];
    }

    /**
     * Valida que la fecha de inicio sea una fecha real, esté dentro del rango
     * de calendario admitido y no sea anterior al ingreso del trabajador.
     */
    private function fechaInicioValida(Empleado $empleado): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->fecha_inicio)) {
            $this->error = 'La fecha de inicio debe tener el formato AAAA-MM-DD.';

            return false;
        }

        $anio = (int) substr($this->fecha_inicio, 0, 4);
        $mes = (int) substr($this->fecha_inicio, 5, 2);
        $dia = (int) substr($this->fecha_inicio, 8, 2);

        if (! checkdate($mes, $dia, $anio)) {
            $this->error = 'La fecha de inicio no es una fecha válida.';

            return false;
        }

        $inicio = Carbon::createFromFormat('Y-m-d', $this->fecha_inicio)->startOfDay();

        if ($anio < DiasFeriadosService::ANIO_MIN || $anio > DiasFeriadosService::ANIO_MAX) {
            $this->error = sprintf(
                'La fecha de inicio debe estar entre los años %d y %d.',
                DiasFeriadosService::ANIO_MIN,
                DiasFeriadosService::ANIO_MAX
            );

            return false;
        }

        if ($empleado->fecha_ingreso && $inicio->lt(Carbon::instance($empleado->fecha_ingreso))) {
            $this->error = 'La fecha de inicio no puede ser anterior a la fecha de ingreso del trabajador.';

            return false;
        }

        return true;
    }

    public function render(): View
    {
        $empleados = Patrono::find((int) session('patrono_id'))?->empleados()
            ->where('estatus', 'Activo')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get(['id', 'nombres', 'apellidos', 'cedula']) ?? collect();

        return view('livewire.vacaciones.crear-vacacion', compact('empleados'));
    }
}
