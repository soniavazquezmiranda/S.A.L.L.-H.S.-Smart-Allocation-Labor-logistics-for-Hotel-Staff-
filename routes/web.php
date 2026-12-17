<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\RecepcionController;
use App\Http\Controllers\ComercialController;
use App\Http\Controllers\GobernantaController;

Route::get('/', function () {
    return view('welcome');
});

// Función auxiliar de redirección según rol
$redirectByRole = function ($role) {
    return match($role) {
        'Admin', 'Recepcion' => '/recepcion',
        'Gobernanta'         => '/gobernanta',
        'Comercial'          => '/comercial',
        'Trabajador'         => '/pda',
        default              => '/',
    };
};

// AUTENTICACIÓN
Route::get('/login', function () use ($redirectByRole) {
    if (Auth::check()) {
        return redirect()->to($redirectByRole(Auth::user()->role));
    }
    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) use ($redirectByRole) {
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return redirect()->to($redirectByRole(Auth::user()->role));
    }

    return back()->withErrors(['email' => 'Las credenciales no coinciden con nuestros registros.']);
})->name('login.post');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/login');
})->name('logout');

// RUTAS PROTEGIDAS POR ROL (Admin entra en todas gracias a RoleMiddleware)
Route::middleware(['auth'])->group(function () {

    Route::middleware(['role:Recepcion,Admin'])->group(function () {
    Route::get('/recepcion', [RecepcionController::class, 'index'])->name('recepcion.index');
    Route::post('/recepcion/tareas', [RecepcionController::class, 'storeTask'])->name('recepcion.tasks.store');
    Route::patch('/recepcion/habitaciones/{habitacion}/estado', [RecepcionController::class, 'updateRoomStatus'])->name('recepcion.rooms.status');
    // Rutas para modificar y eliminar tareas desde Recepción
    Route::patch('/recepcion/tareas/{tarea}', [RecepcionController::class, 'updateTask'])->name('recepcion.tasks.update');
    Route::delete('/recepcion/tareas/{tarea}', [RecepcionController::class, 'destroyTask'])->name('recepcion.tasks.destroy');
    // Ruta para eliminar o cancelar una tarea desde recepción
    Route::delete('/recepcion/tareas/{tarea}', [RecepcionController::class, 'destroyTask'])->name('recepcion.tasks.destroy');
    // Rutas para check-in y check-out de habitaciones
    Route::patch('/recepcion/habitaciones/{habitacion}/check-in', [RecepcionController::class, 'checkIn'])->name('recepcion.rooms.checkIn');
    Route::patch('/recepcion/habitaciones/{habitacion}/check-out', [RecepcionController::class, 'checkOut'])->name('recepcion.rooms.checkOut');
});


    Route::middleware(['role:Gobernanta,Admin'])->group(function () {
        Route::get('/gobernanta', [GobernantaController::class, 'index'])->name('gobernanta.index');
        Route::get('/gobernanta/tareas', [TaskController::class, 'index'])->name('tasks.index');
    });

    Route::middleware(['role:Comercial,Admin'])->group(function () {
        Route::get('/comercial', [ComercialController::class, 'index'])->name('comercial.index');
    });

    Route::middleware(['role:Trabajador,Admin'])->group(function () {
        Route::get('/pda', [ShiftController::class, 'index'])->name('pda.index');
    });


    // Creación de tareas (Cualquier departamento de gestión o Admin)
    Route::middleware(['role:Recepcion,Gobernanta,Comercial,Admin'])->group(function () {
        Route::post('/gobernanta/tareas/crear', [TaskController::class, 'store'])->name('tasks.store');
    });

    // Terminal PDA: Fichajes y ejecución de tareas (Trabajador y Admin)
    Route::middleware(['role:Trabajador,Admin'])->group(function () {
        Route::get('/pda', [ShiftController::class, 'index'])->name('pda.index');
        Route::post('/pda/fichar', [ShiftController::class, 'clockIn'])->name('pda.fichar');
        Route::post('/pda/salir', [ShiftController::class, 'clockOut'])->name('pda.salir');

        Route::post('/pda/tarea/{id}/empezar', [TaskController::class, 'start'])->name('tasks.start');
        Route::post('/pda/tarea/{id}/aceptar', [TaskController::class, 'accept'])->name('tasks.accept');
        Route::post('/pda/tarea/{id}/rechazar', [TaskController::class, 'reject'])->name('tasks.reject');
        Route::post('/pda/tarea/{id}/completar', [TaskController::class, 'complete'])->name('tasks.complete');
    });

});