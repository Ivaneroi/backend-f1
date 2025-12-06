<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;


class ResultadosController extends Controller
{
    private $baseUrl = 'https://api.openf1.org/v1';
    
    // ⚡ CAMBIO CRÍTICO: Aumentar caché a 6 horas (21600 segundos)
    // Los datos de clasificación solo cambian cuando hay una carrera (1 vez por semana)
    private $cacheDuration = 21600; // 6 horas
    
    // Caché más corto para sesiones individuales (30 minutos)
    private $sessionCacheDuration = 1800; // 30 minutos

    /**
     * Obtener datos de una sesión específica
     */
    public function obtenerDatosSesion(Request $request)
    {
        $countryName = $request->query('country');
        $sessionType = $request->query('session');
        $year = $request->query('year', 2025);

        if (!$countryName || !$sessionType) {
            return response()->json(['error' => 'Faltan parámetros'], 400);
        }

        $cacheKey = "session_{$countryName}_{$sessionType}_{$year}";

        // Usar caché más corto para sesiones individuales
        $data = Cache::remember($cacheKey, $this->sessionCacheDuration, function () use ($countryName, $sessionType, $year) {
            try {
                // 1. Obtener sesión
                $sesion = $this->obtenerSesionPorTipo($countryName, $sessionType, $year);
                
                if (!$sesion) {
                    return ['error' => 'Sesión no encontrada'];
                }

                $sessionKey = $sesion['session_key'];
                $esCarrera = $sessionType === 'Race';

                // 2. Obtener datos en paralelo
                $posiciones = $this->obtenerResultadosCarrera($sessionKey);
                $pilotos = $this->obtenerPilotos($sessionKey);
                
                $intervalos = [];
                $vueltas = [];

                if ($esCarrera) {
                    $intervalos = $this->obtenerIntervalos($sessionKey);
                } else {
                    $vueltas = $this->obtenerVueltas($sessionKey);
                }

                if (empty($posiciones)) {
                    return ['error' => 'No hay datos de clasificación'];
                }

                // 3. Construir resultados
                $resultados = array_map(function ($pos) use ($pilotos, $intervalos, $vueltas, $esCarrera, $posiciones, $sessionType) {
                    $piloto = collect($pilotos)->firstWhere('driver_number', $pos['driver_number']);
                    
                    $tiempoIntervalo = '---';
                    
                    if ($esCarrera) {
                        $intervalo = collect($intervalos)->firstWhere('driver_number', $pos['driver_number']);
                        $tiempoIntervalo = $intervalo['gap_to_leader'] ?? $intervalo['interval'] ?? '---';
                    } else {
                        $vuelta = collect($vueltas)->firstWhere('driver_number', $pos['driver_number']);
                        if ($vuelta && isset($vuelta['lap_duration'])) {
                            $tiempoIntervalo = $this->formatearTiempo($vuelta['lap_duration']);
                            
                            if ($pos['position'] != 1) {
                                $vueltaLider = collect($vueltas)->first(function ($v) use ($posiciones) {
                                    $lider = collect($posiciones)->firstWhere('position', 1);
                                    return $lider && $v['driver_number'] === $lider['driver_number'];
                                });
                                
                                if ($vueltaLider) {
                                    $diff = $this->calcularDiferencia($vueltaLider['lap_duration'], $vuelta['lap_duration']);
                                    $tiempoIntervalo = $this->formatearTiempo($vuelta['lap_duration']) . " ({$diff})";
                                }
                            }
                        }
                    }
                    
                    return [
                        'posicion' => $pos['position'],
                        'numeroPiloto' => $pos['driver_number'],
                        'nombreCompleto' => $piloto ? "{$piloto['first_name']} {$piloto['last_name']}" : 'Desconocido',
                        'nombreCorto' => $piloto['name_acronym'] ?? '---',
                        'apellido' => $piloto['last_name'] ?? 'Desconocido',
                        'equipo' => $piloto['team_name'] ?? 'Desconocido',
                        'intervalo' => $tiempoIntervalo,
                        'puntos' => $sessionType === 'Race' ? $this->calcularPuntos($pos['position']) : 0,
                    ];
                }, $posiciones);

                return [
                    'sesion' => [
                        'nombre' => $sesion['session_name'],
                        'circuito' => $sesion['circuit_short_name'],
                        'fecha' => $sesion['date_start'],
                        'pais' => $sesion['country_name'],
                    ],
                    'resultados' => $resultados,
                ];

            } catch (\Exception $e) {
                return ['error' => 'Error al obtener datos: ' . $e->getMessage()];
            }
        });

        if (isset($data['error'])) {
            return response()->json($data, 404);
        }

        return response()->json($data);
    }

