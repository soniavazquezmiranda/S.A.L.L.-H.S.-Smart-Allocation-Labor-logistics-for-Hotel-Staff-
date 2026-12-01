@extends('layouts.app')

@section('content')
<div class="w-full max-w-md md:max-w-5xl mx-auto space-y-5">

    @if (session('success'))
        <div class="p-3 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-900 text-sm">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-xl border border-[#FECDD3] bg-[#fff1f2] text-[#9F1239] text-sm">{{ session('error') }}</div>
    @endif

    {{-- FICHAJE --}}
    <section class="bg-white border border-stone-200 rounded-2xl shadow-sm p-5 text-center space-y-4">
        <h2 class="font-serif text-2xl text-[#2B0D16]">Fichaje</h2>

        @if ($activeShift)
            <p class="text-sm text-stone-500">Jornada iniciada a las <span class="font-semibold text-stone-800">{{ $activeShift->clock_in->format('H:i') }}</span></p>
            <form method="POST" action="{{ route('pda.salir') }}">
                @csrf
                <button type="submit" class="w-full py-4 rounded-xl bg-[#6E263A] hover:bg-[#2B0D16] text-[#FDF8F4] font-semibold tracking-wide transition">Fichar salida</button>
            </form>
        @else
            <p class="text-sm text-stone-500">Sin jornada activa</p>
            <form method="POST" action="{{ route('pda.fichar') }}">
                @csrf
                <button type="submit" class="w-full py-4 rounded-xl bg-[#2B0D16] hover:bg-[#6E263A] text-[#FDF8F4] font-semibold tracking-wide transition">Fichar entrada</button>
            </form>
        @endif
    </section>

    {{-- TAREAS --}}
    <section class="space-y-3">
        <h2 class="font-serif text-2xl text-[#2B0D16]">Mis tareas</h2>

        <div class="grid gap-3 md:grid-cols-2">
            @forelse ($tasks as $task)
                @php
                    $mine = $task->assigned_to === auth()->id();
                    $libre = ! $task->assigned_to;
                @endphp

                <article class="bg-white border border-stone-200 rounded-2xl shadow-sm p-4 space-y-3">
                    <div class="flex justify-between items-start gap-2">
                        <h3 class="font-semibold text-stone-800">{{ $task->title }}</h3>
                        @if ($task->is_urgent)
                            <span class="shrink-0 text-[11px] font-bold tracking-wider uppercase text-[#9F1239] bg-[#fff1f2] border border-[#FECDD3] rounded-full px-2 py-0.5">Urgente</span>
                        @endif
                    </div>

                    <p class="text-sm text-stone-500">
                        Habitación <span class="text-stone-800 font-medium">{{ $task->room?->room_number ?? '—' }}</span>
                        · Prioridad <span class="text-stone-800 font-medium">{{ $task->priority }}</span>
                        · Estado <span class="text-stone-800 font-medium">{{ $task->status }}</span>
                    </p>

                    @if ($task->description)
                        <p class="text-sm text-stone-600">{{ $task->description }}</p>
                    @endif

                    <div class="grid grid-cols-2 gap-2 pt-1">
                        @if ($task->status === 'Pending' && ($libre || $mine))
                            <form method="POST" action="{{ route('tasks.accept', $task->id) }}">
                                @csrf
                                <button type="submit" class="w-full py-2 rounded-lg bg-[#2B0D16] hover:bg-[#6E263A] text-[#FDF8F4] text-sm font-medium transition">Aceptar</button>
                            </form>
                        @endif

                        @if ($mine && in_array($task->status, ['Pending', 'Accepted']))
                            <form method="POST" action="{{ route('tasks.reject', $task->id) }}">
                                @csrf
                                <button type="submit" class="w-full py-2 rounded-lg border border-[#6E263A] text-[#6E263A] hover:bg-[#fff1f2] text-sm font-medium transition">Rechazar</button>
                            </form>
                        @endif

                        @if ($mine && $task->status === 'Accepted')
                            <form method="POST" action="{{ route('tasks.start', $task->id) }}">
                                @csrf
                                <button type="submit" class="w-full py-2 rounded-lg bg-stone-700 hover:bg-stone-800 text-[#FDF8F4] text-sm font-medium transition">Empezar</button>
                            </form>
                        @endif

                        @if ($mine && in_array($task->status, ['Accepted', 'In_Progress']))
                            <form method="POST" action="{{ route('tasks.complete', $task->id) }}">
                                @csrf
                                <button type="submit" class="w-full py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-medium transition">Completar</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="md:col-span-2 text-sm text-stone-500 bg-white border border-stone-200 rounded-2xl p-4">No tienes tareas pendientes.</p>
            @endforelse
        </div>
    </section>

    {{-- ÚLTIMOS FICHAJES --}}
    <section class="bg-white border border-stone-200 rounded-2xl shadow-sm p-5 space-y-3">
        <h2 class="font-serif text-2xl text-[#2B0D16]">Últimos fichajes</h2>
        @forelse ($recentShifts as $shift)
            <div class="flex justify-between text-sm border-b border-stone-100 pb-2 last:border-0">
                <span class="text-stone-700">{{ $shift->clock_in->format('d/m H:i') }} – {{ $shift->clock_out?->format('H:i') ?? 'en curso' }}</span>
                <span class="font-medium text-[#6E263A]">{{ $shift->total_hours ? $shift->total_hours.' h' : '' }}</span>
            </div>
        @empty
            <p class="text-sm text-stone-500">Sin fichajes registrados.</p>
        @endforelse
    </section>

</div>
@endsection
