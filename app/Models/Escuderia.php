<?php
//BBDD columnas de los equipos
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Escuderia extends Model
{
    use HasFactory;

    protected $table = 'escuderias';

    protected $fillable = [
        'nombre',
        'nombre_completo',
        'slug',
        'logo',
        'color_principal',
        'base',
        'jefe_equipo',
        'director_tecnico',
        'info_general',
        'pilotos_actuales',
        'historia',
        'coche_actual',
        'motor',
        'info_tecnica',
        'campeonatos_constructores',
        'campeonatos_pilotos',
        'victorias_totales',
        'podios_totales',
        'resultados_historicos',
    ];

    protected $casts = [ //casting de tipo de datos, para asegurarnos que los datos son devueltos en el tipo de dato que queremos
        'campeonatos_constructores' => 'integer',
        'campeonatos_pilotos' => 'integer',
        'victorias_totales' => 'integer',
        'podios_totales' => 'integer',
    ];
}