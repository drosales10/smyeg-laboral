<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<title>Reporte de Utilidades – {{ $patrono->razon_social }}</title>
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
		<p class="sub">Reporte de utilidades por trabajador</p>
	</div>

	@if ($filtros['anio'] !== 'todos' || $filtros['buscar'] !== '' || $filtros['estatus'] !== null)
		<p class="sub">
			Filtros:
			@if ($filtros['anio'] !== 'todos') año {{ $filtros['anio'] }} @endif
			@if ($filtros['buscar'] !== '') · búsqueda "{{ $filtros['buscar'] }}" @endif
			@if ($filtros['estatus'] !== null) · estatus {{ $filtros['estatus'] }} @endif
		</p>
	@endif

	<table>
		<thead>
			<tr>
				<th>Trabajador</th>
				<th>Cédula</th>
				<th>Año</th>
				<th>Meses</th>
				<th>Días</th>
				<th class="right">Monto utilidades</th>
				<th class="right">Neto</th>
				<th>Estatus</th>
			</tr>
		</thead>
		<tbody>
			@forelse ($bonificaciones as $b)
				@php($monto = $b->moneda === 'USD' ? (float) $b->bono_usd : (float) $b->bono_bs)
				<tr>
					<td>{{ $b->empleado?->nombre_completo ?? '—' }}</td>
					<td>{{ $b->empleado?->cedula ?? '—' }}</td>
					<td>{{ $b->anio }}</td>
					<td>{{ $b->meses_laborados }}</td>
					<td>{{ $b->dias_a_pagar }}</td>
					<td class="right">{{ $b->moneda }} {{ formato_monto($monto) }}</td>
					<td class="right">{{ $b->moneda }} {{ formato_monto((float) $b->neto) }}</td>
					<td>{{ $b->estatus === 'aprobado' ? 'Aprobada' : 'Pendiente' }}</td>
				</tr>
			@empty
				<tr><td colspan="8" class="center">Sin utilidades para el filtro.</td></tr>
			@endforelse
			@foreach (['USD', 'BS'] as $moneda)
				<tr class="totales">
					<td colspan="5" class="right">Totales {{ $moneda }}</td>
					<td class="right">{{ $moneda }} {{ formato_monto($totales[$moneda]['monto']) }}</td>
					<td class="right">{{ $moneda }} {{ formato_monto($totales[$moneda]['neto']) }}</td>
					<td></td>
				</tr>
			@endforeach
		</tbody>
	</table>

	<p class="nota">Emitido: {{ now()->format('d/m/Y H:i') }}. Los montos de utilidades se expresan en la moneda de cada cálculo.</p>
</body>
</html>