    /**
     * ====================================================
     * MÉTODO 1: Obtener la última carrera disputada
     * ====================================================
     */
    public function obtenerUltimaCarrera(Request $request)
    {
        $year = $request->query('year', 2025);
        
        $cacheKey = "ultima_carrera_{$year}";

        // Usar caché largo (6 horas)
        $data = Cache::remember($cacheKey, $this->cacheDuration, function () use ($year) {
            try {
                // 1. Obtener todas las carreras del año
                $response = Http::timeout(10)->get("{$this->baseUrl}/sessions", [
                    'year' => $year,
                    'session_name' => 'Race'
                ]);

                if (!$response->successful()) {
                    return ['error' => 'No se pudieron obtener las carreras'];
                }

                $carreras = $response->json();
                
                if (empty($carreras)) {
                    return ['error' => 'No hay carreras disponibles'];
                }

                // 2. Filtrar carreras pasadas y obtener la más reciente
                $ahora = now();
                $carrerasPasadas = array_filter($carreras, function($c) use ($ahora) {
                    return isset($c['date_end']) && strtotime($c['date_end']) < $ahora->timestamp;
                });

                if (empty($carrerasPasadas)) {
                    return ['error' => 'No hay carreras disputadas aún'];
                }

                // Ordenar por fecha descendente
                usort($carrerasPasadas, function($a, $b) {
                    return strtotime($b['date_start']) - strtotime($a['date_start']);
                });

                $ultimaCarrera = $carrerasPasadas[0];
                $sessionKey = $ultimaCarrera['session_key'];

                // 3. Obtener resultados y pilotos
                $posiciones = $this->obtenerResultadosCarrera($sessionKey);
                $pilotos = $this->obtenerPilotos($sessionKey);

                if (empty($posiciones)) {
                    return ['error' => 'No hay resultados disponibles'];
                }

                // 4. Construir podio (top 3)
                $podio = array_slice(array_map(function($pos) use ($pilotos) {
                    $piloto = collect($pilotos)->firstWhere('driver_number', $pos['driver_number']);
                    
                    return [
                        'posicion' => $pos['position'],
                        'numeroPiloto' => $pos['driver_number'],
                        'nombreCompleto' => $piloto ? "{$piloto['first_name']} {$piloto['last_name']}" : 'Desconocido',
                        'apellido' => $piloto['last_name'] ?? 'Desconocido',
                        'equipo' => $piloto['team_name'] ?? 'Desconocido',
                        'puntos' => $this->calcularPuntos($pos['position']),
                    ];
                }, $posiciones), 0, 3);

                return [
                    'carrera' => [
                        'nombre' => $ultimaCarrera['meeting_name'] ?? $ultimaCarrera['country_name'],
                        'circuito' => $ultimaCarrera['circuit_short_name'],
                        'pais' => $ultimaCarrera['country_name'],
                        'fecha' => $ultimaCarrera['date_start'],
                    ],
                    'podio' => $podio,
                ];

            } catch (\Exception $e) {
                return ['error' => 'Error al obtener última carrera: ' . $e->getMessage()];
            }
        });

        if (isset($data['error'])) {
            return response()->json($data, 500);
        }

        return response()->json($data);
    }

