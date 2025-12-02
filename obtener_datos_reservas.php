<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'conexion.php';

// Verificar si el dueño ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'dueño') {
    header("Location: index.php");
    exit();
}

// Configurar encabezado para respuesta JSON
header('Content-Type: application/json');

 $conexion = new Conexion();
 $pdo = $conexion->getConexion();

try {
    // Obtener datos de reservas por mes para el último año
    $stmt = $pdo->prepare("SELECT 
                              MONTH(fecha_reserva) as mes,
                              YEAR(fecha_reserva) as anio,
                              COUNT(*) as total
                            FROM reservas
                            WHERE fecha_reserva >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)
                            GROUP BY YEAR(fecha_reserva), MONTH(fecha_reserva)
                            ORDER BY anio, mes");
    $stmt->execute();
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Preparar datos para el gráfico
    $labels = [];
    $data = [];
    
    foreach ($resultados as $resultado) {
        // Obtener nombre del mes en español
        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];
        
        $nombre_mes = $meses[$resultado['mes']];
        $labels[] = $nombre_mes . ' ' . $resultado['anio'];
        $data[] = $resultado['total'];
    }
    
    echo json_encode([
        'labels' => $labels,
        'data' => $data
    ]);
    
} catch (PDOException $e) {
    // Si hay un error, devolver datos vacíos
    echo json_encode([
        'labels' => [],
        'data' => []
    ]);
}
?>