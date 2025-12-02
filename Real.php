<?php
session_start();
include 'conexion.php';

// Verificar si el cliente ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'cliente') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre'];
    $direccion = $_POST['direccion'];
    $telefono = $_POST['telefono'];
    $email = $_POST['email'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Actualizar datos del cliente
        $stmt = $pdo->prepare("UPDATE lavadero_clientes 
                              SET nombre = ?, direccion = ?, telefono = ?, email = ? 
                              WHERE ci = ?");
        $stmt->execute([$nombre, $direccion, $telefono, $email, $_SESSION['ci']]);
        
        $_SESSION['datos_actualizados'] = "Datos actualizados correctamente";
        header("Location: gestion_clientes.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_datos'] = "Error: " . $e->getMessage();
        header("Location: gestion_clientes.php");
        exit();
    }
} else {
    header("Location: gestion_clientes.php");
    exit();
}
?>