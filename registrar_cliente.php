<?php
session_start();
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre'];
    $ci = $_POST['ci'];
    $telefono = $_POST['telefono'];
    $direccion = $_POST['direccion'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Verificar si el CI ya existe
        $stmt = $pdo->prepare("SELECT ci FROM lavadero_clientes WHERE ci = ?");
        $stmt->execute([$ci]);
        
        if ($stmt->fetch()) {
            $_SESSION['error_registro'] = "El CI ya está registrado";
            header("Location: index.php");
            exit();
        }
        
        // Iniciar transacción
        $pdo->beginTransaction();
        
        // Insertar en la tabla usuarios
        $stmt = $pdo->prepare("INSERT INTO usuarios (ci, id_rol) VALUES (?, (SELECT id_rol FROM roles WHERE nombre_rol = 'cliente'))");
        $stmt->execute([$ci]);
        $id_usuario = $pdo->lastInsertId();
        
        // Insertar en la tabla lavadero_clientes
        $stmt = $pdo->prepare("INSERT INTO lavadero_clientes (ci, nombre, direccion, telefono, id_usuario) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$ci, $nombre, $direccion, $telefono, $id_usuario]);
        
        // Confirmar transacción
        $pdo->commit();
        
        $_SESSION['registro_exitoso'] = "Registro exitoso. Ahora puede iniciar sesión.";
        header("Location: index.php");
        exit();
        
    } catch (PDOException $e) {
        // Revertir transacción en caso de error
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        $_SESSION['error_registro'] = "Error al registrar: " . $e->getMessage();
        header("Location: index.php");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>