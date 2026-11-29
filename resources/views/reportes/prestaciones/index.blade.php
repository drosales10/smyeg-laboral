@extends('layouts.app')

@section('content')
@php
	$hayFiltros = $filtros['buscar'] !== '' || $filtros['estatus'] !== null || $filtros['desde'] !== null || $filtros['hasta'] !== null;
@endphp
<div class="p-4 mx-4">
	<div class="flex flex-wrap items-center justify-between gap-2 mb-3">
		<div>
			<h1 class="text-xl font-semibold">Reporte de Prestaciones Sociales</h1>
			<p class="text-sm text-gray-600">Capital e intereses pendientes por trabajador.</p>
		</div>
		<a href="{{ route('reportes.prestaciones.pdf', request()->query()) }}" target="_blank" rel="noopener" class="px-3 py-1.5 text-sm bg-red-600 text-white hover:bg-red-700">📄 Exportar PDF</a>
	</div>

	<form method="GET" action="{{ route('reportes.prestaciones.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
		<div class="flex-1 max-w-xs">
			<label class="block text-xs font-medium text-gray-600 mb-1">Buscar</label>
			<input type="text" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Nombre o cédula" class="w-full border border-gray-300 px-2 py-1.5 text-sm">
		</div>
		<div>
			<label class="block text-xs font-medium text-gray-600 mb-1">Estatus</label>
			<select name="estatus" class="border border-gray-300 px-2 py-1.5 text-sm bg-white">
				<option value="">Todos</option>
				<option value="Activo" {{ $filtros['estatus'] === 'Activo' ? 'selected' : '' }}>Activos</option>
				<option value="Inactivo" {{ $filtros['estatus'] === 'Inactivo' ? 'selected' : '' }}>Inactivos</option>
				<option value="Suspendido" {{ $filtros['estatus'] === 'Suspendido' ? 'selected' : '' }}>Suspendidos</option>
			</select>
		</div>
		<div>
			<label class="block text-xs font-medium text-gray-600 mb-1">Ingreso desde</label>
			<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" class="border border-gray-300 px-2 py-1.5 text-sm">
		</div>
		<div>
			<label class="block text-xs font-medium text-gray-600 mb-1">Ingreso hasta</label>
			<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" class="border border-gray-300 px-2 py-1.5 text-sm">
		</div>
		<div>
			<label class="block text-xs font-medium text-gray-600 mb-1">Ordenar por</label>
			<select name="orden" class="border border-gray-300 px-2 py-1.5 text-sm bg-white">
				@foreach ($ordenes as $valor => $etiqueta)
					<option value="{{ $valor }}" {{ $filtros['orden'] === $valor ? 'selected' : '' }}>{{ $etiqueta }}</option>
				@endforeach
			</select>
		</div>
		<div>
			<label class="block text-xs font-medium text-gray-600 mb-1">Dirección</label>
			<select name="direccion" class="border border-gray-300 px-2 py-1.5 text-sm bg-white">
				<option value="asc" {{ $filtros['direccion'] === 'asc' ? 'selected' : '' }}>Ascendente</option>
				<option value="desc" {{ $filtros['direccion'] === 'desc' ? 'selected' : '' }}>Descendente</option>
			</select>
		</div>
		<button class="px-3 py-1.5 text-sm bg-blue-600 text-white hover:bg-blue-700">Filtrar</button>
		@if ($hayFiltros)
			<a href="{{ route('reportes.prestaciones.index') }}" class="px-2 py-1.5 text-sm text-gray-500 hover:text-gray-700">Limpiar</a>
		@endif
	</form>

	@if (! empty($totales))
		<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">
			@foreach ($totales as $moneda => $total)
				<div class="bg-white border border-gray-200 p-3">
					<p class="text-[10px] uppercase text-gray-400 font-semibold">Capital ({{ $moneda }})</p>
					<p class="text-lg font-semibold">{{ $moneda }} {{ formato_monto($total['capital']) }}</p>
				</div>
				<div class="bg-white border border-gray-200 p-3">
					<p class="text-[10px] uppercase text-gray-400 font-semibold">Intereses ({{ $moneda }})</p>
					<p class="text-lg font-semibold text-amber-700">{{ $moneda }} {{ formato_monto($total['intereses']) }}</p>
				</div>
				<div class="bg-white border border-gray-200 p-3">
					<p class="text-[10px] uppercase text-gray-400 font-semibold">Total ({{ $moneda }})</p>
					<p class="text-lg font-semibold text-blue-800">{{ $moneda }} {{ formato_monto($total['saldo']) }}</p>
				</div>
			@endforeach
		</div>
	@endif

	@if ($empleados->isEmpty())
		<div class="text-center py-12 text-gray-400">
			<p class="text-sm">No hay trabajadores que coincidan con los filtros.</p>
		</div>
	@else
		<div class="bg-white border border-gray-200 overflow-x-auto">
			<table class="w-full text-sm">
				<thead class="bg-gray-50 text-gray-600 text-xs uppercase">
					<tr>
						<th class="text-left px-3 py-2">Trabajador</th>
						<th class="text-center px-3 py-2">Ingreso</th>
						<th class="text-center px-3 py-2">Estatus</th>
						<th class="text-center px-3 py-2">Calculado hasta</th>
						<th class="text-right px-3 py-2">Capital</th>
						<th class="text-right px-3 py-2">Intereses pendientes</th>
						<th class="text-right px-3 py-2">Total</th>
						<th class="text-right px-3 py-2">Ver</th>
					</tr>
				</thead>
				<tbody class="divide-y divide-gray-100">
					@foreach ($empleados as $empleado)
						@php
							$fila = $resumen[$empleado->id] ?? ['capital' => 0, 'intereses' => 0, 'saldo' => 0, 'moneda' => $empleado->moneda, 'cierre' => null, 'es_proyeccion' => false];
						@endphp
						<tr class="hover:bg-gray-50">
							<td class="px-3 py-2">
								<div class="font-medium">{{ $empleado->nombre_completo }}</div>
								<div class="text-xs text-gray-400">C.I. {{ $empleado->cedula }}</div>
							</td>
							<td class="px-3 py-2 text-center">{{ $empleado->fecha_ingreso?->format('d/m/Y') ?? '—' }}</td>
							<td class="px-3 py-2 text-center">{{ $empleado->estatus }}</td>
							<td class="px-3 py-2 text-center">
								{{ $fila['cierre']?->format('d/m/Y') ?? '—' }}
								@if ($fila['es_proyeccion'])
									<span class="block text-[10px] text-blue-600">proyección</span>
								@endif
							</td>
							<td class="px-3 py-2 text-right">{{ $fila['moneda'] }} {{ formato_monto($fila['capital']) }}</td>
							<td class="px-3 py-2 text-right text-amber-700">{{ $fila['moneda'] }} {{ formato_monto($fila['intereses']) }}</td>
							<td class="px-3 py-2 text-right font-medium">{{ $fila['moneda'] }} {{ formato_monto($fila['saldo']) }}</td>
							<td class="px-3 py-2 text-right">
								<a href="{{ route('prestaciones.show', $empleado) }}" class="text-xs text-blue-600 hover:underline">Estado de cuenta</a>
							</td>
						</tr>
					@endforeach
				</tbody>
			</table>
		</div>

		<x-paginador :paginador="$empleados" clave="reportes-prestaciones" />
	@endif
</div>
@endsection
