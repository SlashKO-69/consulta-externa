<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\FichaController;
use App\Http\Controllers\PacienteAuthController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\PacienteCuentaController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\TriajeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

// ===== Portal del paciente =====
Route::get('/paciente/registro', [PacienteAuthController::class, 'mostrarRegistro'])->name('paciente.registro');
Route::post('/paciente/registro', [PacienteAuthController::class, 'registrar'])
    ->middleware('throttle:5,1')->name('paciente.registrar');
Route::post('/paciente/login', [PacienteAuthController::class, 'login'])
    ->middleware('throttle:5,1')->name('paciente.login');

Route::middleware('auth:paciente')->prefix('paciente')->name('paciente.')->group(function () {
    Route::post('logout', [PacienteAuthController::class, 'logout'])->name('logout');
    Route::get('/', [PortalController::class, 'inicio'])->name('inicio');
    Route::get('reservar', [PortalController::class, 'reservar'])->name('reservar');
    Route::post('reservar', [PortalController::class, 'guardar'])->name('reservar.guardar');
    Route::patch('reservas/{ficha}/cancelar', [PortalController::class, 'cancelar'])->name('reservas.cancelar');
    Route::get('reservas/{ficha}/comprobante', [PortalController::class, 'comprobante'])->name('reservas.comprobante');
});

// ===== Personal de salud =====
Route::middleware(['auth', 'rol'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');

    // Mi cuenta (cualquier empleado)
    Route::get('/cuenta', [CuentaController::class, 'edit'])->name('cuenta.edit');
    Route::put('/cuenta/password', [CuentaController::class, 'update'])->name('cuenta.password');

    // Mi horario (cualquier empleado)
    Route::get('/mi-horario', [AgendaController::class, 'mio'])->name('horario.mio');

    // Solo administrador
    Route::middleware('rol:administrador')->group(function () {
        Route::resource('empleados', EmpleadoController::class)->except(['show', 'destroy']);
        Route::patch('empleados/{empleado}/baja', [EmpleadoController::class, 'baja'])->name('empleados.baja');
        Route::patch('empleados/{empleado}/alta', [EmpleadoController::class, 'alta'])->name('empleados.alta');
    });

    // Admisión (el administrador también entra)
    Route::middleware('rol:admision')->group(function () {
        Route::get('pacientes/verificar', [PacienteController::class, 'verificar'])->name('pacientes.verificar');
        Route::post('pacientes/verificar', [PacienteController::class, 'comprobar'])->name('pacientes.comprobar');
        Route::resource('pacientes', PacienteController::class)->except(['show', 'destroy']);
        Route::patch('pacientes/{paciente}/cuenta-web/reiniciar', [PacienteCuentaController::class, 'reiniciar'])
            ->name('pacientes.cuenta.reiniciar');

        // Horarios del personal (agenda): semana, lista por empleado y carga mensual
        Route::get('agendas/lista', [AgendaController::class, 'lista'])->name('agendas.lista');
        Route::get('agendas/lote', [AgendaController::class, 'loteCreate'])->name('agendas.lote');
        Route::post('agendas/lote', [AgendaController::class, 'loteStore'])->name('agendas.lote.store');
        Route::resource('agendas', AgendaController::class)->except(['show']);
        Route::patch('agendas/{agenda}/cerrar', [AgendaController::class, 'cerrar'])->name('agendas.cerrar');
        Route::patch('agendas/{agenda}/abrir', [AgendaController::class, 'abrir'])->name('agendas.abrir');

        Route::resource('fichas', FichaController::class)->only(['index', 'create', 'store']);
        Route::get('fichas/{ficha}/comprobante', [FichaController::class, 'comprobante'])->name('fichas.comprobante');
        Route::patch('fichas/{ficha}/admitir', [FichaController::class, 'admitir'])->name('fichas.admitir');
        Route::patch('fichas/{ficha}/cancelar', [FichaController::class, 'cancelar'])->name('fichas.cancelar');
        Route::patch('fichas/{ficha}/no-asistio', [FichaController::class, 'noAsistio'])->name('fichas.noasistio');
    });

    // Triaje: lo VEN enfermero y médico (el administrador también)
    Route::middleware('rol:enfermero,medico')->group(function () {
        Route::get('triaje', [TriajeController::class, 'index'])->name('triaje.index');
        Route::get('triaje/{triaje}', [TriajeController::class, 'show'])
            ->whereNumber('triaje')->name('triaje.show');
    });

    // Triaje: lo REGISTRA y CORRIGE solo el enfermero (el administrador también)
    Route::middleware('rol:enfermero')->group(function () {
        Route::get('triaje/create', [TriajeController::class, 'create'])->name('triaje.create');
        Route::post('triaje', [TriajeController::class, 'store'])->name('triaje.store');
        Route::get('triaje/{triaje}/edit', [TriajeController::class, 'edit'])->name('triaje.edit');
        Route::put('triaje/{triaje}', [TriajeController::class, 'update'])->name('triaje.update');
    });

    // Consulta médica: la atiende solo el médico
    Route::middleware('rol:medico')->prefix('consulta')->name('consulta.')->group(function () {
        Route::get('/', [ConsultaController::class, 'index'])->name('index');
        Route::get('atender/{ficha}', [ConsultaController::class, 'create'])
            ->whereNumber('ficha')->name('create');
        Route::post('atender/{ficha}', [ConsultaController::class, 'store'])
            ->whereNumber('ficha')->name('store');
        Route::get('{consulta}', [ConsultaController::class, 'show'])
            ->whereNumber('consulta')->name('show');
    });

    // Reportes y cuadernos virtuales: administrador y médico (el médico ve solo lo suyo)
    Route::middleware('rol:administrador,medico')->prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/', [ReporteController::class, 'index'])->name('index');
        Route::get('pdf', [ReporteController::class, 'pdf'])->name('pdf');
        Route::get('excel', [ReporteController::class, 'excel'])->name('excel');
    });
});