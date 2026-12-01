<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Room;
use App\Models\User;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    public function index()
    {
        $tasks = Task::with(['room', 'event', 'creator', 'assignee'])
            ->orderByDesc('is_urgent')
            ->orderByDesc('created_at')
            ->get();

        $rooms = Room::orderBy('room_number')->get();
        $workers = User::where('role', 'Trabajador')->orderBy('name')->get();

        return view('tasks.index', compact('tasks', 'rooms', 'workers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'room_id'     => 'nullable|exists:rooms,id',
            'event_id'    => 'nullable|exists:events,id',
            'priority'    => 'nullable|in:Low,Medium,High',
            'is_urgent'   => 'nullable|boolean',
        ]);

        Task::create([
            'title'       => $validated['title'],
            'description' => $validated['description'] ?? null,
            'creator_id'  => Auth::id(),
            'assigned_to' => $validated['assigned_to'] ?? null,
            'room_id'     => $validated['room_id'] ?? null,
            'event_id'    => $validated['event_id'] ?? null,
            'priority'    => $validated['priority'] ?? 'Medium',
            'is_urgent'   => $request->boolean('is_urgent'),
            'status'      => 'Pending',
        ]);

        // Si se crea tarea asociada a una habitación, la marcamos como pendiente de limpieza/revisión
        if (!empty($validated['room_id'])) {
            Room::where('id', $validated['room_id'])->update(['status' => 'Cleaning']);
        }

        return back()->with('success', 'Tarea creada y enviada al panel operativo.');
    }

    public function start($id)
    {
        // Verificar que el operario haya fichado entrada antes de coger tareas
        $hasActiveShift = Shift::where('user_id', Auth::id())
            ->whereNull('clock_out')
            ->exists();

        if (!$hasActiveShift && Auth::user()->role !== 'Admin') {
            return back()->with('error', 'Debes fichar entrada en tu jornada antes de iniciar una tarea.');
        }

        $task = Task::findOrFail($id);

        // Solo se puede iniciar una tarea libre o asignada a este operario
        if ($task->assigned_to && $task->assigned_to !== Auth::id()) {
            return back()->with('error', 'Esta tarea está asignada a otro operario.');
        }

        $task->update([
            'status'      => 'In_Progress',
            'assigned_to' => Auth::id(),
            'accepted_at' => $task->accepted_at ?? now(),
        ]);

        return back()->with('success', 'Tarea iniciada.');
    }

    public function accept($id)
    {
        $task = Task::findOrFail($id);

        // Solo se acepta una tarea pendiente, libre o asignada a este operario
        if ($task->assigned_to && $task->assigned_to !== Auth::id()) {
            return back()->with('error', 'Esta tarea está asignada a otro operario.');
        }

        if ($task->status !== 'Pending') {
            return back()->with('error', 'Solo se pueden aceptar tareas pendientes.');
        }

        $task->markAsAccepted(Auth::id());

        return back()->with('success', 'Tarea aceptada.');
    }

    public function reject(Request $request, $id)
    {
        $task = Task::findOrFail($id);

        // Solo el operario asignado puede rechazar la tarea
        if ($task->assigned_to !== Auth::id()) {
            return back()->with('error', 'Solo puedes rechazar tareas asignadas a ti.');
        }

        $task->markAsRejected($request->input('rejection_reason', 'Rechazada desde terminal PDA'));

        return back()->with('success', 'Tarea rechazada.');
    }

    public function complete($id)
    {
        $task = Task::findOrFail($id);

        // Solo el operario asignado puede completar la tarea
        if ($task->assigned_to !== Auth::id()) {
            return back()->with('error', 'Solo puedes completar tareas asignadas a ti.');
        }

        $task->markAsCompleted();

        // Si la tarea estaba vinculada a una habitación y no quedan otras tareas abiertas en ella, pasa a Available
        if ($task->room_id) {
            $pendingInRoom = Task::where('room_id', $task->room_id)
                ->whereNotIn('status', ['Completed', 'Cancelled', 'Rejected'])
                ->exists();

            if (!$pendingInRoom) {
                Room::where('id', $task->room_id)->update(['status' => 'Available']);
            }
        }

        return back()->with('success', 'Tarea marcada como completada.');
    }
}
