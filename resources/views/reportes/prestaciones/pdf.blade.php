<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<title>Reporte de Prestaciones – {{ $patrono->razon_social }}</title>
	<style>
		body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; font-size: 10px; color: #111; }
		.header { border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 10px; }
		.h1 { font-size: 15px; font-weight: bold; margin: 0; }
		.h2 { font-size: 11px; font-weight: bold; margin: 0; }
		.sub { font-size: 9px; color: #555; }
		table { width: 100%; border-collapse: collapse; margin-top: 8px; }
		th, td { border: 1px solid #777; padding: 4px 5px; text-align: left; }
		th { background: #f0f0f0; }
		.right { text-align: right; }
		.center { text-align: center; }
		.bold { font-weight: bold; }
		.totales td { background: #fafafa; font-weight: bold; }
		.nota { margin-top: 8px; font-size: 8px; color: #666; }
	</style>
</head>
<body>
	<div class="header">
		<h1 class="h1">{{ $patrono->razon_social }}</h1>
		@if ($patrono->rif)
			<h2 class="h2">RIF {{ $patrono->rif }}</h2>
		@endif
		<p class="sub">Reporte de capital e intereses de prestaciones sociales — LOTTT</p>
	</div>

	@if ($filtros['buscar'] !== '' || $filtros['estatus'] !== null)
		<p class="sub">
			Filtros:
			@if ($filtros['buscar'] !== '') búsqueda "{{ $filtros['buscar'] }}" @endif
			@if ($filtros['estatus'] !== null) · estatus {{ $filtros['estatus'] }} @endif
		</p>
	@endif

	<table>
		<thead>
			<tr>
				<th>Trabajador</th>
				<th>Cédula</th>
				<th>Ingreso</th>
				<th>Estatus</th>
				<th>Calculado hasta</th>
				<th class="right">Capital</th>
				<th class="right">Intereses pendientes</th>
				<th class="right">Total</th>
			</tr>
		</thead>
		<tbody>
			@forelse ($empleados as $empleado)
				@php
					$fila = $resumen[$empleado->id] ?? ['capital' => 0, 'intereses' => 0, 'saldo' => 0, 'moneda' => $empleado->moneda, 'cierre' => null, 'es_proyeccion' => false];
				@endphp
				<tr>
					<td>{{ $empleado->nombre_completo }}</td>
					<td>{{ $empleado->cedula }}</td>
					<td>{{ $empleado->fecha_ingreso?->format('d/m/Y') ?? '—' }}</td>
					<td>{{ $empleado->estatus }}</td>
					<td>{{ $fila['cierre']?->format('d/m/Y') ?? '—' }}@if ($fila['es_proyeccion']) (proyección)@endif</td>
					<td class="right">{{ $fila['moneda'] }} {{ formato_monto($fila['capital']) }}</td>
					<td class="right">{{ $fila['moneda'] }} {{ formato_monto($fila['intereses']) }}</td>
					<td class="right bold">{{ $fila['moneda'] }} {{ formato_monto($fila['saldo']) }}</td>
				</tr>
			@empty
				<tr><td colspan="8" class="center">Sin trabajadores para el filtro.</td></tr>
			@endforelse
			@foreach ($totales as $moneda => $total)
				<tr class="totales">
					<td colspan="5" class="right">Totales {{ $moneda }}</td>
					<td class="right">{{ $moneda }} {{ formato_monto($total['capital']) }}</td>
					<td class="right">{{ $moneda }} {{ formato_monto($total['intereses']) }}</td>
					<td class="right">{{ $moneda }} {{ formato_monto($total['saldo']) }}</td>
				</tr>
			@endforeach
		</tbody>
	</table>

	<p class="nota">Emitido: {{ now()->format('d/m/Y H:i') }}. Los montos corresponden al último período guardado, real o proyectado, de cada trabajador.</p>
</body>
</html>
