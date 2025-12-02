<?php
session_start();
include 'conexion.php';

// Verificar si el administrador ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'administrador') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_cliente = $_POST['id_cliente'];
    $nombre = $_POST['nombre'];
    $ci = $_POST['ci'];
    $telefono = $_POST['telefono'];
    $email = $_POST['email'];
    $direccion = $_POST['direccion'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Verificar si el CI ya existe para otro cliente
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM lavadero_clientes WHERE ci = ? AND id_cliente != ?");
        $stmt->execute([$ci, $id_cliente]);
        $existe = $stmt->fetchColumn();
        
        if ($existe > 0) {
            $_SESSION['error_actualizacion'] = "Ya existe un cliente con ese CI";
            header("Location: gestion_administrador.php");
            exit();
        }
        
        // Actualizar datos del cliente
        $stmt = $pdo->prepare("UPDATE lavadero_clientes 
                              SET nombre = ?, ci = ?, direccion = ?, telefono = ?, email = ? 
                              WHERE id_cliente = ?");
        $stmt->execute([$nombre, $ci, $direccion, $telefono, $email, $id_cliente]);
        
        // Actualizar CI en la tabla usuarios si cambió
        $stmt = $pdo->prepare("SELECT ci FROM lavadero_clientes WHERE id_cliente = ?");
        $stmt->execute([$id_cliente]);
        $ci_actual = $stmt->fetchColumn();
        
        if ($ci_actual != $ci) {
            $stmt = $pdo->prepare("UPDATE usuarios SET ci = ? WHERE id_usuario = (SELECT id_usuario FROM lavadero_clientes WHERE id_cliente = ?)");
            $stmt->execute([$ci, $id_cliente]);
        }
        
        $_SESSION['cliente_actualizado'] = "Datos del cliente actualizados correctamente";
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