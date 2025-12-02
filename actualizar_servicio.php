<?php
session_start();
include 'conexion.php';

// Verificar si el administrador ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'administrador') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_servicio = $_POST['id_servicio'];
    $nombre_servicio = $_POST['nombre_servicio'];
    $descripcion = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $duracion_estimada = $_POST['duracion_estimada'];
    $estado = $_POST['estado'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Verificar si el nombre del servicio ya existe para otro servicio
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM servicios WHERE nombre_servicio = ? AND id_servicio != ?");
        $stmt->execute([$nombre_servicio, $id_servicio]);
        $existe = $stmt->fetchColumn();
        
        if ($existe > 0) {
            $_SESSION['error_actualizacion'] = "Ya existe un servicio con ese nombre";
            header("Location: gestion_administrador.php");
            exit();
        }
        
        // Actualizar servicio
        $stmt = $pdo->prepare("UPDATE servicios 
                              SET nombre_servicio = ?, descripcion = ?, precio = ?, duracion_estimada = ?, estado = ? 
                              WHERE id_servicio = ?");
        $stmt->execute([$nombre_servicio, $descripcion, $precio, $duracion_estimada, $estado, $id_servicio]);
        
        $_SESSION['servicio_actualizado'] = "Servicio actualizado correctamente";
        header("Location: gestion_administrador.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_actualizacion'] = "Error: " . $e->getMessage();
        header("Location: gestion_administrador.php");
        exit();
    }
} else {
    header("Location: gestion_administrador.php");
    exit();
}
?>