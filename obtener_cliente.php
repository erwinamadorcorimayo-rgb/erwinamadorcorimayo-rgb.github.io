<?php
session_start();
include 'conexion.php';

// Verificar si el administrador ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'administrador') {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id_cliente = $_GET['id'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Obtener datos del cliente
        $stmt = $pdo->prepare("SELECT * FROM lavadero_clientes WHERE id_cliente = ?");
        $stmt->execute([$id_cliente]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($cliente) {
            echo json_encode($cliente);
        } else {
            echo json_encode(['error' => 'Cliente no encontrado']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['error' => 'ID no proporcionado']);
}
?>