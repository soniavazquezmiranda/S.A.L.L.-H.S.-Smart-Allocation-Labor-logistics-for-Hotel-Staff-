<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShiftController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        // Turno abierto actual (sin clock_out)
        $activeShift = Shift::where('user_id', $userId)
            ->whereNull('clock_out')
            ->latest('clock_in')
            ->first();

        // Historial reciente de fichajes del usuario
        $recentShifts = Shift::where('user_id', $userId)
            ->orderByDesc('clock_in')
            ->take(5)
            ->get();

        // Tareas disponibles (sin asignar y pendientes) o ya asignadas a este trabajador
        $tasks = Task::with(['room', 'event', 'creator'])
            ->where(function ($query) use ($userId) {
                $query->where('assigned_to', $userId)
                      ->orWhere(function ($q) {
                          $q->whereNull('assigned_to')
                            ->where('status', 'Pending');
                      });
            })
            ->whereNotIn('status', ['Completed', 'Cancelled', 'Rejected'])
            ->orderByDesc('is_urgent')
            ->orderBy('created_at')
            ->get();

        return view('pda.index', compact('activeShift', 'recentShifts', 'tasks'));
    }

    public function clockIn()
    {
        $userId = Auth::id();

        $alreadyOpen = Shift::where('user_id', $userId)
            ->whereNull('clock_out')
            ->exists();

        if ($alreadyOpen) {
            return back()->with('error', 'Ya tienes una jornada activa en curso.');
        }

        Shift::create([
            'user_id' => $userId,
            'clock_in' => now(),
        ]);

        return back()->with('success', 'Entrada fichada correctamente. Jornada iniciada.');
    }

    public function clockOut()
    {
        $activeShift = Shift::where('user_id', Auth::id())
            ->whereNull('clock_out')
            ->latest('clock_in')
            ->first();

        if (!$activeShift) {
            return back()->with('error', 'No tienes ningún turno abierto para cerrar.');
        }

        $clockOut = now();
        $hours = round($activeShift->clock_in->diffInMinutes($clockOut) / 60, 2);

        $activeShift->update([
            'clock_out' => $clockOut,
            'total_hours' => $hours,
        ]);

        return back()->with('success', "Salida fichada. Tiempo registrado: {$hours} h.");
    }
}