@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Cabecera del módulo --}}
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-xl shadow-sm border border-slate-200">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Panel de Recepción</h1>
            <p class="text-sm text-slate-500 mt-1">Gestión de habitaciones, eventos del día e incidencias para el personal.</p>
        </div>
        <div class="text-sm text-slate-600 bg-slate-100 px-4 py-2 rounded-lg font-medium">
            Fecha actual: {{ now()->format('d/m/Y') }}
        </div>
    </div>

    {{-- Alertas de confirmación o errores --}}
    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tarjetas de resumen rápido --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
            <p class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Total Habitaciones</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ $resumenHabitaciones['total'] }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
            <p class="text-xs uppercase tracking-wider text-emerald-600 font-semibold">Disponibles / Limpias</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $resumenHabitaciones['disponibles'] }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
            <p class="text-xs uppercase tracking-wider text-sky-600 font-semibold">Ocupadas</p>
            <p class="text-2xl font-bold text-sky-700 mt-1">{{ $resumenHabitaciones['ocupadas'] }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
            <p class="text-xs uppercase tracking-wider text-amber-600 font-semibold">Limpieza / Mantenimiento</p>
            <p class="text-2xl font-bold text-amber-700 mt-1">{{ $resumenHabitaciones['pendientes'] }}</p>
        </div>
    </div>

    {{-- Bloque principal: Formulario + Eventos a la izquierda, Seguimiento de Tareas a la derecha --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Columna izquierda --}}
        <div class="space-y-6">
            {{-- Formulario para crear nueva tarea / incidencia --}}
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <h2 class="text-lg font-bold text-slate-900 mb-4">Nueva Solicitud / Incidencia</h2>

                <form action="{{ route('recepcion.tasks.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Asunto *</label>
                        <input type="text" id="title" name="title" value="{{ old('title') }}" required
                               placeholder="Ej: Limpieza salida, Toallas extra, Avería AC..."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="room_id" class="block text-sm font-medium text-slate-700 mb-1">Habitación</label>
                            <select id="room_id" name="room_id"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                                <option value="">General / Sin hab.</option>
                                @foreach ($habitaciones as $habitacion)
                                    <option value="{{ $habitacion->id }}" @selected(old('room_id') == $habitacion->id)>
                                        Hab. {{ $habitacion->room_number }} (P{{ $habitacion->floor }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="priority" class="block text-sm font-medium text-slate-700 mb-1">Prioridad</label>
                            <select id="priority" name="priority"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                                <option value="Low" @selected(old('priority') === 'Low')>Baja</option>
                                <option value="Medium" @selected(old('priority', 'Medium') === 'Medium')>Media</option>
                                <option value="High" @selected(old('priority') === 'High')>Alta</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Detalles</label>
                        <textarea id="description" name="description" rows="2"
                                  placeholder="Observaciones adicionales para el operario..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">{{ old('description') }}</textarea>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
    <input type="hidden" name="is_urgent" value="0">
    <input type="checkbox" name="is_urgent" value="1" @checked(old('is_urgent'))
           class="rounded border-slate-300 text-red-600 focus:ring-red-500">
    <span class="font-medium text-red-600">Marcar como urgente</span>
</label>

                    <button type="submit"
                            class="w-full bg-slate-900 hover:bg-slate-800 text-amber-400 font-semibold py-2.5 px-4 rounded-lg text-sm transition">
                        Enviar a PDA / Equipo
                    </button>
                </form>
            </div>

            {{-- Eventos programados hoy --}}
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <h2 class="text-lg font-bold text-slate-900 mb-3">Eventos de Hoy</h2>

                @if ($eventosHoy->isEmpty())
                    <p class="text-sm text-slate-500">No hay eventos registrados para hoy.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($eventosHoy as $evento)
                            <li class="py-3 flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-slate-800">{{ $evento->title }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $evento->room ? 'Sala/Hab: ' . $evento->room->room_number : 'Sin sala asignada' }}
                                    </p>
                                </div>
                                <span class="text-xs px-2 py-1 rounded-full bg-amber-100 text-amber-800 font-medium">
                                    {{ $evento->event_status ?? 'Activo' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- Columna derecha (2/3): Seguimiento de tareas --}}
        <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-slate-900">Seguimiento de Solicitudes e Incidencias</h2>
                <span class="text-xs text-slate-500">Últimas {{ $tareasRecientes->count() }} tareas</span>
            </div>

            @if ($tareasRecientes->isEmpty())
                <p class="text-sm text-slate-500 py-8 text-center">Todavía no hay tareas registradas.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                                <th class="py-3 px-2">Hab.</th>
                                <th class="py-3 px-2">Tarea</th>
                                <th class="py-3 px-2">Prioridad</th>
                                <th class="py-3 px-2">Estado</th>
                                <th class="py-3 px-2">Asignado a</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($tareasRecientes as $tarea)
                                <tr class="hover:bg-slate-50">
                                    <td class="py-3 px-2 font-semibold text-slate-800">
                                        {{ $tarea->room?->room_number ?? '—' }}
                                    </td>
                                    <td class="py-3 px-2">
                                        <div class="font-medium text-slate-900 flex items-center gap-2">
                                            <span>{{ $tarea->title }}</span>
                                            @if ($tarea->is_urgent)
                                                <span class="text-[10px] uppercase font-bold px-1.5 py-0.5 rounded bg-red-100 text-red-700">Urgente</span>
                                            @endif
                                        </div>
                                        @if ($tarea->description)
                                            <p class="text-xs text-slate-500 mt-0.5">{{ $tarea->description }}</p>
                                        @endif
                                        @if ($tarea->isRejected() && $tarea->rejection_reason)
                                            <p class="text-xs text-red-600 mt-0.5">Motivo rechazo: {{ $tarea->rejection_reason }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3 px-2 text-xs font-medium">
                                        {{ $tarea->priority }}
                                    </td>
                                    <td class="py-3 px-2">
                                        @php
                                            $colorEstado = match ($tarea->status) {
                                                'Pending' => 'bg-amber-100 text-amber-800',
                                                'Accepted', 'In_Progress' => 'bg-sky-100 text-sky-800',
                                                'Completed' => 'bg-emerald-100 text-emerald-800',
                                                'Rejected' => 'bg-red-100 text-red-800',
                                                default => 'bg-slate-100 text-slate-700',
                                            };
                                        @endphp
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $colorEstado }}">
                                            {{ $tarea->status }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-2 text-xs text-slate-600">
                                        {{ $tarea->assignee?->name ?? 'Sin asignar' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Estado de Habitaciones (Check-in / Check-out rápido) --}}
    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
        <h2 class="text-lg font-bold text-slate-900 mb-4">Estado de Habitaciones</h2>

        @if ($habitaciones->isEmpty())
            <p class="text-sm text-slate-500">No hay habitaciones cargadas en la base de datos.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($habitaciones as $habitacion)
                    <div class="border border-slate-200 rounded-lg p-4 flex flex-col justify-between gap-3 bg-slate-50/50">
                        <div class="flex items-start justify-between">
                            <div>
                                <span class="text-lg font-bold text-slate-900">Hab. {{ $habitacion->room_number }}</span>
                                <p class="text-xs text-slate-500">Planta {{ $habitacion->floor }} · {{ $habitacion->type }}</p>
                            </div>
                            <span class="text-xs font-semibold px-2 py-1 rounded bg-slate-200 text-slate-800">
                                {{ $habitacion->status }}
                            </span>
                        </div>

                        <form action="{{ route('recepcion.rooms.status', $habitacion) }}" method="POST" class="flex gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="flex-1 rounded border border-slate-300 px-2 py-1 text-xs bg-white">
                                <option value="Available" @selected($habitacion->status === 'Available')>Available</option>
                                <option value="Occupied" @selected($habitacion->status === 'Occupied')>Occupied</option>
                                <option value="Cleaning" @selected($habitacion->status === 'Cleaning')>Cleaning</option>
                                <option value="Maintenance" @selected($habitacion->status === 'Maintenance')>Maintenance</option>
                            </select>
                            <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white text-xs px-2.5 py-1 rounded font-medium">
                                Guardar
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection