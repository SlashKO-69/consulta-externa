<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ArancelController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\ConvenioController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\FichaController;
use App\Http\Controllers\PacienteAuthController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\PacienteCuentaController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\TrasladoController;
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

        // Seguros (convenios) y precios de los servicios (aranceles)
        Route::get('convenios', [ConvenioController::class, 'index'])->name('convenios.index');
        Route::get('convenios/create', [ConvenioController::class, 'create'])->name('convenios.create');
        Route::post('convenios', [ConvenioController::class, 'store'])->name('convenios.store');
        Route::get('convenios/{convenio}/edit', [ConvenioController::class, 'edit'])
            ->whereNumber('convenio')->name('convenios.edit');
        Route::put('convenios/{convenio}', [ConvenioController::class, 'update'])
            ->whereNumber('convenio')->name('convenios.update');
        Route::patch('convenios/{convenio}/baja', [ConvenioController::class, 'baja'])
            ->whereNumber('convenio')->name('convenios.baja');
        Route::patch('convenios/{convenio}/alta', [ConvenioController::class, 'alta'])
            ->whereNumber('convenio')->name('convenios.alta');

        Route::get('aranceles', [ArancelController::class, 'index'])->name('aranceles.index');
        Route::get('aranceles/create', [ArancelController::class, 'create'])->name('aranceles.create');
        Route::post('aranceles', [ArancelController::class, 'store'])->name('aranceles.store');
        Route::get('aranceles/{arancel}/edit', [ArancelController::class, 'edit'])
            ->whereNumber('arancel')->name('aranceles.edit');
        Route::put('aranceles/{arancel}', [ArancelController::class, 'update'])
            ->whereNumber('arancel')->name('aranceles.update');
        Route::patch('aranceles/{arancel}/baja', [ArancelController::class, 'baja'])
            ->whereNumber('arancel')->name('aranceles.baja');
        Route::patch('aranceles/{arancel}/alta', [ArancelController::class, 'alta'])
            ->whereNumber('arancel')->name('aranceles.alta');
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

    // Traslados (referencia y contra-referencia): médico y admisión
    // (el administrador solo consulta; el controlador no le deja escribir)
    Route::middleware('rol:medico,admision')->prefix('traslados')->name('traslados.')->group(function () {
        Route::get('/', [TrasladoController::class, 'index'])->name('index');

        Route::get('consulta/{consulta}/crear', [TrasladoController::class, 'create'])
            ->whereNumber('consulta')->name('create');
        Route::post('consulta/{consulta}', [TrasladoController::class, 'store'])
            ->whereNumber('consulta')->name('store');

        Route::get('{id}', [TrasladoController::class, 'show'])
            ->whereNumber('id')->name('show');
        Route::get('{id}/pdf', [TrasladoController::class, 'pdf'])
            ->whereNumber('id')->name('pdf');
        Route::get('{id}/contra', [TrasladoController::class, 'contra'])
            ->whereNumber('id')->name('contra');
        Route::post('{id}/contra', [TrasladoController::class, 'storeContra'])
            ->whereNumber('id')->name('contra.store');
    });

    // Pagos: los cobra el cajero (el administrador también entra)
    Route::middleware('rol:cajero')->prefix('pagos')->name('pagos.')->group(function () {
        Route::get('/', [PagoController::class, 'index'])->name('index');
        Route::get('cobrar/{ficha}', [PagoController::class, 'create'])
            ->whereNumber('ficha')->name('create');
        Route::post('cobrar/{ficha}', [PagoController::class, 'store'])
            ->whereNumber('ficha')->name('store');
        Route::get('{pago}/recibo', [PagoController::class, 'recibo'])
            ->whereNumber('pago')->name('recibo');
    });

    // Reportes y cuadernos virtuales: administrador y médico (el médico ve solo lo suyo)
    Route::middleware('rol:administrador,medico')->prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/', [ReporteController::class, 'index'])->name('index');
        Route::get('pdf', [ReporteController::class, 'pdf'])->name('pdf');
        Route::get('excel', [ReporteController::class, 'excel'])->name('excel');

        // Gráficos (pantalla y PDF con las imágenes de las gráficas)
        Route::get('graficos', [ReporteController::class, 'graficos'])->name('graficos');
        Route::post('graficos/pdf', [ReporteController::class, 'graficosPdf'])->name('graficos.pdf');
    });
});