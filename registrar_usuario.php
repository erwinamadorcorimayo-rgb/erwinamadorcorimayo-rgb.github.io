<?php
session_start();
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rol = $_POST['rol'];
    $nombre = $_POST['nombre'];
    $ci = $_POST['ci'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validar que las contraseñas coincidan
    if ($password !== $confirm_password) {
        $_SESSION['error_registro'] = "Las contraseñas no coinciden";
        header("Location: index.php");
        exit();
    }
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Verificar si el usuario ya existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE ci = ?");
        $stmt->execute([$ci]);
        $existe = $stmt->fetchColumn();
        
        if ($existe > 0) {
            $_SESSION['error_registro'] = "Ya existe un usuario con ese CI";
            header("Location: index.php");
            exit();
        }
        
        // Si es administrador, verificar el límite de registros
        if ($rol == 'administrador') {
            // Verificar si ya hay 5 administradores registrados
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios u JOIN roles r ON u.id_rol = r.id_rol WHERE r.nombre_rol = 'administrador'");
            $stmt->execute();
            $admin_count = $stmt->fetchColumn();
            
            if ($admin_count >= 5) {
                $_SESSION['error_registro'] = "Se ha alcanzado el límite de registros de administradores";
                header("Location: index.php");
                exit();
            }
        }
        
        // Insertar usuario
        $stmt = $pdo->prepare("INSERT INTO usuarios (ci, contrasena, id_rol) 
                              VALUES (?, SHA2(?, 256), (SELECT id_rol FROM roles WHERE nombre_rol = ?))");
        $stmt->execute([$ci, $password, $rol]);
        
        $_SESSION['registro_exitoso'] = "Usuario registrado correctamente. Ahora puede iniciar sesión.";
        header("Location: index.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_registro'] = "Error: " . $e->getMessage();
        header("Location: index.php");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>