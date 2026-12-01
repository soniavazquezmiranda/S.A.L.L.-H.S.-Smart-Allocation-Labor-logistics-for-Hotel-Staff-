@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto space-y-4">

    @if (session('success'))
        <div class="p-3 rounded bg-green-50 text-green-800 text-sm">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded bg-red-50 text-red-800 text-sm">{{ session('error') }}</div>
    @endif

    {{-- FICHAJE --}}
    <section class="bg-white rounded-lg shadow p-4 text-center space-y-3">
        <h2 class="text-lg font-bold">Fichaje</h2>

        @if ($activeShift)
            <p class="text-sm text-slate-500">Jornada iniciada a las {{ $activeShift->clock_in->format('H:i') }}</p>
            <form method="POST" action="{{ route('pda.salir') }}">
                @csrf
                <button type="submit" class="w-full py-4 rounded bg-red-600 text-white font-bold">Fichar salida</button>
            </form>
        @else
            <p class="text-sm text-slate-500">Sin jornada activa</p>
            <form method="POST" action="{{ route('pda.fichar') }}">
                @csrf
                <button type="submit" class="w-full py-4 rounded bg-green-600 text-white font-bold">Fichar entrada</button>
            </form>
        @endif
    </section>

    {{-- TAREAS --}}
    <section class="space-y-3">
        <h2 class="text-lg font-bold">Mis tareas</h2>

        @forelse ($tasks as $task)
            @php
                $mine = $task->assigned_to === auth()->id();
                $libre = ! $task->assigned_to;
            @endphp

            <article class="bg-white rounded-lg shadow p-4 space-y-2">
                <div class="flex justify-between items-start gap-2">
                    <h3 class="font-semibold">{{ $task->title }}</h3>
                    @if ($task->is_urgent)
                        <span class="text-xs font-bold text-red-600">URGENTE</span>
                    @endif
                </div>

                <p class="text-sm text-slate-500">
                    Habitación: {{ $task->room?->room_number ?? '—' }} · Prioridad: {{ $task->priority }} · Estado: {{ $task->status }}
                </p>

                @if ($task->description)
                    <p class="text-sm">{{ $task->description }}</p>
                @endif

                <div class="grid grid-cols-2 gap-2 pt-1">
                    @if ($task->status === 'Pending' && ($libre || $mine))
                        <form method="POST" action="{{ route('tasks.accept', $task->id) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 rounded bg-slate-800 text-white text-sm">Aceptar</button>
                        </form>
                    @endif

                    @if ($mine && in_array($task->status, ['Pending', 'Accepted']))
                        <form method="POST" action="{{ route('tasks.reject', $task->id) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 rounded border border-red-600 text-red-600 text-sm">Rechazar</button>
                        </form>
                    @endif

                    @if ($mine && $task->status === 'Accepted')
                        <form method="POST" action="{{ route('tasks.start', $task->id) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 rounded bg-blue-600 text-white text-sm">Empezar</button>
                        </form>
                    @endif

                    @if ($mine && in_array($task->status, ['Accepted', 'In_Progress']))
                        <form method="POST" action="{{ route('tasks.complete', $task->id) }}">
                            @csrf
                            <button type="submit" class="w-full py-2 rounded bg-green-600 text-white text-sm">Completar</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-sm text-slate-500">No tienes tareas pendientes.</p>
        @endforelse
    </section>

    {{-- ÚLTIMOS FICHAJES --}}
    <section class="bg-white rounded-lg shadow p-4 space-y-2">
        <h2 class="text-lg font-bold">Últimos fichajes</h2>
        @forelse ($recentShifts as $shift)
            <div class="flex justify-between text-sm">
                <span>{{ $shift->clock_in->format('d/m H:i') }} – {{ $shift->clock_out?->format('H:i') ?? 'en curso' }}</span>
                <span>{{ $shift->total_hours ? $shift->total_hours.' h' : '' }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">Sin fichajes registrados.</p>
        @endforelse
    </section>

</div>
@endsection
