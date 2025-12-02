<?php
session_start();
include 'conexion.php';

// Verificar si el administrador ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'administrador') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre_servicio = $_POST['nombre_servicio'];
    $descripcion = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $duracion_estimada = $_POST['duracion_estimada'];
    $estado = $_POST['estado'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Verificar si el servicio ya existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM servicios WHERE nombre_servicio = ?");
        $stmt->execute([$nombre_servicio]);
        $existe = $stmt->fetchColumn();
        
        if ($existe > 0) {
            $_SESSION['error_registro'] = "Ya existe un servicio con ese nombre";
            header("Location: gestion_administrador.php");
            exit();
        }
        
        // Insertar servicio
        $stmt = $pdo->prepare("INSERT INTO servicios (nombre_servicio, descripcion, precio, duracion_estimada, estado) 
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nombre_servicio, $descripcion, $precio, $duracion_estimada, $estado]);
        
        $_SESSION['servicio_registrado'] = "Servicio registrado correctamente";
        header("Location: gestion_administrador.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_registro'] = "Error: " . $e->getMessage();
        header("Location: gestion_administrador.php");
        exit();
    }
} else {
    header("Location: gestion_administrador.php");
    exit();
}
?>