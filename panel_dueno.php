<?php
// Iniciar sesión
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'dueno') {
    header("Location: index.php");
    exit();
}

// Incluir archivo de conexión
include 'conexion.php';

// Establecer conexión a la base de datos
try {
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    // Verificar que la conexión se estableció correctamente
    if (!$pdo) {
        throw new Exception("No se pudo establecer la conexión a la base de datos");
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error de conexión: " . $e->getMessage();
    header("Location: index.php");
    exit();
}

// Consulta para obtener estadísticas del mes
try {
    $sql_estadisticas = "SELECT 
                        (SELECT SUM(monto) FROM pagos WHERE MONTH(fecha_pago) = MONTH(CURRENT_DATE()) AND YEAR(fecha_pago) = YEAR(CURRENT_DATE()) AND estado = 'completado') as ingresos_mes,
                        (SELECT COUNT(*) FROM reservas WHERE MONTH(fecha_reserva) = MONTH(CURRENT_DATE()) AND YEAR(fecha_reserva) = YEAR(CURRENT_DATE())) as reservas_mes,
                        (SELECT COUNT(*) FROM lavadero_clientes lc JOIN usuarios u ON lc.id_usuario = u.id_usuario WHERE u.estado = 'activo') as clientes_activos";
    $stmt = $pdo->prepare($sql_estadisticas);
    $stmt->execute();
    $estadisticas = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Error al obtener estadísticas: " . $e->getMessage();
    $estadisticas = [
        'ingresos_mes' => 0,
        'reservas_mes' => 0,
        'clientes_activos' => 0
    ];
}

// Función para traducir meses a español
function traducirMes($mesIngles) {
    $meses = [
        'January' => 'Enero',
        'February' => 'Febrero',
        'March' => 'Marzo',
        'April' => 'Abril',
        'May' => 'Mayo',
        'June' => 'Junio',
        'July' => 'Julio',
        'August' => 'Agosto',
        'September' => 'Septiembre',
        'October' => 'Octubre',
        'November' => 'Noviembre',
        'December' => 'Diciembre'
    ];
    
    return $meses[$mesIngles] ?? $mesIngles;
}

// Consulta para obtener meses con mayor cantidad de reservas
try {
    $sql_meses_reservas = "SELECT 
                          YEAR(fecha_reserva) as anio,
                          MONTH(fecha_reserva) as mes,
                          COUNT(*) as total_reservas,
                          DATE_FORMAT(fecha_reserva, '%M') as nombre_mes
                          FROM reservas
                          GROUP BY YEAR(fecha_reserva), MONTH(fecha_reserva)
                          ORDER BY total_reservas DESC
                          LIMIT 12";
    $stmt = $pdo->prepare($sql_meses_reservas);
    $stmt->execute();
    $result_meses_reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Traducir nombres de meses a español
    foreach ($result_meses_reservas as &$mes) {
        $mes['nombre_mes'] = traducirMes($mes['nombre_mes']);
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error al obtener meses con más reservas: " . $e->getMessage();
    $result_meses_reservas = [];
}

// Consulta para obtener reportes de ingresos - versión ultra simplificada
try {
    // Verificar si la tabla existe
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'reporte_ingresos'");
    $stmt->execute();
    $tableExists = $stmt->fetch();
    
    if ($tableExists) {
        $sql_reporte_ingresos = "SELECT * FROM reporte_ingresos ORDER BY fecha_generacion DESC";
        $stmt = $pdo->prepare($sql_reporte_ingresos);
        $stmt->execute();
        $result_reporte_ingresos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Procesar resultados para agregar el nombre del generador
        foreach ($result_reporte_ingresos as &$reporte) {
            $reporte['nombre_generador'] = $reporte['ci_generador']; // Por ahora solo mostramos el CI
        }
    } else {
        $result_reporte_ingresos = [];
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error al obtener reportes de ingresos: " . $e->getMessage();
    $result_reporte_ingresos = [];
}

// Consulta para obtener reportes de reservas - versión ultra simplificada
try {
    // Verificar si la tabla existe
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'reporte_reservas'");
    $stmt->execute();
    $tableExists = $stmt->fetch();
    
    if ($tableExists) {
        $sql_reporte_reservas = "SELECT * FROM reporte_reservas ORDER BY fecha_generacion DESC";
        $stmt = $pdo->prepare($sql_reporte_reservas);
        $stmt->execute();
        $result_reporte_reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Procesar resultados para agregar el nombre del generador
        foreach ($result_reporte_reservas as &$reporte) {
            $reporte['nombre_generador'] = $reporte['ci_generador']; // Por ahora solo mostramos el CI
        }
    } else {
        $result_reporte_reservas = [];
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error al obtener reportes de reservas: " . $e->getMessage();
    $result_reporte_reservas = [];
}

// Consulta para obtener todas las reservas (para generar tickets)
try {
    $sql_reservas = "SELECT r.id_reserva, r.fecha_reserva, r.estado, 
                    s.nombre_servicio, s.precio, 
                    t.hora_inicio, t.hora_fin,
                    c.nombre as nombre_cliente, c.ci as ci_cliente
                    FROM reservas r 
                    JOIN servicios s ON r.id_servicio = s.id_servicio 
                    JOIN turnos t ON r.id_turno = t.id_turno 
                    JOIN lavadero_clientes c ON r.id_cliente = c.id_cliente
                    ORDER BY r.fecha_reserva DESC, t.hora_inicio";
    $stmt = $pdo->prepare($sql_reservas);
    $stmt->execute();
    $result_reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Error al obtener reservas: " . $e->getMessage();
    $result_reservas = [];
}

// Procesar formulario de generar reporte de ingresos
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'generar_reporte_ingresos') {
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    
    try {
        // Obtener CI del usuario actual
        $stmt = $pdo->prepare("SELECT ci FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$_SESSION['id_usuario']]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        $ci_usuario = $usuario['ci'];
        
        // Llamar al procedimiento almacenado
        $stmt = $pdo->prepare("CALL generar_reporte_ingresos(?, ?, ?)");
        $stmt->execute([$fecha_inicio, $fecha_fin, $ci_usuario]);
        
        $_SESSION['success'] = "Reporte de ingresos generado correctamente";
        header("Location: gestion_reportes.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error al generar reporte de ingresos: " . $e->getMessage();
        header("Location: gestion_reportes.php");
        exit();
    }
}

// Procesar formulario de generar reporte de reservas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'generar_reporte_reservas') {
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    
    try {
        // Obtener CI del usuario actual
        $stmt = $pdo->prepare("SELECT ci FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$_SESSION['id_usuario']]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        $ci_usuario = $usuario['ci'];
        
        // Llamar al procedimiento almacenado
        $stmt = $pdo->prepare("CALL generar_reporte_reservas(?, ?, ?)");
        $stmt->execute([$fecha_inicio, $fecha_fin, $ci_usuario]);
        
        $_SESSION['success'] = "Reporte de reservas generado correctamente";
        header("Location: gestion_reportes.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error al generar reporte de reservas: " . $e->getMessage();
        header("Location: gestion_reportes.php");
        exit();
    }
}

// Procesar formulario de imprimir reporte de reservas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'imprimir_reservas') {
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    
    try {
        // Obtener reservas en el rango de fechas
        $sql_reservas = "SELECT r.id_reserva, r.fecha_reserva, r.estado, 
                        s.nombre_servicio, s.precio, 
                        t.hora_inicio, t.hora_fin,
                        c.nombre as nombre_cliente, c.ci as ci_cliente
                        FROM reservas r 
                        JOIN servicios s ON r.id_servicio = s.id_servicio 
                        JOIN turnos t ON r.id_turno = t.id_turno 
                        JOIN lavadero_clientes c ON r.id_cliente = c.id_cliente
                        WHERE r.fecha_reserva BETWEEN ? AND ?
                        ORDER BY r.fecha_reserva DESC, t.hora_inicio";
        $stmt = $pdo->prepare($sql_reservas);
        $stmt->execute([$fecha_inicio, $fecha_fin]);
        $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Guardar datos en sesión para la página de impresión
        $_SESSION['imprimir_reservas'] = [
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin' => $fecha_fin,
            'reservas' => $reservas
        ];
        
        header("Location: imprimir_reservas.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error al obtener datos para impresión: " . $e->getMessage();
        header("Location: gestion_reportes.php");
        exit();
    }
}

// Procesar formulario de generar ticket
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'generar_ticket') {
    $id_reserva = $_POST['id_reserva'];
    
    try {
        // Obtener información de la reserva
        $sql_reserva = "SELECT r.id_reserva, r.fecha_reserva, r.estado, 
                        s.nombre_servicio, s.precio, 
                        t.hora_inicio, t.hora_fin,
                        c.nombre as nombre_cliente, c.ci as ci_cliente
                        FROM reservas r 
                        JOIN servicios s ON r.id_servicio = s.id_servicio 
                        JOIN turnos t ON r.id_turno = t.id_turno 
                        JOIN lavadero_clientes c ON r.id_cliente = c.id_cliente
                        WHERE r.id_reserva = ?";
        $stmt = $pdo->prepare($sql_reserva);
        $stmt->execute([$id_reserva]);
        $reserva = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($reserva) {
            // Guardar datos en sesión para la página del ticket
            $_SESSION['ticket_data'] = $reserva;
            
            header("Location: imprimir_ticket.php");
            exit();
        } else {
            $_SESSION['error'] = "No se encontró la reserva";
            header("Location: gestion_reportes.php");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error al obtener datos para el ticket: " . $e->getMessage();
        header("Location: gestion_reportes.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Sistema de Lavadero</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #2ecc71;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --error-color: #e74c3c;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: var(--dark-color);
        }
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background-color: var(--primary-color);
            color: white;
            padding: 20px 0;
        }
        
        .sidebar-header {
            text-align: center;
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header h2 {
            margin-bottom: 5px;
        }
        
        .sidebar-header p {
            font-size: 14px;
            opacity: 0.8;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-item {
            display: block;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .menu-item:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .menu-item.active {
            background-color: var(--secondary-color);
        }
        
        .menu-item i {
            margin-right: 10px;
        }
        
        .content {
            flex: 1;
            padding: 30px;
        }
        
        .content-header {
            margin-bottom: 30px;
        }
        
        .content-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .content-header p {
            color: #777;
        }
        
        .card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .card-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h2 {
            font-size: 20px;
            margin: 0;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        .btn-success {
            background-color: var(--success-color);
        }
        
        .btn-success:hover {
            background-color: #27ae60;
        }
        
        .btn-danger {
            background-color: var(--error-color);
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
        }
        
        .btn-print {
            background-color: #6c757d;
            margin-left: 10px;
        }
        
        .btn-print:hover {
            background-color: #5a6268;
        }
        
        .btn-ticket {
            background-color: #f39c12;
            color: white;
            padding: 8px 12px;
            font-size: 14px;
            margin-left: 5px;
        }
        
        .btn-ticket:hover {
            background-color: #e67e22;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        .table tr:hover {
            background-color: #f8f9fa;
        }
        
        .notification {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .notification.success {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }
        
        .notification.error {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--error-color);
            border-left: 4px solid var(--error-color);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 20px;
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 36px;
            margin-bottom: 10px;
            color: var(--secondary-color);
        }
        
        .stat-card p {
            color: #777;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 8px;
            width: 500px;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            margin: 0;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .close {
            font-size: 24px;
            cursor: pointer;
            color: #777;
        }
        
        .close:hover {
            color: var(--dark-color);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-badge.active {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
        }
        
        .status-badge.inactive {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--error-color);
        }
        
        .status-badge.pending {
            background-color: rgba(241, 196, 15, 0.1);
            color: #f39c12;
        }
        
        .status-badge.completed {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
        }
        
        .status-badge.cancelled {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--error-color);
        }
        
        .report-actions {
            display: flex;
            gap: 10px;
        }
        
        .debug-info {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-family: monospace;
            font-size: 14px;
        }
        
        /* Estilos para las barras de progreso */
        .progress-bar {
            position: relative;
            background-color: #f1f1f1;
            border-radius: 4px;
            height: 20px;
            margin-top: 5px;
        }
        
        .progress {
            background-color: var(--secondary-color);
            height: 100%;
            border-radius: 4px;
            position: relative;
        }
        
        .progress-bar span {
            position: absolute;
            right: 5px;
            top: 0;
            line-height: 20px;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        
        .search-container {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        
        .search-input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .search-btn {
            padding: 10px 20px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .search-btn:hover {
            background-color: #2980b9;
        }
        
        /* Estilos para el ticket */
        .ticket-container {
            max-width: 400px;
            margin: 0 auto;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            display: none;
        }
        
        .ticket-header {
            background-color: var(--primary-color);
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .ticket-header h1 {
            margin: 0;
            font-size: 24px;
        }
        
        .ticket-header p {
            margin: 5px 0 0;
            opacity: 0.8;
        }
        
        .ticket-body {
            padding: 20px;
        }
        
        .ticket-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            border-bottom: 1px dashed #ddd;
            padding-bottom: 10px;
        }
        
        .ticket-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .ticket-label {
            font-weight: bold;
            color: #555;
        }
        
        .ticket-value {
            text-align: right;
        }
        
        .ticket-footer {
            background-color: #f8f9fa;
            padding: 15px 20px;
            text-align: center;
            font-size: 12px;
            color: #777;
        }
        
        .ticket-actions {
            padding: 20px;
            text-align: center;
            border-top: 1px solid #eee;
        }
        
        @media print {
            body * {
                visibility: hidden;
            }
            
            .ticket-container, .ticket-container * {
                visibility: visible;
            }
            
            .ticket-container {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                box-shadow: none;
            }
            
            .ticket-actions {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-car"></i> Lavadero</h2>
                <p>Panel de Dueño</p>
            </div>
            <div class="sidebar-menu">
                <a href="index.php" class="menu-item">
                    <i class="fas fa-home"></i> Inicio
                </a>
                <a href="gestion_reportes.php" class="menu-item active">
                    <i class="fas fa-chart-bar"></i> Reportes
                </a>
                <a href="index.php?logout=true" class="menu-item">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
        
        <div class="content">
            <div class="content-header">
                <h1>Reportes</h1>
                <p>Gestiona los reportes de ingresos y reservas</p>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="notification error">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="notification success">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Estadísticas generales -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Bs. <?php echo number_format($estadisticas['ingresos_mes'] ?? 0, 2, ',', '.'); ?></h3>
                    <p>Ingresos del Mes</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $estadisticas['reservas_mes'] ?? 0; ?></h3>
                    <p>Reservas del Mes</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $estadisticas['clientes_activos'] ?? 0; ?></h3>
                    <p>Clientes Activos</p>
                </div>
            </div>
            
            <!-- Sección de Meses con Mayor Reservas -->
            <div class="card">
                <div class="card-header">
                    <h2>Meses con Mayor Reservas</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($result_meses_reservas)): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Mes</th>
                                    <th>Año</th>
                                    <th>Total Reservas</th>
                                    <th>Porcentaje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                // Calcular el total de reservas para los porcentajes
                                $total_reservas = array_sum(array_column($result_meses_reservas, 'total_reservas'));
                                
                                foreach($result_meses_reservas as $index => $row): 
                                    $porcentaje = ($row['total_reservas'] / $total_reservas) * 100;
                                ?>
                                    <tr>
                                        <td><?php echo $row['nombre_mes']; ?></td>
                                        <td><?php echo $row['anio']; ?></td>
                                        <td><?php echo $row['total_reservas']; ?></td>
                                        <td>
                                            <div class="progress-bar">
                                                <div class="progress" style="width: <?php echo $porcentaje; ?>%"></div>
                                                <span><?php echo number_format($porcentaje, 1); ?>%</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No hay datos de reservas disponibles</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Sección de Reportes de Ingresos -->
            <div class="card">
                <div class="card-header">
                    <h2>Reportes de Ingresos</h2>
                    <button class="btn btn-success" id="nuevoReporteIngresosBtn">Generar Reporte</button>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha Generación</th>
                                <th>Período</th>
                                <th>Total Ingresos</th>
                                <th>Total Reservas</th>
                                <th>Generado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($result_reporte_ingresos)): ?>
                                <?php foreach($result_reporte_ingresos as $row): ?>
                                    <tr>
                                        <td><?php echo $row['id_reporte']; ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['fecha_generacion'])); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($row['periodo_inicio'])) . ' - ' . date('d/m/Y', strtotime($row['periodo_fin'])); ?></td>
                                        <td>Bs. <?php echo number_format($row['total_ingresos'], 2, ',', '.'); ?></td>
                                        <td><?php echo $row['total_reservas']; ?></td>
                                        <td><?php echo $row['nombre_generador']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">No hay reportes de ingresos generados</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Sección de Reportes de Reservas -->
            <div class="card">
                <div class="card-header">
                    <h2>Reportes de Reservas</h2>
                    <div>
                        <button class="btn btn-success" id="nuevoReporteReservasBtn">Generar Reporte</button>
                        <button class="btn btn-print" id="imprimirReservasBtn"><i class="fas fa-print"></i> Imprimir Reservas</button>
                    </div>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha Generación</th>
                                <th>Período</th>
                                <th>Total Reservas</th>
                                <th>Completadas</th>
                                <th>Canceladas</th>
                                <th>Generado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($result_reporte_reservas)): ?>
                                <?php foreach($result_reporte_reservas as $row): ?>
                                    <tr>
                                        <td><?php echo $row['id_reporte']; ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['fecha_generacion'])); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($row['periodo_inicio'])) . ' - ' . date('d/m/Y', strtotime($row['periodo_fin'])); ?></td>
                                        <td><?php echo $row['total_reservas']; ?></td>
                                        <td><?php echo $row['reservas_completadas']; ?></td>
                                        <td><?php echo $row['reservas_canceladas']; ?></td>
                                        <td><?php echo $row['nombre_generador']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">No hay reportes de reservas generados</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Sección de Tickets de Reservas -->
            <div class="card">
                <div class="card-header">
                    <h2>Tickets de Reservas</h2>
                </div>
                <div class="card-body">
                    <div class="search-container">
                        <input type="text" id="searchInput" class="search-input" placeholder="Buscar por cliente, servicio o ID...">
                        <button class="search-btn"><i class="fas fa-search"></i></button>
                    </div>
                    
                    <table class="table" id="reservasTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Servicio</th>
                                <th>Horario</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($result_reservas)): ?>
                                <?php foreach($result_reservas as $row): ?>
                                    <tr>
                                        <td><?php echo $row['id_reserva']; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($row['fecha_reserva'])); ?></td>
                                        <td><?php echo $row['nombre_cliente']; ?></td>
                                        <td><?php echo $row['nombre_servicio']; ?></td>
                                        <td><?php echo date('H:i', strtotime($row['hora_inicio'])) . ' - ' . date('H:i', strtotime($row['hora_fin'])); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $row['estado']; ?>">
                                                <?php echo ucfirst($row['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form action="gestion_reportes.php" method="post" style="display: inline;">
                                                <input type="hidden" name="accion" value="generar_ticket">
                                                <input type="hidden" name="id_reserva" value="<?php echo $row['id_reserva']; ?>">
                                                <button type="submit" class="btn-ticket" title="Generar Ticket">
                                                    <i class="fas fa-ticket-alt"></i> Ticket
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">No hay reservas disponibles</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Contenedor para el ticket (oculto) -->
            <div id="ticketContainer" class="ticket-container">
                <div class="ticket-header">
                    <h1><i class="fas fa-car"></i> Lavadero</h1>
                    <p>Ticket de Reserva</p>
                </div>
                
                <div class="ticket-body" id="ticketBody">
                    <!-- El contenido del ticket se generará dinámicamente -->
                </div>
                
                <div class="ticket-footer">
                    <p>Gracias por preferir nuestros servicios</p>
                    <p id="ticketFechaEmision"></p>
                </div>
                
                <div class="ticket-actions">
                    <button class="btn btn-print" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
                    <button class="btn" onclick="document.getElementById('ticketContainer').style.display='none'"><i class="fas fa-times"></i> Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para Generar Reporte de Ingresos -->
    <div id="modalReporteIngresos" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Generar Reporte de Ingresos</h2>
                <span class="close">&times;</span>
            </div>
            <div class="modal-body">
                <form id="formReporteIngresos" action="gestion_reportes.php" method="post">
                    <input type="hidden" name="accion" value="generar_reporte_ingresos">
                    <div class="form-group">
                        <label for="fecha_inicio_ingresos">Fecha Inicio</label>
                        <input type="date" id="fecha_inicio_ingresos" name="fecha_inicio" required>
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin_ingresos">Fecha Fin</label>
                        <input type="date" id="fecha_fin_ingresos" name="fecha_fin" required>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">Generar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para Generar Reporte de Reservas -->
    <div id="modalReporteReservas" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Generar Reporte de Reservas</h2>
                <span class="close">&times;</span>
            </div>
            <div class="modal-body">
                <form id="formReporteReservas" action="gestion_reportes.php" method="post">
                    <input type="hidden" name="accion" value="generar_reporte_reservas">
                    <div class="form-group">
                        <label for="fecha_inicio_reservas">Fecha Inicio</label>
                        <input type="date" id="fecha_inicio_reservas" name="fecha_inicio" required>
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin_reservas">Fecha Fin</label>
                        <input type="date" id="fecha_fin_reservas" name="fecha_fin" required>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">Generar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para Imprimir Reservas -->
    <div id="modalImprimirReservas" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Imprimir Reservas</h2>
                <span class="close">&times;</span>
            </div>
            <div class="modal-body">
                <form id="formImprimirReservas" action="gestion_reportes.php" method="post">
                    <input type="hidden" name="accion" value="imprimir_reservas">
                    <div class="form-group">
                        <label for="fecha_inicio_imprimir">Fecha Inicio</label>
                        <input type="date" id="fecha_inicio_imprimir" name="fecha_inicio" required>
                    </div>
                    <div class="form-group">
                        <label for="fecha_fin_imprimir">Fecha Fin</label>
                        <input type="date" id="fecha_fin_imprimir" name="fecha_fin" required>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-print"><i class="fas fa-print"></i> Imprimir</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Funcionalidad para modales
        document.addEventListener('DOMContentLoaded', function() {
            // Modal para reporte de ingresos
            const modalReporteIngresos = document.getElementById('modalReporteIngresos');
            const btnReporteIngresos = document.getElementById('nuevoReporteIngresosBtn');
            const closeIngresos = modalReporteIngresos.querySelector('.close');
            
            btnReporteIngresos.addEventListener('click', function() {
                modalReporteIngresos.style.display = 'flex';
            });
            
            closeIngresos.addEventListener('click', function() {
                modalReporteIngresos.style.display = 'none';
            });
            
            // Modal para reporte de reservas
            const modalReporteReservas = document.getElementById('modalReporteReservas');
            const btnReporteReservas = document.getElementById('nuevoReporteReservasBtn');
            const closeReservas = modalReporteReservas.querySelector('.close');
            
            btnReporteReservas.addEventListener('click', function() {
                modalReporteReservas.style.display = 'flex';
            });
            
            closeReservas.addEventListener('click', function() {
                modalReporteReservas.style.display = 'none';
            });
            
            // Modal para imprimir reservas
            const modalImprimirReservas = document.getElementById('modalImprimirReservas');
            const btnImprimirReservas = document.getElementById('imprimirReservasBtn');
            const closeImprimir = modalImprimirReservas.querySelector('.close');
            
            btnImprimirReservas.addEventListener('click', function() {
                modalImprimirReservas.style.display = 'flex';
            });
            
            closeImprimir.addEventListener('click', function() {
                modalImprimirReservas.style.display = 'none';
            });
            
            // Cerrar modales al hacer clic fuera
            window.addEventListener('click', function(event) {
                if (event.target === modalReporteIngresos) {
                    modalReporteIngresos.style.display = 'none';
                }
                if (event.target === modalReporteReservas) {
                    modalReporteReservas.style.display = 'none';
                }
                if (event.target === modalImprimirReservas) {
                    modalImprimirReservas.style.display = 'none';
                }
            });
            
            // Funcionalidad de búsqueda
            const searchInput = document.getElementById('searchInput');
            const reservasTable = document.getElementById('reservasTable');
            const rows = reservasTable.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            searchInput.addEventListener('keyup', function() {
                const filter = searchInput.value.toLowerCase();
                
                for (let i = 0; i < rows.length; i++) {
                    const cells = rows[i].getElementsByTagName('td');
                    let found = false;
                    
                    for (let j = 0; j < cells.length; j++) {
                        if (cells[j].textContent.toLowerCase().indexOf(filter) > -1) {
                            found = true;
                            break;
                        }
                    }
                    
                    rows[i].style.display = found ? '' : 'none';
                }
            });
            
            // Funcionalidad para generar tickets directamente
            document.querySelectorAll('.btn-ticket').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const form = this.closest('form');
                    const idReserva = form.querySelector('input[name="id_reserva"]').value;
                    
                    // Obtener datos de la reserva mediante AJAX
                    fetch('generar_ticket.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id_reserva=' + encodeURIComponent(idReserva)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Generar ticket
                            generarTicket(data.ticket);
                        } else {
                            alert('Error: ' + data.error);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error al generar el ticket');
                    });
                });
            });
            
            // Función para generar y mostrar el ticket
            function generarTicket(ticket) {
                const ticketContainer = document.getElementById('ticketContainer');
                const ticketBody = document.getElementById('ticketBody');
                const ticketFechaEmision = document.getElementById('ticketFechaEmision');
                
                // Limpiar contenido anterior
                ticketBody.innerHTML = '';
                
                // Formatear fecha
                const fecha = new Date(ticket.fecha_reserva);
                const fechaFormateada = fecha.toLocaleDateString('es-ES');
                
                // Formatear hora
                const horaInicio = ticket.hora_inicio.substring(0, 5);
                const horaFin = ticket.hora_fin.substring(0, 5);
                
                // Formatear precio
                const precioFormateado = parseFloat(ticket.precio).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                
                // Crear filas del ticket
                const filas = [
                    { label: 'ID Reserva:', value: ticket.id_reserva },
                    { label: 'Fecha:', value: fechaFormateada },
                    { label: 'Cliente:', value: ticket.nombre_cliente },
                    { label: 'CI:', value: ticket.ci_cliente },
                    { label: 'Servicio:', value: ticket.nombre_servicio },
                    { label: 'Horario:', value: `${horaInicio} - ${horaFin}` },
                    { label: 'Precio:', value: `Bs. ${precioFormateado}` },
                    { label: 'Estado:', value: ticket.estado.charAt(0).toUpperCase() + ticket.estado.slice(1) }
                ];
                
                // Agregar filas al ticket
                filas.forEach(fila => {
                    const row = document.createElement('div');
                    row.className = 'ticket-row';
                    
                    const label = document.createElement('span');
                    label.className = 'ticket-label';
                    label.textContent = fila.label;
                    
                    const value = document.createElement('span');
                    value.className = 'ticket-value';
                    value.textContent = fila.value;
                    
                    row.appendChild(label);
                    row.appendChild(value);
                    ticketBody.appendChild(row);
                });
                
                // Establecer fecha de emisión
                const ahora = new Date();
                ticketFechaEmision.textContent = `Fecha de emisión: ${ahora.toLocaleDateString('es-ES')} ${ahora.toLocaleTimeString('es-ES')}`;
                
                // Mostrar ticket
                ticketContainer.style.display = 'block';
                
                // Imprimir automáticamente después de un breve retraso
                setTimeout(() => {
                    window.print();
                }, 500);
            }
        });
    </script>
</body>
</html>