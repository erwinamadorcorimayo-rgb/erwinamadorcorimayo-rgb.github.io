<?php
session_start();
include 'conexion.php';

// Verificar si el administrador ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'administrador') {
    header("Location: index.php");
    exit();
}

if (isset($_GET['termino'])) {
    $termino = $_GET['termino'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Buscar clientes
        $stmt = $pdo->prepare("SELECT * FROM lavadero_clientes 
                              WHERE nombre LIKE ? OR ci LIKE ? OR telefono LIKE ? OR email LIKE ?");
        $param = "%$termino%";
        $stmt->execute([$param, $param, $param, $param]);
        $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($clientes);
        
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['error' => 'Término de búsqueda no proporcionado']);
}
?>