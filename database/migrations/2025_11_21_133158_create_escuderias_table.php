<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escuderias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('nombre_completo')->nullable();
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->string('color_principal')->nullable();
            $table->string('base')->nullable();
            $table->string('jefe_equipo')->nullable();
            $table->string('director_tecnico')->nullable();
            $table->text('info_general')->nullable();
            $table->text('pilotos_actuales')->nullable();
            $table->text('historia')->nullable();
            $table->string('coche_actual')->nullable();
            $table->string('motor')->nullable();
            $table->text('info_tecnica')->nullable();
            $table->integer('campeonatos_constructores')->default(0);
            $table->integer('campeonatos_pilotos')->default(0);
            $table->integer('victorias_totales')->default(0);
            $table->integer('podios_totales')->default(0);
            $table->text('resultados_historicos')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escuderias');
    }
};