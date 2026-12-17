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

        // Lista de usuarios disponibles para asignar tareas
        $trabajadores = User::orderBy('name')->get();

        return view('recepcion.index', compact(
            'habitaciones',
            'eventosHoy',
            'tareasRecientes',
            'resumenHabitaciones',
            'trabajadores'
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

        // Creamos la tarea usando directamente el ID del usuario autenticado (ya no hace falta fallback)
        Task::create([
            'title' => $datosValidados['title'],
            'description' => $datosValidados['description'] ?? null,
            'creator_id' => auth()->id(),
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
        // Validamos que el estado pertenezca únicamente a los 4 valores permitidos
        $datosValidados = $request->validate([
            'status' => ['required', 'in:Available,Occupied,Cleaning,Maintenance'],
        ]);

        $habitacion->update([
            'status' => $datosValidados['status'],
        ]);

        return redirect()
            ->route('recepcion.index')
            ->with('success', "Estado de la habitación {$habitacion->room_number} actualizado.");
    }

    public function checkIn(Room $habitacion)
    {
        // Al hacer check-in, la habitación pasa directamente a estado Occupied
        $habitacion->update([
            'status' => 'Occupied',
        ]);

        return redirect()
            ->route('recepcion.index')
            ->with('success', "Check-in realizado en la habitación {$habitacion->room_number}.");
    }

    public function checkOut(Room $habitacion)
    {
        // Al hacer check-out, la habitación pasa a Cleaning
        $habitacion->update([
            'status' => 'Cleaning',
        ]);

        $tituloTarea = "Limpieza tras check-out - Habitación {$habitacion->room_number}";

        // Evitamos tareas duplicadas si se pulsa el botón de check-out dos veces
        $existeTareaPendiente = Task::where('room_id', $habitacion->id)
            ->where('title', $tituloTarea)
            ->where('status', '!=', 'Completed')
            ->exists();

        if (! $existeTareaPendiente) {
            Task::create([
                'title' => $tituloTarea,
                'description' => 'Limpieza urgente generada automáticamente tras la salida del huésped.',
                'creator_id' => auth()->id(),
                'room_id' => $habitacion->id,
                'priority' => 'High',
                'is_urgent' => true,
                'status' => 'Pending',
            ]);
        }

        return redirect()
            ->route('recepcion.index')
            ->with('success', "Check-out realizado en la habitación {$habitacion->room_number}.");
    }

        public function updateTask(Request $request, Task $tarea)
    {
        // Validamos los campos editables de la tarea desde Recepción
        $datosValidados = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'priority' => ['required', 'in:Low,Medium,High'],
            'is_urgent' => ['nullable', 'boolean'],
            'status' => ['required', 'in:Pending,Accepted,In_Progress,Completed,Rejected'],
            'assignee_id' => ['nullable', 'exists:users,id'],
        ]);

        $tarea->update([
            'title' => $datosValidados['title'],
            'description' => $datosValidados['description'] ?? null,
            'room_id' => $datosValidados['room_id'] ?? null,
            'priority' => $datosValidados['priority'],
            'is_urgent' => (bool) $request->input('is_urgent', false),
            'status' => $datosValidados['status'],
            'assignee_id' => $datosValidados['assignee_id'] ?? null,
        ]);

        return redirect()
            ->route('recepcion.index')
            ->with('success', 'Tarea actualizada correctamente.');
    }

    public function destroyTask(Task $tarea)
    {
        // Eliminamos la tarea si fue creada por error o ya no aplica
        $tarea->delete();

        return redirect()
            ->route('recepcion.index')
            ->with('success', 'Tarea eliminada correctamente.');
    }
}
