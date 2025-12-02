<?php
session_start();
include 'conexion.php';

// Verificar si el cliente ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'cliente') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_reserva = $_POST['id_reserva'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Obtener información de la reserva
        $stmt = $pdo->prepare("SELECT r.id_cliente, c.ci 
                              FROM reservas r 
                              JOIN lavadero_clientes c ON r.id_cliente = c.id_cliente 
                              WHERE r.id_reserva = ?");
        $stmt->execute([$id_reserva]);
        $reserva = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verificar que la reserva pertenece al cliente actual
        if ($reserva && $reserva['ci'] == $_SESSION['ci']) {
            // Llamar al procedimiento almacenado para cancelar la reserva
            $stmt = $pdo->prepare("CALL cancelar_reserva(?, ?)");
            $stmt->execute([$id_reserva, $_SESSION['ci']]);
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No tiene permiso para cancelar esta reserva']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    header("Location: gestion_clientes.php");
    exit();
}
?>