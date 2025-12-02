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
        // Verificar si el cliente tiene reservas
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE id_cliente = ?");
        $stmt->execute([$id_cliente]);
        $reservas = $stmt->fetchColumn();
        
        if ($reservas > 0) {
            $_SESSION['error_eliminacion'] = "No se puede eliminar el cliente porque tiene reservas asociadas";
            header("Location: gestion_administrador.php");
            exit();
        }
        
        // Obtener el ID de usuario asociado al cliente
        $stmt = $pdo->prepare("SELECT id_usuario FROM lavadero_clientes WHERE id_cliente = ?");
        $stmt->execute([$id_cliente]);
        $id_usuario = $stmt->fetchColumn();
        
        // Eliminar cliente
        $stmt = $pdo->prepare("DELETE FROM lavadero_clientes WHERE id_cliente = ?");
        $stmt->execute([$id_cliente]);
        
        // Eliminar usuario asociado
        if ($id_usuario) {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
            $stmt->execute([$id_usuario]);
        }
        
        $_SESSION['cliente_eliminado'] = "Cliente eliminado correctamente";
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