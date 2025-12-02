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
        // Obtener datos del servicio
        $stmt = $pdo->prepare("SELECT * FROM servicios WHERE id_servicio = ?");
        $stmt->execute([$id_servicio]);
        $servicio = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($servicio) {
            echo json_encode($servicio);
        } else {
            echo json_encode(['error' => 'Servicio no encontrado']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['error' => 'ID no proporcionado']);
}
?>