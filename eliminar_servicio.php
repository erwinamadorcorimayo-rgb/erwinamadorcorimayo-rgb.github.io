<?php
session_start();
include 'conexion.php';

// Verificar si el administrador ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'administrador') {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id_servicio = $_GET['id'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Verificar si el servicio tiene reservas asociadas
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE id_servicio = ?");
        $stmt->execute([$id_servicio]);
        $reservas = $stmt->fetchColumn();
        
        if ($reservas > 0) {
            $_SESSION['error_eliminacion'] = "No se puede eliminar el servicio porque tiene reservas asociadas";
            header("Location: gestion_administrador.php");
            exit();
        }
        
        // Eliminar servicio
        $stmt = $pdo->prepare("DELETE FROM servicios WHERE id_servicio = ?");
        $stmt->execute([$id_servicio]);
        
        $_SESSION['servicio_eliminado'] = "Servicio eliminado correctamente";
        header("Location: gestion_administrador.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_eliminacion'] = "Error: " . $e->getMessage();
        header("Location: gestion_administrador.php");
        exit();
    }
} else {
    header("Location: gestion_administrador.php");
    exit();
}
?>