    /**
     * ====================================================
     * MÉTODO 2: Clasificación general de pilotos (OPTIMIZADO)
     * ====================================================
     */
    public function obtenerClasificacionPilotos(Request $request)
    {
        $year = $request->query('year', 2025);
        
        $cacheKey = "clasificacion_pilotos_{$year}";

        // ⚡ CACHÉ DE 6 HORAS - Solo se actualiza cuando hay una carrera nueva
        $data = Cache::remember($cacheKey, $this->cacheDuration, function () use ($year) {
            try {
                // 1. Obtener todas las carreras disputadas
                $response = Http::timeout(10)->get("{$this->baseUrl}/sessions", [
                    'year' => $year,
                    'session_name' => 'Race'
                ]);

                if (!$response->successful()) {
                    return [];
                }

                $carreras = $response->json();
                
                // Filtrar carreras pasadas
                $ahora = now();
                $carrerasPasadas = array_filter($carreras, function($c) use ($ahora) {
                    return isset($c['date_end']) && strtotime($c['date_end']) < $ahora->timestamp;
                });

                if (empty($carrerasPasadas)) {
                    return [];
                }

                // 2. Acumular puntos de todos los pilotos
                $pilotos = [];
                
                foreach ($carrerasPasadas as $carrera) {
                    $sessionKey = $carrera['session_key'];
                    
                    // Usar caché también para cada carrera individual
                    $cacheKeyCarrera = "carrera_resultados_{$sessionKey}";
                    $datosCarrera = Cache::remember($cacheKeyCarrera, $this->cacheDuration, function () use ($sessionKey) {
                        return [
                            'posiciones' => $this->obtenerResultadosCarrera($sessionKey),
                            'pilotos' => $this->obtenerPilotos($sessionKey)
                        ];
                    });

                    $posiciones = $datosCarrera['posiciones'];
                    $datosPilotos = $datosCarrera['pilotos'];

                    foreach ($posiciones as $pos) {
                        $driverNum = $pos['driver_number'];
                        $puntos = $this->calcularPuntos($pos['position']);

                        if (!isset($pilotos[$driverNum])) {
                            $piloto = collect($datosPilotos)->firstWhere('driver_number', $driverNum);
                            
                            $pilotos[$driverNum] = [
                                'numeroPiloto' => $driverNum,
                                'nombreCompleto' => $piloto ? "{$piloto['first_name']} {$piloto['last_name']}" : 'Desconocido',
                                'apellido' => $piloto['last_name'] ?? 'Desconocido',
                                'equipo' => $piloto['team_name'] ?? 'Desconocido',
                                'puntos' => 0,
                            ];
                        }

                        $pilotos[$driverNum]['puntos'] += $puntos;
                    }
                }

                // 3. Ordenar por puntos
                $clasificacion = array_values($pilotos);
                usort($clasificacion, function($a, $b) {
                    return $b['puntos'] - $a['puntos'];
                });

                // 4. Añadir posición
                foreach ($clasificacion as $i => &$p) {
                    $p['posicion'] = $i + 1;
                }

                return $clasificacion;

            } catch (\Exception $e) {
                Log::error('Error en obtenerClasificacionPilotos: ' . $e->getMessage());
                return [];
            }
        });

        return response()->json($data);
    }

    /**
     * ====================================================
     * MÉTODO 3: Clasificación general de equipos (OPTIMIZADO)
     * ====================================================
     */
    public function obtenerClasificacionEquipos(Request $request)
    {
        $year = $request->query('year', 2025);
        
        $cacheKey = "clasificacion_equipos_{$year}";

        // ⚡ CACHÉ DE 6 HORAS - Solo se actualiza cuando hay una carrera nueva
        $data = Cache::remember($cacheKey, $this->cacheDuration, function () use ($year) {
            try {
                // 1. Obtener todas las carreras disputadas
                $response = Http::timeout(10)->get("{$this->baseUrl}/sessions", [
                    'year' => $year,
                    'session_name' => 'Race'
                ]);

                if (!$response->successful()) {
                    return [];
                }

                $carreras = $response->json();
                
                // Filtrar carreras pasadas
                $ahora = now();
                $carrerasPasadas = array_filter($carreras, function($c) use ($ahora) {
                    return isset($c['date_end']) && strtotime($c['date_end']) < $ahora->timestamp;
                });

                if (empty($carrerasPasadas)) {
                    return [];
                }

                // 2. Acumular puntos por equipo
                $equipos = [];
                
                foreach ($carrerasPasadas as $carrera) {
                    $sessionKey = $carrera['session_key'];
                    
                    // Reutilizar caché de carreras del método anterior
                    $cacheKeyCarrera = "carrera_resultados_{$sessionKey}";
                    $datosCarrera = Cache::remember($cacheKeyCarrera, $this->cacheDuration, function () use ($sessionKey) {
                        return [
                            'posiciones' => $this->obtenerResultadosCarrera($sessionKey),
                            'pilotos' => $this->obtenerPilotos($sessionKey)
                        ];
                    });

                    $posiciones = $datosCarrera['posiciones'];
                    $pilotos = $datosCarrera['pilotos'];

                    foreach ($posiciones as $pos) {
                        $piloto = collect($pilotos)->firstWhere('driver_number', $pos['driver_number']);
                        
                        if (!$piloto || !isset($piloto['team_name'])) {
                            continue;
                        }

                        $teamName = $piloto['team_name'];
                        $puntos = $this->calcularPuntos($pos['position']);

                        if (!isset($equipos[$teamName])) {
                            $equipos[$teamName] = [
                                'nombre' => $teamName,
                                'puntos' => 0,
                            ];
                        }

                        $equipos[$teamName]['puntos'] += $puntos;
                    }
                }

                // 3. Ordenar por puntos
                $clasificacion = array_values($equipos);
                usort($clasificacion, function($a, $b) {
                    return $b['puntos'] - $a['puntos'];
                });

                // 4. Añadir posición
                foreach ($clasificacion as $i => &$e) {
                    $e['posicion'] = $i + 1;
                }

                return $clasificacion;

            } catch (\Exception $e) {
                Log::error('Error en obtenerClasificacionEquipos: ' . $e->getMessage());
                return [];
            }
        });

        return response()->json($data);
    }

