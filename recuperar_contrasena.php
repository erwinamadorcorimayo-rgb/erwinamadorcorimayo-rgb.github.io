<?php
session_start();
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ci = $_POST['ci'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    
    // Validar que las contraseñas coincidan
    if ($password !== $confirmPassword) {
        $_SESSION['error_recuperacion'] = "Las contraseñas no coinciden";
        header("Location: index.php");
        exit();
    }
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Verificar si el usuario existe y es dueño o administrador
        $stmt = $pdo->prepare("SELECT u.id_usuario FROM usuarios u JOIN roles r ON u.id_rol = r.id_rol WHERE u.ci = ? AND r.nombre_rol IN ('dueno', 'administrador')");
        $stmt->execute([$ci]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$resultado) {
            $_SESSION['error_recuperacion'] = "CI no encontrado o no corresponde a un dueño/administrador";
            header("Location: index.php");
            exit();
        }
        
        // Actualizar contraseña
        $stmt = $pdo->prepare("UPDATE usuarios SET contrasena = SHA2(?, 256) WHERE ci = ?");
        $stmt->execute([$password, $ci]);
        
        $_SESSION['recuperacion_exitosa'] = "Contraseña actualizada correctamente";
        header("Location: index.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_recuperacion'] = "Error: " . $e->getMessage();
        header("Location: index.php");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>