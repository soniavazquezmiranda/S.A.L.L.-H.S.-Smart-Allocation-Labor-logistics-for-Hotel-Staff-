@extends('layouts.app')

@section('content')
    <div class="p-6 bg-white rounded-lg shadow">
        <h1 class="text-2xl font-bold mb-4">Tareas</h1>

        @if (session('success'))
            <div class="mb-4 p-3 rounded bg-green-50 text-green-800">{{ session('success') }}</div>
        @endif

        <table class="min-w-full text-left text-sm">
            <thead class="border-b">
                <tr>
                    <th class="py-2 pr-4">Título</th>
                    <th class="py-2 pr-4">Habitación</th>
                    <th class="py-2 pr-4">Asignada a</th>
                    <th class="py-2 pr-4">Prioridad</th>
                    <th class="py-2 pr-4">Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tasks as $task)
                    <tr class="border-b">
                        <td class="py-2 pr-4">{{ $task->title }}</td>
                        <td class="py-2 pr-4">{{ $task->room?->room_number ?? '—' }}</td>
                        <td class="py-2 pr-4">{{ $task->assignee?->name ?? 'Sin asignar' }}</td>
                        <td class="py-2 pr-4">{{ $task->priority }}</td>
                        <td class="py-2 pr-4">{{ $task->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-slate-500">No hay tareas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
