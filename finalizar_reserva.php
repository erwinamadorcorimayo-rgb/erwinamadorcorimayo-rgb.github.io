<?php
session_start();
include 'conexion.php';

// Verificar si el administrador ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'administrador') {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id_reserva = $_GET['id'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Actualizar estado de la reserva a completada
        $stmt = $pdo->prepare("UPDATE reservas SET estado = 'completada' WHERE id_reserva = ?");
        $stmt->execute([$id_reserva]);
        
        // Actualizar estado del pago a completado si estaba pendiente
        $stmt = $pdo->prepare("UPDATE pagos SET estado = 'completado' 
                              WHERE id_reserva = ? AND estado = 'pendiente'");
        $stmt->execute([$id_reserva]);
        
        $_SESSION['reserva_finalizada'] = "Reserva finalizada correctamente";
        header("Location: gestion_administrador.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_finalizacion'] = "Error: " . $e->getMessage();
        header("Location: gestion_administrador.php");
        exit();
    }
} else {
    header("Location: gestion_administrador.php");
    exit();
}
?>