    // ==========================================
    // MÉTODOS PRIVADOS
    // ==========================================

    private function obtenerSesionPorTipo($countryName, $sessionType, $year)
    {
        $response = Http::timeout(10)->get("{$this->baseUrl}/sessions", [
            'year' => $year,
            'country_name' => $countryName,
            'session_name' => $sessionType,
        ]);

        if ($response->successful()) {
            $data = $response->json();
            return $data[0] ?? null;
        }

        return null;
    }

    private function obtenerResultadosCarrera($sessionKey)
    {
        $response = Http::timeout(10)->get("{$this->baseUrl}/position", [
            'session_key' => $sessionKey,
        ]);

        if (!$response->successful()) {
            return [];
        }

        $data = $response->json();
        
        if (empty($data)) {
            return [];
        }

        // Filtrar posiciones finales
        $posicionesFinales = [];
        foreach ($data as $pos) {
            $driverNum = $pos['driver_number'];
            if (!isset($posicionesFinales[$driverNum]) || 
                strtotime($pos['date']) > strtotime($posicionesFinales[$driverNum]['date'])) {
                $posicionesFinales[$driverNum] = $pos;
            }
        }

        $resultado = array_filter(array_values($posicionesFinales), function ($p) {
            return isset($p['position']);
        });

        usort($resultado, function ($a, $b) {
            return $a['position'] - $b['position'];
        });

        return $resultado;
    }

    private function obtenerPilotos($sessionKey)
    {
        $response = Http::timeout(10)->get("{$this->baseUrl}/drivers", [
            'session_key' => $sessionKey,
        ]);

        return $response->successful() ? $response->json() : [];
    }

    private function obtenerIntervalos($sessionKey)
    {
        $response = Http::timeout(10)->get("{$this->baseUrl}/intervals", [
            'session_key' => $sessionKey,
        ]);

        if (!$response->successful()) {
            return [];
        }

        $data = $response->json();
        
        if (empty($data)) {
            return [];
        }

        $intervalosFinales = [];
        foreach ($data as $interval) {
            $driverNum = $interval['driver_number'];
            if (!isset($intervalosFinales[$driverNum]) || 
                strtotime($interval['date']) > strtotime($intervalosFinales[$driverNum]['date'])) {
                $intervalosFinales[$driverNum] = $interval;
            }
        }

        return array_values($intervalosFinales);
    }

    private function obtenerVueltas($sessionKey)
    {
        $response = Http::timeout(10)->get("{$this->baseUrl}/laps", [
            'session_key' => $sessionKey,
        ]);

        if (!$response->successful()) {
            return [];
        }

        $data = $response->json();
        
        if (empty($data)) {
            return [];
        }

        $vueltasRapidas = [];
        foreach ($data as $lap) {
            if (!($lap['is_pit_out_lap'] ?? true) && 
                isset($lap['lap_duration']) && 
                $lap['lap_duration'] > 0) {
                
                $driverNum = $lap['driver_number'];
                
                if (!isset($vueltasRapidas[$driverNum]) || 
                    $lap['lap_duration'] < $vueltasRapidas[$driverNum]['lap_duration']) {
                    $vueltasRapidas[$driverNum] = $lap;
                }
            }
        }

        return array_values($vueltasRapidas);
    }

    private function calcularPuntos($posicion)
    {
        $puntos = [
            1 => 25, 2 => 18, 3 => 15, 4 => 12, 5 => 10,
            6 => 8, 7 => 6, 8 => 4, 9 => 2, 10 => 1
        ];

        return $puntos[$posicion] ?? 0;
    }

    private function formatearTiempo($segundos)
    {
        if (!$segundos || $segundos <= 0) {
            return '---';
        }

        $minutos = floor($segundos / 60);
        $segs = $segundos % 60;

        if ($minutos > 0) {
            return sprintf('%d:%06.3f', $minutos, $segs);
        }

        return sprintf('%.3fs', $segs);
    }

    private function calcularDiferencia($tiempoLider, $tiempoPiloto)
    {
        if (!$tiempoLider || !$tiempoPiloto) {
            return '---';
        }

        $diff = $tiempoPiloto - $tiempoLider;
        return $diff === 0 ? '---' : sprintf('+%.3f', $diff);
    }
}