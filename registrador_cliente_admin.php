<?php
session_start();
include 'conexion.php';

// Verificar si el administrador ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'administrador') {
    header("Location: index.php");
    exit();
}

// Verificar si el administrador ha excedido el número de registros permitidos
if ($_SESSION['registros_admin'] >= 5) {
    $_SESSION['error'] = "Ha alcanzado el límite de registros permitidos";
    header("Location: gestion_administrador.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre'];
    $ci = $_POST['ci'];
    $telefono = $_POST['telefono'];
    $email = $_POST['email'];
    $direccion = $_POST['direccion'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Verificar si el cliente ya existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM lavadero_clientes WHERE ci = ?");
        $stmt->execute([$ci]);
        $existe = $stmt->fetchColumn();
        
        if ($existe > 0) {
            $_SESSION['error_registro'] = "Ya existe un cliente con ese CI";
            header("Location: gestion_administrador.php");
            exit();
        }
        
        // Insertar usuario con rol cliente
        $stmt = $pdo->prepare("INSERT INTO usuarios (ci, contrasena, id_rol) VALUES (?, '', (SELECT id_rol FROM roles WHERE nombre_rol = 'cliente'))");
        $stmt->execute([$ci]);
        $id_usuario = $pdo->lastInsertId();
        
        // Insertar cliente
        $stmt = $pdo->prepare("INSERT INTO lavadero_clientes (ci, nombre, direccion, telefono, email, id_usuario) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$ci, $nombre, $direccion, $telefono, $email, $id_usuario]);
        
        // Incrementar contador de registros del administrador
        $_SESSION['registros_admin']++;
        
        $_SESSION['cliente_registrado'] = "Cliente registrado correctamente";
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