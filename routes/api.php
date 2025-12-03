<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ResultadosController;
use App\Http\Controllers\PilotoController;
use App\Http\Controllers\EscuderiaController;

// ==========================================
// RUTAS DE RESULTADOS (OpenF1 API)
// ==========================================
Route::get('/resultados/sesion', [ResultadosController::class, 'obtenerDatosSesion']);
Route::get('/resultados/ultima-carrera', [ResultadosController::class, 'obtenerUltimaCarrera']);
Route::get('/clasificacion/pilotos', [ResultadosController::class, 'obtenerClasificacionPilotos']);
Route::get('/clasificacion/equipos', [ResultadosController::class, 'obtenerClasificacionEquipos']);

// ==========================================
// RUTAS DE PILOTOS (Base de Datos)
// ==========================================
Route::get('/pilotos', [PilotoController::class, 'index']);
Route::get('/pilotos/{slug}', [PilotoController::class, 'show']);

// ==========================================
// RUTAS DE ESCUDERÍAS (Base de Datos)
// ==========================================
Route::get('/escuderias', [EscuderiaController::class, 'index']);
Route::get('/escuderias/{slug}', [EscuderiaController::class, 'show']);