@extends('layouts.app')

@section('content')
@php
	$hayFiltros = $filtros['anio'] !== 'todos' || $filtros['buscar'] !== '' || $filtros['estatus'] !== null || $filtros['moneda'] !== null;
@endphp
<div class="p-4 mx-4">
	<div class="flex flex-wrap items-center justify-between gap-2 mb-3">
		<div>
			<h1 class="text-xl font-semibold">Reporte de Utilidades</h1>
			<p class="text-sm text-gray-600">Monto de utilidades por trabajador, filtrado por año.</p>
		</div>
		<a href="{{ route('reportes.utilidades.pdf', request()->query()) }}" target="_blank" rel="noopener" class="px-3 py-1.5 text-sm bg-red-600 text-white hover:bg-red-700">📄 Exportar PDF</a>
	</div>

	<form method="GET" action="{{ route('reportes.utilidades.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
		<div>
			<label class="block text-xs font-medium text-gray-600 mb-1">Año</label>
			<select name="anio" class="border border-gray-300 px-2 py-1.5 text-sm bg-white">
				<option value="todos" {{ $filtros['anio'] === 'todos' ? 'selected' : '' }}>Todos</option>
				@foreach ($anios as $anio)
					<option value="{{ $anio }}" {{ $filtros['anio'] === (string) $anio ? 'selected' : '' }}>{{ $anio }}</option>
				@endforeach
			</select>
		</div>
		<div class="flex-1 max-w-xs">
			<label class="block text-xs font-medium text-gray-600 mb-1">Buscar</label>
			<input type="text" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Nombre o cédula" class="w-full border border-gray-300 px-2 py-1.5 text-sm">
		</div>
		<div>
			<label class="block text-xs font-medium text-gray-600 mb-1">Estatus</label>
			<select name="estatus" class="border border-gray-300 px-2 py-1.5 text-sm bg-white">
				<option value="">Todos</option>
				<option value="calculado" {{ $filtros['estatus'] === 'calculado' ? 'selected' : '' }}>Pendiente</option>
				<option value="aprobado" {{ $filtros['estatus'] === 'aprobado' ? 'selected' : '' }}>Aprobada</option>
			</select>
		</div>
		<div>
			<label class="block text-xs font-medium text-gray-600 mb-1">Moneda</label>
			<select name="moneda" class="border border-gray-300 px-2 py-1.5 text-sm bg-white">
				<option value="">Todas</option>
				<option value="USD" {{ $filtros['moneda'] === 'USD' ? 'selected' : '' }}>USD</option>
				<option value="BS" {{ $filtros['moneda'] === 'BS' ? 'selected' : '' }}>Bs.</option>
			</select>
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
			<a href="{{ route('reportes.utilidades.index') }}" class="px-2 py-1.5 text-sm text-gray-500 hover:text-gray-700">Limpiar</a>
		@endif
	</form>

	<div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
		@foreach (['USD', 'BS'] as $moneda)
			<div class="bg-white border border-gray-200 p-3">
				<p class="text-[10px] uppercase text-gray-400 font-semibold">Monto utilidades ({{ $moneda }})</p>
				<p class="text-lg font-semibold">{{ $moneda === 'USD' ? 'USD' : 'Bs.' }} {{ formato_monto($totales[$moneda]['monto']) }}</p>
				<p class="text-xs text-gray-500">Neto: {{ $moneda === 'USD' ? 'USD' : 'Bs.' }} {{ formato_monto($totales[$moneda]['neto']) }}</p>
			</div>
		@endforeach
	</div>

	@if ($bonificaciones->isEmpty())
		<div class="text-center py-12 text-gray-400">
			<p class="text-sm">No hay utilidades para el filtro seleccionado.</p>
		</div>
	@else
		<div class="bg-white border border-gray-200 overflow-x-auto">
			<table class="w-full text-sm">
				<thead class="bg-gray-50 text-gray-600 text-xs uppercase">
					<tr>
						<th class="text-left px-3 py-2">Trabajador</th>
						<th class="text-center px-3 py-2">Año</th>
						<th class="text-center px-3 py-2">Meses</th>
						<th class="text-center px-3 py-2">Días</th>
						<th class="text-right px-3 py-2">Monto utilidades</th>
						<th class="text-right px-3 py-2">Neto</th>
						<th class="text-center px-3 py-2">Estatus</th>
						<th class="text-right px-3 py-2">Ver</th>
					</tr>
				</thead>
				<tbody class="divide-y divide-gray-100">
					@foreach ($bonificaciones as $b)
						@php
							$monto = $b->moneda === 'USD' ? (float) $b->bono_usd : (float) $b->bono_bs;
						@endphp
						<tr class="hover:bg-gray-50">
							<td class="px-3 py-2">
								<div class="font-medium">{{ $b->empleado?->nombre_completo ?? '—' }}</div>
								<div class="text-xs text-gray-400">C.I. {{ $b->empleado?->cedula ?? '—' }}</div>
							</td>
							<td class="px-3 py-2 text-center">{{ $b->anio }}</td>
							<td class="px-3 py-2 text-center">{{ $b->meses_laborados }}</td>
							<td class="px-3 py-2 text-center">{{ $b->dias_a_pagar }}</td>
							<td class="px-3 py-2 text-right font-medium">{{ $b->moneda }} {{ formato_monto($monto) }}</td>
							<td class="px-3 py-2 text-right">{{ $b->moneda }} {{ formato_monto((float) $b->neto) }}</td>
							<td class="px-3 py-2 text-center">
								<span class="inline-flex text-[10px] px-2 py-0.5 {{ $b->estatus === 'aprobado' ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700' }}">
									{{ $b->estatus === 'aprobado' ? 'Aprobada' : 'Pendiente' }}
								</span>
							</td>
							<td class="px-3 py-2 text-right">
								<a href="{{ route('utilidades.show', $b) }}" class="text-xs text-blue-600 hover:underline">Ver</a>
							</td>
						</tr>
					@endforeach
				</tbody>
			</table>
		</div>

		<x-paginador :paginador="$bonificaciones" clave="reportes-utilidades" />
	@endif
</div>
@endsection
