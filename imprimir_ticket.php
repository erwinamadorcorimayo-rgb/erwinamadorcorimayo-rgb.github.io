<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'dueno') {
    header("Location: index.php");
    exit();
}

// Verificar si hay datos de ticket en la sesión
if (!isset($_SESSION['ticket_data'])) {
    header("Location: gestion_reportes.php");
    exit();
}

 $ticket = $_SESSION['ticket_data'];
unset($_SESSION['ticket_data']); // Limpiar los datos de la sesión
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket de Reserva - Sistema de Lavadero</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        
        .ticket-container {
            max-width: 400px;
            margin: 0 auto;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .ticket-header {
            background-color: #2c3e50;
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
            transition: background-color 0.3s;
            margin: 0 5px;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        .btn-print {
            background-color: #2ecc71;
        }
        
        .btn-print:hover {
            background-color: #27ae60;
        }
        
        @media print {
            body {
                background-color: white;
                padding: 0;
            }
            
            .ticket-actions {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="ticket-container">
        <div class="ticket-header">
            <h1><i class="fas fa-car"></i> Lavadero</h1>
            <p>Ticket de Reserva</p>
        </div>
        
        <div class="ticket-body">
            <div class="ticket-row">
                <span class="ticket-label">ID Reserva:</span>
                <span class="ticket-value"><?php echo $ticket['id_reserva']; ?></span>
            </div>
            
            <div class="ticket-row">
                <span class="ticket-label">Fecha:</span>
                <span class="ticket-value"><?php echo date('d/m/Y', strtotime($ticket['fecha_reserva'])); ?></span>
            </div>
            
            <div class="ticket-row">
                <span class="ticket-label">Cliente:</span>
                <span class="ticket-value"><?php echo $ticket['nombre_cliente']; ?></span>
            </div>
            
            <div class="ticket-row">
                <span class="ticket-label">CI:</span>
                <span class="ticket-value"><?php echo $ticket['ci_cliente']; ?></span>
            </div>
            
            <div class="ticket-row">
                <span class="ticket-label">Servicio:</span>
                <span class="ticket-value"><?php echo $ticket['nombre_servicio']; ?></span>
            </div>
            
            <div class="ticket-row">
                <span class="ticket-label">Horario:</span>
                <span class="ticket-value"><?php echo date('H:i', strtotime($ticket['hora_inicio'])) . ' - ' . date('H:i', strtotime($ticket['hora_fin'])); ?></span>
            </div>
            
            <div class="ticket-row">
                <span class="ticket-label">Precio:</span>
                <span class="ticket-value">Bs. <?php echo number_format($ticket['precio'], 2, ',', '.'); ?></span>
            </div>
            
            <div class="ticket-row">
                <span class="ticket-label">Estado:</span>
                <span class="ticket-value"><?php echo ucfirst($ticket['estado']); ?></span>
            </div>
        </div>
        
        <div class="ticket-footer">
            <p>Gracias por preferir nuestros servicios</p>
            <p>Fecha de emisión: <?php echo date('d/m/Y H:i'); ?></p>
        </div>
        
        <div class="ticket-actions">
            <button class="btn btn-print" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
            <a href="gestion_reportes.php" class="btn"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>
    </div>
</body>
</html>