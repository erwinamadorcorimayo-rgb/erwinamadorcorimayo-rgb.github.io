<?php
session_start();
include 'conexion.php';

// Verificar si el dueño ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'dueño') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $periodo = $_POST['periodo'];
    $tipo_ingreso = $_POST['tipo_ingreso'];
    
    // Calcular fechas según el período
    $fecha_fin = date('Y-m-d');
    
    switch ($periodo) {
        case 'semana':
            $fecha_inicio = date('Y-m-d', strtotime('-1 week'));
            break;
        case 'mes':
            $fecha_inicio = date('Y-m-d', strtotime('-1 month'));
            break;
        case 'anio':
            $fecha_inicio = date('Y-m-d', strtotime('-1 year'));
            break;
        default:
            $fecha_inicio = $_POST['fecha_inicio'];
            $fecha_fin = $_POST['fecha_fin'];
    }
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Llamar al procedimiento almacenado para generar el reporte
        $stmt = $pdo->prepare("CALL generar_reporte_ingresos(?, ?, ?)");
        $stmt->execute([$fecha_inicio, $fecha_fin, $_SESSION['ci']]);
        
        $_SESSION['reporte_ingresos_generado'] = "Reporte de ingresos generado correctamente";
        header("Location: gestion_dueno.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_reporte'] = "Error: " . $e->getMessage();
        header("Location: gestion_dueno.php");
        exit();
    }
} else {
    header("Location: gestion_dueno.php");
    exit();
}
?>