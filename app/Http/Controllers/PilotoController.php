<?php

namespace App\Http\Controllers;

use App\Models\Piloto;
use Illuminate\Http\Request;

class PilotoController extends Controller
{
    /**
     * Obtener todos los pilotos (para la lista en la pestaña "pilotos")
     */
    public function index()
    {
        $pilotos = Piloto::select('id', 'nombre_completo', 'apellido', 'slug', 'foto') //datos que queremos coger de la BBDD acerca de los pilotos 
            ->orderBy('nombre_completo', 'asc')
            ->get();

        return response()->json($pilotos)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
    }

    //Obtenemos un piloto específico por slug (para la página individual)

    public function show($slug)
    {
        $piloto = Piloto::where('slug', $slug)->first();

        if (!$piloto) {
            return response()->json(['error' => 'Piloto no encontrado'], 404)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }

        return response()->json($piloto)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
    }
}