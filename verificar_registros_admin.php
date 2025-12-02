<?php
session_start();
include 'conexion.php';

 $conexion = new Conexion();
 $pdo = $conexion->getConexion();

try {
    // Verificar si ya hay 5 administradores registrados
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM usuarios u JOIN roles r ON u.id_rol = r.id_rol WHERE r.nombre_rol = 'administrador'");
    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $limite_alcanzado = ($resultado['total'] >= 5);
    
    echo json_encode([
        'limite_alcanzado' => $limite_alcanzado,
        'total' => $resultado['total']
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>