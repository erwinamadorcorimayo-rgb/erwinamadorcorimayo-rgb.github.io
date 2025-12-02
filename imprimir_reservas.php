<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'dueno') {
    header("Location: index.php");
    exit();
}

// Verificar si hay datos para imprimir
if (!isset($_SESSION['imprimir_reservas'])) {
    $_SESSION['error'] = "No hay datos para imprimir";
    header("Location: gestion_reportes.php");
    exit();
}

// Obtener datos de la sesión
 $datos_impresion = $_SESSION['imprimir_reservas'];
 $fecha_inicio = $datos_impresion['fecha_inicio'];
 $fecha_fin = $datos_impresion['fecha_fin'];
 $reservas = $datos_impresion['reservas'];

// Limpiar la variable de sesión
unset($_SESSION['imprimir_reservas']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imprimir Reservas - Sistema de Lavadero</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #000;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .table th, .table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        
        .table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        
        .table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-badge.pendiente {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-badge.confirmada {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .status-badge.en_progreso {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-badge.completada {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-badge.cancelada {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
        
        .no-print {
            display: block;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            margin-right: 10px;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            
            body {
                margin: 0;
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
        <a href="gestion_reportes.php" class="btn"><i class="fas fa-arrow-left"></i> Volver</a>
    </div>
    
    <div class="header">
        <h1>Reporte de Reservas</h1>
        <p><strong>Período:</strong> <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></p>
        <p><strong>Fecha de impresión:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <?php if (empty($reservas)): ?>
        <p>No hay reservas en el período seleccionado.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>CI</th>
                    <th>Servicio</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($reservas as $reserva): ?>
                    <tr>
                        <td><?php echo $reserva['id_reserva']; ?></td>
                        <td><?php echo htmlspecialchars($reserva['nombre_cliente']); ?></td>
                        <td><?php echo htmlspecialchars($reserva['ci_cliente']); ?></td>
                        <td><?php echo htmlspecialchars($reserva['nombre_servicio']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($reserva['fecha_reserva'])); ?></td>
                        <td><?php echo date('H:i', strtotime($reserva['hora_inicio'])) . ' - ' . date('H:i', strtotime($reserva['hora_fin'])); ?></td>
                        <td>
                            <span class="status-badge <?php echo $reserva['estado']; ?>">
                                <?php echo ucfirst($reserva['estado']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="footer">
            <p>Sistema de Lavadero "La Meta" - <?php echo date('Y'); ?></p>
        </div>
    <?php endif; ?>
</body>
</html>