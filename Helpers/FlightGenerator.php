<?php
// src/Helpers/FlightGenerator.php

class FlightGenerator {

    public static function generarVuelos($origen_id, $destino_id, $fecha, $clase, $pdo) {
        // 1. Obtener datos reales
        $stmt = $pdo->prepare("SELECT id, codigo_iata, ciudad, nombre, tua FROM aeropuertos WHERE id IN (?, ?)");
        $stmt->execute([$origen_id, $destino_id]);
        $airports = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $origenInfo = null;
        $destinoInfo = null;
        foreach ($airports as $a) {
            if ($a['id'] == $origen_id) $origenInfo = $a;
            if ($a['id'] == $destino_id) $destinoInfo = $a;
        }

        if (!$origenInfo || !$destinoInfo) return [];

        // 2. CONFIGURACIÓN DETERMINISTA (Semilla)
        $seedString = $fecha . $origenInfo['codigo_iata'] . $destinoInfo['codigo_iata'];
        $seed = crc32($seedString);
        srand($seed);

        $resultados = [];
        
        $flota = [
            ['Airbus A320', 180],
            ['Boeing 737', 180],
            ['Embraer E190', 100],
            ['Bombardier CRJ700', 70]
        ];

        $horariosBase = ['07:00', '10:15', '14:30', '18:45', '21:10'];
        $cantidadVuelos = (rand() % 3) + 3; 

        for ($i = 0; $i < $cantidadVuelos; $i++) {
            $horaBase = $horariosBase[$i % count($horariosBase)];
            $variacion = rand(0, 30);
            
            $salida = new DateTime("$fecha $horaBase");
            $salida->modify("+$variacion minutes");
            
            $distanciaFactor = abs($origen_id - $destino_id) * 15; 
            $duracionMinutos = 60 + $distanciaFactor + rand(0, 20);
            
            $llegada = clone $salida;
            $llegada->modify("+$duracionMinutos minutes");

            $precioBase = 1200 + ($duracionMinutos * 8) + (rand(0, 10) * 50);
            
            $precioFinal = $precioBase;
            if ($clase === 'Business') $precioFinal *= 1.8;
            if ($clase === 'Primera') $precioFinal *= 3.0;

            $avion = $flota[rand(0, count($flota) - 1)];
            $numSuffix = 100 + intval($salida->format('Hi')) % 800; 
            $numVuelo = "AFCO" . $numSuffix;

            $hrs = floor($duracionMinutos / 60);
            $min = $duracionMinutos % 60;

            $resultados[] = [
                "id" => $numSuffix, 
                "numero_vuelo" => $numVuelo,
                "aeropuerto_origen_id" => $origen_id,
                "aeropuerto_destino_id" => $destino_id,
                "hora_salida" => $salida->format('Y-m-d H:i:s'),
                "hora_llegada" => $llegada->format('Y-m-d H:i:s'),
                "id_avion" => 1,
                "precio_base" => $precioBase,
                "precio_final" => number_format($precioFinal, 2, '.', ','),
                
                // --- CORRECCIÓN AQUÍ: USAMOS LOS NOMBRES QUE QUIERE LA WEB ---
                "origen_iata" => $origenInfo['codigo_iata'],   // Antes origen_code
                "destino_iata" => $destinoInfo['codigo_iata'], // Antes destino_code
                "origen_ciudad" => $origenInfo['ciudad'],
                "destino_ciudad" => $destinoInfo['ciudad'],
                "duracion" => "{$hrs}h {$min}m",
                "avion_modelo" => $avion[0],
                "tua" => $origenInfo['tua']
            ];
        }

        return $resultados;
    }
}
?>