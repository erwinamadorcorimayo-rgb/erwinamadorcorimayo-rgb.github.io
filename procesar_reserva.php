<?php
session_start();
include 'conexion.php';

// Verificar si el cliente ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'cliente') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_turno = $_POST['id_turno'];
    $id_servicio = $_POST['id_servicio'];
    $descripcion = $_POST['descripcion'];
    $metodo_pago = $_POST['metodo_pago'];
    
    $conexion = new Conexion();
    $pdo = $conexion->getConexion();
    
    try {
        // Obtener información del cliente
        $stmt = $pdo->prepare("SELECT id_cliente FROM lavadero_clientes WHERE ci = ?");
        $stmt->execute([$_SESSION['ci']]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Insertar reserva
        $stmt = $pdo->prepare("INSERT INTO reservas (id_cliente, id_servicio, id_turno, fecha_reserva, estado, notas) 
                              VALUES (?, ?, ?, CURDATE(), 'pendiente', ?)");
        $stmt->execute([$cliente['id_cliente'], $id_servicio, $id_turno, $descripcion]);
        
        $id_reserva = $pdo->lastInsertId();
        
        // Insertar pago
        $stmt = $pdo->prepare("SELECT precio FROM servicios WHERE id_servicio = ?");
        $stmt->execute([$id_servicio]);
        $servicio = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $estado_pago = ($metodo_pago == 'efectivo') ? 'pendiente' : 'pendiente';
        
        $stmt = $pdo->prepare("INSERT INTO pagos (id_reserva, monto, metodo_pago, estado) 
                              VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_reserva, $servicio['precio'], $metodo_pago, $estado_pago]);
        
        // Si es pago por QR y se subió comprobante, actualizar estado del pago
        if ($metodo_pago == 'qr' && isset($_FILES['comprobante']) && $_FILES['comprobante']['error'] == 0) {
            // Aquí se podría guardar el comprobante en el servidor y actualizar el estado
            // Por ahora, solo actualizamos el estado a 'completado'
            $stmt = $pdo->prepare("UPDATE pagos SET estado = 'completado' WHERE id_reserva = ?");
            $stmt->execute([$id_reserva]);
            
            // Actualizar estado de la reserva
            $stmt = $pdo->prepare("UPDATE reservas SET estado = 'confirmada' WHERE id_reserva = ?");
            $stmt->execute([$id_reserva]);
        }
        
        $_SESSION['reserva_exitosa'] = "Reserva realizada correctamente. Debe estar en el lavadero 10 minutos antes de la hora de su reserva.";
        header("Location: gestion_clientes.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_reserva'] = "Error: " . $e->getMessage();
        header("Location: gestion_clientes.php");
        exit();
    }
} else {
    header("Location: gestion_clientes.php");
    exit();
}
?>