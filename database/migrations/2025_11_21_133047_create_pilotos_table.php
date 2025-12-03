<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilotos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('nombre_completo');
            $table->string('slug')->unique();
            $table->string('foto')->nullable();
            $table->integer('numero')->nullable();
            $table->string('nacionalidad')->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('equipo_actual')->nullable();
            $table->text('biografia')->nullable();
            $table->text('historial_equipos')->nullable();
            $table->string('debut')->nullable();
            $table->integer('victorias')->default(0);
            $table->integer('podios')->default(0);
            $table->integer('puntos_totales')->default(0);
            $table->integer('vueltas_rapidas')->default(0);
            $table->string('mejor_posicion_campeonato')->nullable();
            $table->text('ultimos_resultados')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilotos');
    }
};