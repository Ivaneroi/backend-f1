<?php

namespace App\Http\Controllers;

use App\Models\Escuderia;
use Illuminate\Http\Request;

class EscuderiaController extends Controller
{
    
     //Obtenemos todas las escuderías (para la lista)
    public function index()
    {
        $escuderias = Escuderia::select('id', 'nombre', 'slug', 'logo') //Consultamos la base de datos: obtenemos solo los campos necesarios y ordenamos por orden alfabético
        // y ordenamos alfabéticamente por nombre
            ->orderBy('nombre', 'asc')
            ->get();

        //Devolvemos las escuderías en JSON  y añadimos headers CORS para permitir peticiones desde el frontend
        return response()->json($escuderias)
            ->header('Access-Control-Allow-Origin', '*') //Permite peticiones desde cualquier origen
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS') //Métodos HTTP permitidos
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization'); //Headers permitidos
    }

    
      //Obtenemos una escudería específica por slug (para la página individual)
    public function show($slug)
    {
        $escuderia = Escuderia::where('slug', $slug)->first(); //Buscamos la escudería en la base de datos usando el slug

        if (!$escuderia) { //Si no encuentra a la escuderia devolvemos el error para informar al usuario
            return response()->json(['error' => 'Escudería no encontrada'], 404)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }

        return response()->json($escuderia) //Si se encuentra, devolvemos todos los datos de la escudería en JSON
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
    }
}