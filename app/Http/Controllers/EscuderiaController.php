<?php

namespace App\Http\Controllers;

use App\Models\Escuderia;
use Illuminate\Http\Request;

class EscuderiaController extends Controller
{
    /**
     * Obtener todas las escuderías (para la lista)
     */
    public function index()
    {
        $escuderias = Escuderia::select('id', 'nombre', 'slug', 'logo')
            ->orderBy('nombre', 'asc')
            ->get();

        return response()->json($escuderias)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
    }

    /**
     * Obtener una escudería específica por slug (para la página individual)
     */
    public function show($slug)
    {
        $escuderia = Escuderia::where('slug', $slug)->first();

        if (!$escuderia) {
            return response()->json(['error' => 'Escudería no encontrada'], 404)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }

        return response()->json($escuderia)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
    }
}