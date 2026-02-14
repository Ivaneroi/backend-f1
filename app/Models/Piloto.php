<?php
//BBDD columnas de los pilotos
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Piloto extends Model
{
    use HasFactory;

    protected $table = 'pilotos';

    protected $fillable = [
        'nombre',
        'apellido',
        'nombre_completo',
        'slug',
        'foto',
        'numero',
        'nacionalidad',
        'fecha_nacimiento',
        'equipo_actual',
        'biografia',
        'historial_equipos',
        'debut',
        'victorias',
        'podios',
        'puntos_totales',
        'vueltas_rapidas',
        'mejor_posicion_campeonato',
        'ultimos_resultados',
    ];

    protected $casts = [ //casting de tipo de datos, para asegurarnos que los datos son devueltos en el tipo de dato que queremos
        'fecha_nacimiento' => 'date',
        'victorias' => 'integer',
        'podios' => 'integer',
        'puntos_totales' => 'integer',
        'vueltas_rapidas' => 'integer',
    ];
}