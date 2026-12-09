<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Event;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class RecepcionController extends Controller
{
    public function index()
    {
        $hoy = Carbon::today();

        // Todas las habitaciones ordenadas por planta y número
        $habitaciones = Room::orderBy('floor')
            ->orderBy('room_number')
            ->get();

        // Eventos activos hoy en el hotel
        $eventosHoy = Event::with('room')
            ->whereDate('start_date', '<=', $hoy)
            ->whereDate('end_date', '>=', $hoy)
            ->orderBy('start_date')
            ->get();

        // Últimas tareas / incidencias registradas (para seguimiento desde Recepción)
        $tareasRecientes = Task::with(['room', 'assignee', 'creator'])
            ->orderByDesc('is_urgent')
            ->latest()
            ->take(15)
            ->get();

        // Contadores rápidos para el resumen superior
        $resumenHabitaciones = [
            'total' => $habitaciones->count(),
            'disponibles' => $habitaciones->filter(fn($h) => in_array(strtolower($h->status), ['available', 'disponible', 'libre', 'clean', 'limpia']))->count(),
            'ocupadas' => $habitaciones->filter(fn($h) => in_array(strtolower($h->status), ['occupied', 'ocupada']))->count(),
            'pendientes' => $habitaciones->filter(fn($h) => in_array(strtolower($h->status), ['dirty', 'sucia', 'cleaning', 'limpieza', 'maintenance', 'mantenimiento']))->count(),
        ];

        return view('recepcion.index', compact(
            'habitaciones',
            'eventosHoy',
            'tareasRecientes',
            'resumenHabitaciones'
        ));
    }

    public function storeTask(Request $request)
    {
        $datosValidados = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'priority' => ['required', 'in:Low,Medium,High'],
            'is_urgent' => ['nullable', 'boolean'],
        ]);

        // Fallback seguro mientras la autenticación esté desactivada en develop
        $creadorId = auth()->id()
            ?? User::where('role', 'recepcion')->value('id')
            ?? User::value('id');

        Task::create([
            'title' => $datosValidados['title'],
            'description' => $datosValidados['description'] ?? null,
            'creator_id' => $creadorId,
            'room_id' => $datosValidados['room_id'] ?? null,
            'priority' => $datosValidados['priority'],
            'is_urgent' => (bool) $request->input('is_urgent', false),
            'status' => 'Pending',
        ]);

        return redirect()
            ->route('recepcion.index')
            ->with('success', 'Incidencia / tarea enviada correctamente al equipo.');
    }

    public function updateRoomStatus(Request $request, Room $habitacion)
    {
        $datosValidados = $request->validate([
            'status' => ['required', 'string', 'max:50'],
        ]);

        $habitacion->update([
            'status' => $datosValidados['status'],
        ]);

        return redirect()
            ->route('recepcion.index')
            ->with('success', "Estado de la habitación {$habitacion->room_number} actualizado.");
    }
}
