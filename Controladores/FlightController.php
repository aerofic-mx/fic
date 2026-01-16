<?php
// src/Controladores/FlightController.php

require_once __DIR__ . '/../config.php';
// IMPORTANTE: Importar el "Cerebro Compartido"
// Ajusta la ruta si guardaste FlightGenerator en otra carpeta, por ejemplo:
require_once __DIR__ . '/../Helpers/FlightGenerator.php'; 

/**
 * Clase FlightController
 * Gestiona la búsqueda y persistencia de vuelos usando el Generador Compartido.
 */
class FlightController {
    
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect();
    }

    /**
     * Recupera todos los aeropuertos para los menús desplegables.
     */
    public function getAllAirports() {
        try {
            $stmt = $this->pdo->query("SELECT id, codigo_iata, nombre, ciudad FROM aeropuertos ORDER BY ciudad ASC");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error obteniendo aeropuertos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Genera vuelos virtuales DELEGANDO la tarea al FlightGenerator.
     * Esto asegura que la Web y la App muestren exactamente lo mismo.
     */
    public function findFlights($originId, $destId, $dateStr, $passengers) {
        if ($originId == $destId) return [];

        // Llamamos al generador compartido.
        // Nota: Asumimos clase 'Turista' para la lista general de precios, 
        // o puedes pasarla como parámetro si tu buscador web tiene ese filtro.
        return FlightGenerator::generarVuelos($originId, $destId, $dateStr, 'Turista', $this->pdo);
    }

    /**
     * Persiste el vuelo virtual en la base de datos si no existe.
     * Este método se llama cuando el usuario da clic en "Seleccionar".
     */
    public function getOrCreateFlight($flightData) {
        // 1. Verificar si ya existe (por número y fecha)
        // Esto evita duplicados si dos personas seleccionan el mismo vuelo generado.
        $stmt = $this->pdo->prepare("SELECT id FROM vuelos WHERE numero_vuelo = ? AND hora_salida = ?");
        $stmt->execute([$flightData['numero_vuelo'], $flightData['hora_salida']]);
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            return $existingId;
        }

        // 2. Insertar si es nuevo
        // Usamos los datos que vienen del Generador para guardarlos permanentemente.
        $stmtInsert = $this->pdo->prepare("
            INSERT INTO vuelos 
            (numero_vuelo, aeropuerto_origen_id, aeropuerto_destino_id, hora_salida, hora_llegada, id_avion, precio_base)
            VALUES (:num, :orig, :dest, :salida, :llegada, :avion, :precio)
        ");

        // Nota: 'duracion' no está en tu tabla CREATE TABLE original, así que la omití del INSERT.
        // Si la agregaste a la tabla, añádela aquí también.
        
        $stmtInsert->execute([
            'num'     => $flightData['numero_vuelo'],
            'orig'    => $flightData['aeropuerto_origen_id'],
            'dest'    => $flightData['aeropuerto_destino_id'],
            'salida'  => $flightData['hora_salida'],
            'llegada' => $flightData['hora_llegada'],
            'avion'   => $flightData['id_avion'],
            'precio'  => $flightData['precio_base'] // Precio base crudo
        ]);

        return $this->pdo->lastInsertId();
    }
}
?>