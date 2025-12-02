<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'dueno') {
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

// Incluir archivo de conexión
include 'conexion.php';

// Establecer conexión a la base de datos
try {
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    // Verificar que la conexión se estableció correctamente
    if (!$pdo) {
        echo json_encode(['error' => 'Error de conexión']);
        exit();
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit();
}

// Obtener ID de la reserva
 $id_reserva = $_POST['id_reserva'] ?? null;

if (!$id_reserva) {
    echo json_encode(['error' => 'ID de reserva no proporcionado']);
    exit();
}

try {
    // Obtener información de la reserva
    $sql_reserva = "SELECT r.id_reserva, r.fecha_reserva, r.estado, 
                    s.nombre_servicio, s.precio, 
                    t.hora_inicio, t.hora_fin,
                    c.nombre as nombre_cliente, c.ci as ci_cliente
                    FROM reservas r 
                    JOIN servicios s ON r.id_servicio = s.id_servicio 
                    JOIN turnos t ON r.id_turno = t.id_turno 
                    JOIN lavadero_clientes c ON r.id_cliente = c.id_cliente
                    WHERE r.id_reserva = ?";
    $stmt = $pdo->prepare($sql_reserva);
    $stmt->execute([$id_reserva]);
    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($reserva) {
        echo json_encode(['success' => true, 'ticket' => $reserva]);
    } else {
        echo json_encode(['error' => 'No se encontró la reserva']);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>