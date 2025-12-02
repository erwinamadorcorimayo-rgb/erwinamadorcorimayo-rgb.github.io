<?php
session_start();
include 'conexion.php';

// Verificar si el cliente ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'cliente') {
    header("Location: index.php");
    exit();
}

// Obtener información del cliente
 $conexion = new Conexion();
 $pdo = $conexion->getConexion();

 $stmt = $pdo->prepare("SELECT * FROM lavadero_clientes WHERE id_cliente = ?");
 $stmt->execute([$_SESSION['id_cliente']]);
 $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

// Verificar si se obtuvo el cliente correctamente
if (!$cliente) {
    $_SESSION['error'] = "No se pudo obtener la información del cliente. Por favor, inicie sesión nuevamente.";
    header("Location: logout.php");
    exit();
}

// Obtener servicios disponibles
 $stmt = $pdo->prepare("SELECT * FROM servicios WHERE estado = 'activo'");
 $stmt->execute();
 $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener configuración (QR de pago y número de celular)
 $configuracion = [
    'qr_pago' => 'https://picsum.photos/seed/qrcode/200/200.jpg',
    'numero_celular' => '591-12345678'
];

try {
    // Verificar si la tabla configuración existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'configuracion'");
    $table_exists = $stmt->rowCount() > 0;
    
    if ($table_exists) {
        $stmt = $pdo->prepare("SELECT qr_pago, numero_celular FROM configuracion WHERE id = 1");
        $stmt->execute();
        $configuracion_db = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($configuracion_db) {
            $configuracion = $configuracion_db;
        }
    } else {
        // La tabla no existe, mostrar mensaje de error
        $_SESSION['error'] = "La tabla de configuración no existe. Por favor, contacte al administrador.";
        error_log("La tabla 'configuracion' no existe en la base de datos");
    }
} catch (PDOException $e) {
    // Error al consultar la tabla
    $_SESSION['error'] = "Error al consultar la configuración: " . $e->getMessage();
    error_log("Error al consultar configuración: " . $e->getMessage());
}

// Procesar formulario de cambio de datos
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'actualizar_datos') {
    $nombre = $_POST['nombre'];
    $direccion = $_POST['direccion'];
    $telefono = $_POST['telefono'];
    
    // Manejar la foto
    $foto = $cliente['foto'] ?? ''; // Mantener la foto actual por defecto
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $directorio = 'fotos_clientes/';
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        $archivo = $directorio . 'cliente_' . $_SESSION['id_cliente'] . '_' . time() . '_' . basename($_FILES['foto']['name']);
        move_uploaded_file($_FILES['foto']['tmp_name'], $archivo);
        $foto = $archivo;
    }
    
    try {
        // Verificar si la tabla tiene el campo foto
        $stmt = $pdo->prepare("DESCRIBE lavadero_clientes");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (in_array('foto', $columns)) {
            $stmt = $pdo->prepare("UPDATE lavadero_clientes SET nombre = ?, direccion = ?, telefono = ?, foto = ? WHERE id_cliente = ?");
            $stmt->execute([$nombre, $direccion, $telefono, $foto, $_SESSION['id_cliente']]);
        } else {
            $stmt = $pdo->prepare("UPDATE lavadero_clientes SET nombre = ?, direccion = ?, telefono = ? WHERE id_cliente = ?");
            $stmt->execute([$nombre, $direccion, $telefono, $_SESSION['id_cliente']]);
        }
        
        $_SESSION['mensaje_exito'] = "Datos actualizados correctamente";
        header("Location: gestion_clientes.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error al actualizar datos: " . $e->getMessage();
        header("Location: gestion_clientes.php");
        exit();
    }
}

// Procesar formulario de reserva
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'generar_reserva') {
    $id_servicio = $_POST['id_servicio'];
    $id_turno = $_POST['id_turno'];
    $fecha_reserva = $_POST['fecha_reserva'];
    $metodo_pago = $_POST['metodo_pago'];
    $comprobante = null;
    
    // Manejar comprobante de pago
    if ($metodo_pago == 'qr' && isset($_FILES['comprobante']) && $_FILES['comprobante']['error'] == 0) {
        $directorio = 'comprobantes/';
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        $archivo = $directorio . 'comprobante_' . $_SESSION['id_cliente'] . '_' . time() . '_' . basename($_FILES['comprobante']['name']);
        move_uploaded_file($_FILES['comprobante']['tmp_name'], $archivo);
        $comprobante = $archivo;
    } elseif ($metodo_pago == 'qr') {
        $_SESSION['error'] = "Debe cargar un comprobante de pago para el método QR";
        header("Location: gestion_clientes.php");
        exit();
    }
    
    try {
        $pdo->beginTransaction();
        
        // Insertar reserva
        $stmt = $pdo->prepare("INSERT INTO reservas (id_cliente, id_servicio, id_turno, fecha_reserva, estado) VALUES (?, ?, ?, ?, 'pendiente')");
        $stmt->execute([$_SESSION['id_cliente'], $id_servicio, $id_turno, $fecha_reserva]);
        $id_reserva = $pdo->lastInsertId();
        
        // Insertar pago
        $stmt = $pdo->prepare("INSERT INTO pagos (id_reserva, monto, metodo_pago, referencia, estado) VALUES (?, (SELECT precio FROM servicios WHERE id_servicio = ?), ?, ?, 'pendiente')");
        $stmt->execute([$id_reserva, $id_servicio, $metodo_pago, $comprobante]);
        
        $pdo->commit();
        
        $_SESSION['mensaje_exito'] = "Reserva generada correctamente. Debe estar en el lavadero 10 minutos antes de la hora de su reserva.";
        header("Location: gestion_clientes.php");
        exit();
        
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        $_SESSION['error'] = "Error al generar reserva: " . $e->getMessage();
        header("Location: gestion_clientes.php");
        exit();
    }
}

// Procesar cancelación de reserva
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'cancelar_reserva') {
    $id_reserva = $_POST['id_reserva'];
    
    try {
        $stmt = $pdo->prepare("CALL cancelar_reserva(?, ?)");
        $stmt->execute([$id_reserva, $_SESSION['ci']]);
        
        $_SESSION['mensaje_exito'] = "Reserva cancelada correctamente";
        header("Location: gestion_clientes.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error al cancelar reserva: " . $e->getMessage();
        header("Location: gestion_clientes.php");
        exit();
    }
}

// Obtener historial de reservas del cliente
 $stmt = $pdo->prepare("SELECT r.id_reserva, r.fecha_reserva, r.estado, s.nombre_servicio, s.precio, t.hora_inicio, t.hora_fin 
                        FROM reservas r 
                        JOIN servicios s ON r.id_servicio = s.id_servicio 
                        JOIN turnos t ON r.id_turno = t.id_turno 
                        WHERE r.id_cliente = ? 
                        ORDER BY r.fecha_reserva DESC");
 $stmt->execute([$_SESSION['id_cliente']]);
 $historial_reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes - Lavadero</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #2ecc71;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --error-color: #e74c3c;
            --warning-color: #f39c12;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 24px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-info .user-details {
            margin-right: 15px;
            text-align: right;
        }
        
        .user-info .user-details .username {
            font-weight: bold;
        }
        
        .user-info .user-details .role {
            font-size: 12px;
            opacity: 0.8;
        }
        
        .logout-btn {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        
        .logout-btn:hover {
            background-color: #c0392b;
        }
        
        .container {
            flex: 1;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .menu-options {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            width: 100%;
            max-width: 1000px;
            margin-bottom: 30px;
        }
        
        .menu-option {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .menu-option:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }
        
        .menu-option i {
            font-size: 40px;
            margin-bottom: 15px;
            color: var(--secondary-color);
        }
        
        .menu-option h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: var(--dark-color);
        }
        
        .menu-option p {
            font-size: 14px;
            color: #777;
        }
        
        .content-section {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            width: 100%;
            max-width: 1000px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            display: none;
        }
        
        .content-section.active {
            display: block;
        }
        
        .section-title {
            font-size: 22px;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-color);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: border 0.3s;
        }
        
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: var(--secondary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
            text-decoration: none;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        .btn-danger {
            background-color: var(--error-color);
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
        }
        
        .btn-warning {
            background-color: var(--warning-color);
        }
        
        .btn-warning:hover {
            background-color: #d35400;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        table th, table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        table th {
            background-color: var(--light-color);
            font-weight: 600;
            color: var(--dark-color);
        }
        
        table tr:hover {
            background-color: #f5f5f5;
        }
        
        .notification {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }
        
        .notification.error {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--error-color);
            border-left: 4px solid var(--error-color);
        }
        
        .notification.success {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }
        
        .notification.warning {
            background-color: rgba(243, 156, 18, 0.1);
            color: var(--warning-color);
            border-left: 4px solid var(--warning-color);
        }
        
        .service-types {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .service-type {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            background-color: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .service-type h4 {
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .service-type p {
            color: #555;
            margin-bottom: 15px;
        }
        
        .service-type .price {
            font-size: 18px;
            font-weight: bold;
            color: var(--secondary-color);
        }
        
        .turnos-container {
            margin-top: 20px;
        }
        
        .turnos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .turno-option {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .turno-option:hover {
            background-color: var(--light-color);
        }
        
        .turno-option.selected {
            background-color: var(--secondary-color);
            color: white;
            border-color: var(--secondary-color);
        }
        
        .turno-option.disabled {
            background-color: #f5f5f5;
            color: #aaa;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .turno-option.disabled:hover {
            background-color: #f5f5f5;
            transform: none;
            box-shadow: none;
        }
        
        .turno-option .time {
            font-weight: bold;
            font-size: 18px;
        }
        
        .turno-option .day {
            font-size: 14px;
            margin-top: 5px;
        }
        
        .turno-option .slots {
            font-size: 14px;
            margin-top: 5px;
            color: #666;
        }
        
        .payment-methods {
            margin-top: 20px;
        }
        
        .payment-option {
            display: inline-block;
            margin-right: 20px;
            cursor: pointer;
        }
        
        .payment-option input[type="radio"] {
            display: none;
        }
        
        .payment-option label {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .payment-option label i {
            margin-right: 8px;
            font-size: 20px;
            color: #666;
        }
        
        .payment-option input[type="radio"]:checked + label i {
            color: var(--secondary-color);
        }
        
        .file-upload {
            margin-top: 15px;
            display: none;
        }
        
        .file-upload input[type="file"] {
            display: none;
        }
        
        .file-upload label {
            display: inline-block;
            padding: 8px 15px;
            background-color: var(--secondary-color);
            color: white;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .file-upload label:hover {
            background-color: #2980b9;
        }
        
        .file-upload .file-name {
            margin-left: 10px;
            font-style: italic;
            color: #666;
        }
        
        .back-btn {
            background-color: transparent;
            color: var(--secondary-color);
            border: 1px solid var(--secondary-color);
            margin-right: 10px;
        }
        
        .back-btn:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }
        
        .profile-img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 20px;
            border: 3px solid var(--light-color);
        }
        
        .profile-info {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .profile-info h2 {
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .profile-info p {
            color: #666;
        }
        
        .qr-container {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            display: none;
        }
        
        .qr-container img {
            max-width: 200px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .qr-container h3 {
            margin-bottom: 10px;
            color: var(--dark-color);
        }
        
        .qr-container p {
            color: #666;
            margin-bottom: 15px;
        }
        
        .qr-container .contact-info {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }
        
        .qr-container .contact-info i {
            margin-right: 10px;
            color: var(--secondary-color);
        }
        
        .reservation-steps {
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        
        .reservation-steps h3 {
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .reservation-steps ol {
            padding-left: 20px;
        }
        
        .reservation-steps li {
            margin-bottom: 10px;
            color: #555;
        }
        
        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #bee5eb;
        }
        
        .alert-info i {
            margin-right: 10px;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #f5c6cb;
        }
        
        .alert-danger i {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-car"></i> Lavadero</h1>
        <div class="user-info">
            <div class="user-details">
                <div class="username"><?php echo htmlspecialchars($cliente['nombre']); ?></div>
                <div class="role">Cliente</div>
            </div>
            <a href="logout.php" class="logout-btn">Cerrar Sesión</a>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($_SESSION['error'])): ?>
            <div class="notification error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensaje_exito'])): ?>
            <div class="notification success"><?php echo $_SESSION['mensaje_exito']; unset($_SESSION['mensaje_exito']); ?></div>
        <?php endif; ?>
        
        <div class="menu-options">
            <div class="menu-option" onclick="showSection('perfil')">
                <i class="fas fa-user-edit"></i>
                <h3>Perfil Cliente</h3>
                <p>Actualice sus datos personales</p>
            </div>
            
            <div class="menu-option" onclick="showSection('reservas')">
                <i class="fas fa-calendar-plus"></i>
                <h3>Horarios de Reserva</h3>
                <p>Ver horarios disponibles y genere reservas</p>
            </div>
            
            <div class="menu-option" onclick="showSection('historial')">
                <i class="fas fa-history"></i>
                <h3>Historial de Reservas</h3>
                <p>Consulte sus reservas anteriores</p>
            </div>
            
            <div class="menu-option" onclick="showSection('servicios')">
                <i class="fas fa-car"></i>
                <h3>Tipos de Lavado</h3>
                <p>Conozca nuestros servicios</p>
            </div>
        </div>
        
        <!-- Sección de Perfil -->
        <div id="perfil-section" class="content-section active">
            <h2 class="section-title">Perfil Cliente</h2>
            
            <?php if ($cliente && is_array($cliente)): ?>
                <div class="profile-info">
                    <img src="<?php echo !empty($cliente['foto']) ? htmlspecialchars($cliente['foto']) : 'https://picsum.photos/seed/avatar' . $cliente['id_cliente'] . '/150/150.jpg'; ?>" alt="Foto de perfil" class="profile-img">
                    <h2><?php echo htmlspecialchars($cliente['nombre']); ?></h2>
                    <p>CI: <?php echo htmlspecialchars($cliente['ci']); ?></p>
                </div>
                
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="actualizar_datos">
                    
                    <div class="form-group">
                        <label for="nombre">Nombre Completo</label>
                        <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($cliente['nombre']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="direccion">Dirección</label>
                        <input type="text" id="direccion" name="direccion" value="<?php echo htmlspecialchars($cliente['direccion']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telefono">Teléfono</label>
                        <input type="text" id="telefono" name="telefono" value="<?php echo htmlspecialchars($cliente['telefono']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="foto">Foto de Perfil</label>
                        <input type="file" id="foto" name="foto" accept="image/*">
                        <small>Formato: JPG, PNG. Tamaño máximo: 2MB</small>
                    </div>
                    
                    <button type="submit" class="btn">Actualizar Datos</button>
                    <button type="button" class="btn back-btn" onclick="window.location.reload()">Volver</button>
                </form>
            <?php else: ?>
                <div class="alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> No se pudo cargar la información del cliente. Por favor, contacte al administrador.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Sección de Reservas -->
        <div id="reservas-section" class="content-section">
            <h2 class="section-title">Generar Reserva</h2>
            
            <div class="reservation-steps">
                <h3>Pasos para realizar su reserva:</h3>
                <ol>
                    <li>Seleccione el tipo de lavado que necesita para su vehículo</li>
                    <li>Elija la fecha y hora disponible</li>
                    <li>Seleccione su método de pago (efectivo o QR)</li>
                    <li>Si paga con QR, cargue el comprobante de pago</li>
                    <li>Confirme su reserva</li>
                </ol>
            </div>
            
            <form method="post" id="reservaForm" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="generar_reserva">
                
                <div class="form-group">
                    <label for="id_servicio">Tipo de Lavado</label>
                    <select id="id_servicio" name="id_servicio" required>
                        <option value="">Seleccione un servicio</option>
                        <?php foreach ($servicios as $servicio): ?>
                            <option value="<?php echo $servicio['id_servicio']; ?>"><?php echo htmlspecialchars($servicio['nombre_servicio']); ?> - Bs. <?php echo number_format($servicio['precio'], 2); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="fecha_reserva">Fecha de Reserva</label>
                    <input type="date" id="fecha_reserva" name="fecha_reserva" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Seleccione un turno</label>
                    <div class="turnos-container">
                        <div class="turnos-grid" id="turnosGrid">
                            <!-- Los turnos se cargarán dinámicamente con JavaScript -->
                        </div>
                    </div>
                </div>
                
                <div class="form-group payment-methods">
                    <label>Método de Pago</label>
                    <div class="payment-option">
                        <input type="radio" id="pago_efectivo" name="metodo_pago" value="efectivo" checked>
                        <label for="pago_efectivo"><i class="fas fa-money-bill-wave"></i> Efectivo</label>
                    </div>
                    <div class="payment-option">
                        <input type="radio" id="pago_qr" name="metodo_pago" value="qr">
                        <label for="pago_qr"><i class="fas fa-qrcode"></i> QR</label>
                    </div>
                </div>
                
                <div class="qr-container" id="qrContainer">
                    <h3>Escanea el código QR para pagar</h3>
                    <?php if (!empty($configuracion['qr_pago'])): ?>
                        <img src="<?php echo htmlspecialchars($configuracion['qr_pago']); ?>" alt="QR de pago">
                    <?php else: ?>
                        <img src="qr" alt="QR de pago predeterminado">
                    <?php endif; ?>
                    
                    <div class="contact-info">
                        <i class="fas fa-phone"></i>
                        <span><?php echo !empty($configuracion['numero_celular']) ? htmlspecialchars($configuracion['numero_celular']) : '63684699'; ?></span>
                    </div>
                    <p>Una vez realizado el pago, cargue el comprobante</p>
                </div>
                
                <div class="file-upload" id="qrUpload">
                    <label for="comprobante">
                        <i class="fas fa-upload"></i> Cargar Comprobante
                    </label>
                    <input type="file" id="comprobante" name="comprobante" accept="image/*">
                    <span class="file-name" id="fileName"></span>
                </div>
                
                <div class="alert-info">
                    <i class="fas fa-info-circle"></i> Recuerde: Debe estar en el lavadero 10 minutos antes de la hora de su reserva.
                </div>
                
                <button type="submit" class="btn" id="reservarBtn">Reservar</button>
                <button type="button" class="btn back-btn" onclick="showSection('reservas')">Volver</button>
            </form>
        </div>
        
        <!-- Sección de Historial -->
        <div id="historial-section" class="content-section">
            <h2 class="section-title">Historial de Reservas</h2>
            
            <?php if (empty($historial_reservas)): ?>
                <p>No tiene reservas registradas.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Servicio</th>
                                <th>Horario</th>
                                <th>Precio</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historial_reservas as $reserva): ?>
                                <tr>
                                    <td><?php echo $reserva['id_reserva']; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($reserva['fecha_reserva'])); ?></td>
                                    <td><?php echo htmlspecialchars($reserva['nombre_servicio']); ?></td>
                                    <td><?php echo date('H:i', strtotime($reserva['hora_inicio'])) . ' - ' . date('H:i', strtotime($reserva['hora_fin'])); ?></td>
                                    <td>Bs. <?php echo number_format($reserva['precio'], 2); ?></td>
                                    <td>
                                        <?php 
                                        $estado_class = '';
                                        switch ($reserva['estado']) {
                                            case 'pendiente': $estado_class = 'text-warning'; break;
                                            case 'confirmada': $estado_class = 'text-primary'; break;
                                            case 'en_progreso': $estado_class = 'text-info'; break;
                                            case 'completada': $estado_class = 'text-success'; break;
                                            case 'cancelada': $estado_class = 'text-danger'; break;
                                        }
                                        ?>
                                        <span class="<?php echo $estado_class; ?>">
                                            <?php echo ucfirst($reserva['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($reserva['estado'] == 'pendiente'): ?>
                                            <form method="post" style="display: inline;">
                                                <input type="hidden" name="accion" value="cancelar_reserva">
                                                <input type="hidden" name="id_reserva" value="<?php echo $reserva['id_reserva']; ?>">
                                                <button type="submit" class="btn btn-danger" onclick="return confirm('¿Está seguro de cancelar esta reserva?');">Cancelar reserva</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
            <button type="button" class="btn back-btn" onclick="showSection('historial')">Volver</button>
        </div>
        
        <!-- Sección de Servicios -->
        <div id="servicios-section" class="content-section">
            <h2 class="section-title">Tipos de Lavado</h2>
            
            <div class="service-types">
                <div class="service-type">
                    <h4>Taxi Pequeño</h4>
                    <p>Vehículos pequeños como taxis compactos, autos pequeños, etc.</p>
                    <div class="price">Lavado completo: Bs. 35</div>
                    <div class="price">Solo chapa: Bs. 20</div>
                </div>
                
                <div class="service-type">
                    <h4>Taxi Mediano</h4>
                    <p>Vehículos medianos como taxis estándar, familiares, etc.</p>
                    <div class="price">Lavado completo: Bs. 40</div>
                    <div class="price">Solo chapa: Bs. 25</div>
                </div>
                
                <div class="service-type">
                    <h4>Hilux o Vagonetas</h4>
                    <p>Vehículos grandes como camionetas, SUVs, etc.</p>
                    <div class="price">Lavado completo: Bs. 55</div>
                    <div class="price">Solo chapa: Bs. 30</div>
                </div>
            </div>
            
            <button type="button" class="btn back-btn" onclick="showSection('servicios')">Volver</button>
        </div>
    </div>

    <script>
        // Mostrar sección específica
        function showSection(sectionId) {
            // Ocultar todas las secciones
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Mostrar la sección seleccionada
            document.getElementById(sectionId + '-section').classList.add('active');
        }
        
        // Cargar turnos disponibles
        document.addEventListener('DOMContentLoaded', function() {
            const servicioSelect = document.getElementById('id_servicio');
            const turnosGrid = document.getElementById('turnosGrid');
            const fechaReserva = document.getElementById('fecha_reserva');
            const qrRadio = document.getElementById('pago_qr');
            const efectivoRadio = document.getElementById('pago_efectivo');
            const qrUpload = document.getElementById('qrUpload');
            const qrContainer = document.getElementById('qrContainer');
            const fileName = document.getElementById('fileName');
            const reservarBtn = document.getElementById('reservarBtn');
            
            // Inicialmente deshabilitar el botón de reservar
            reservarBtn.disabled = true;
            
            // Vista previa de la imagen de perfil
            const fotoInput = document.getElementById('foto');
            const profileImg = document.querySelector('.profile-img');
            
            if (fotoInput && profileImg) {
                fotoInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            profileImg.src = event.target.result;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
            
            // Cargar turnos cuando se seleccione un servicio
            servicioSelect.addEventListener('change', function() {
                if (this.value && fechaReserva.value) {
                    cargarTurnos(this.value, fechaReserva.value);
                }
            });
            
            // Cargar turnos cuando se cambie la fecha
            fechaReserva.addEventListener('change', function() {
                if (servicioSelect.value && this.value) {
                    cargarTurnos(servicioSelect.value, this.value);
                }
            });
            
            // Mostrar/ocultar carga de comprobante según método de pago
            qrRadio.addEventListener('change', function() {
                if (this.checked) {
                    qrUpload.style.display = 'block';
                    qrContainer.style.display = 'block';
                    validateForm();
                } else {
                    qrUpload.style.display = 'none';
                    qrContainer.style.display = 'none';
                    validateForm();
                }
            });
            
            efectivoRadio.addEventListener('change', function() {
                if (this.checked) {
                    qrUpload.style.display = 'none';
                    qrContainer.style.display = 'none';
                    validateForm();
                }
            });
            
            // Mostrar nombre del archivo seleccionado
            document.getElementById('comprobante').addEventListener('change', function() {
                if (this.files.length > 0) {
                    fileName.textContent = this.files[0].name;
                    validateForm();
                } else {
                    fileName.textContent = '';
                    validateForm();
                }
            });
            
            // Validar formulario
            function validateForm() {
                const servicioSeleccionado = servicioSelect.value !== '';
                const fechaSeleccionada = fechaReserva.value !== '';
                const turnoSeleccionado = document.querySelector('.turno-option.selected') !== null;
                const metodoPago = document.querySelector('input[name="metodo_pago"]:checked').value;
                const comprobanteCargado = metodoPago === 'efectivo' || (metodoPago === 'qr' && document.getElementById('comprobante').files.length > 0);
                
                if (servicioSeleccionado && fechaSeleccionada && turnoSeleccionado && comprobanteCargado) {
                    reservarBtn.disabled = false;
                } else {
                    reservarBtn.disabled = true;
                }
            }
            
            // Validar cuando se selecciona un turno
            document.addEventListener('click', function(e) {
                if (e.target.closest('.turno-option')) {
                    validateForm();
                }
            });
        });
        
        // Función para cargar turnos disponibles
        function cargarTurnos(idServicio, fecha) {
            const turnosGrid = document.getElementById('turnosGrid');
            turnosGrid.innerHTML = '<p>Cargando turnos disponibles...</p>';
            
            fetch('obtener_turnos.php?id_servicio=' + idServicio + '&fecha=' + fecha)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.turnos.length > 0) {
                        turnosGrid.innerHTML = '';
                        data.turnos.forEach(turno => {
                            const turnoElement = document.createElement('div');
                            turnoElement.className = 'turno-option';
                            turnoElement.setAttribute('data-id', turno.id_turno);
                            
                            // Si hay cupos disponibles, mostrar como seleccionable
                            if (turno.cupos_disponibles > 0) {
                                turnoElement.innerHTML = `
                                    <div class="time">${turno.hora_inicio} - ${turno.hora_fin}</div>
                                    <div class="day">${turno.dia_semana}</div>
                                    <div class="slots">${turno.cupos_disponibles} cupos disponibles</div>
                                `;
                                turnoElement.addEventListener('click', function() {
                                    // Quitar selección de otros turnos
                                    document.querySelectorAll('.turno-option').forEach(opt => {
                                        opt.classList.remove('selected');
                                    });
                                    
                                    // Seleccionar este turno
                                    this.classList.add('selected');
                                    
                                    // Establecer el valor del campo oculto
                                    const inputHidden = document.createElement('input');
                                    inputHidden.type = 'hidden';
                                    inputHidden.name = 'id_turno';
                                    inputHidden.value = this.getAttribute('data-id');
                                    
                                    // Agregar al formulario si no existe
                                    if (!document.querySelector('input[name="id_turno"]')) {
                                        document.getElementById('reservaForm').appendChild(inputHidden);
                                    } else {
                                        document.querySelector('input[name="id_turno"]').value = this.getAttribute('data-id');
                                    }
                                    
                                    // Validar formulario
                                    validateForm();
                                });
                            } else {
                                // Si no hay cupos, mostrar como no disponible
                                turnoElement.classList.add('disabled');
                                turnoElement.innerHTML = `
                                    <div class="time">${turno.hora_inicio} - ${turno.hora_fin}</div>
                                    <div class="day">${turno.dia_semana}</div>
                                    <div class="slots">No disponible</div>
                                `;
                            }
                            turnosGrid.appendChild(turnoElement);
                        });
                    } else {
                        turnosGrid.innerHTML = '<p>No hay turnos programados para este día.</p>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    turnosGrid.innerHTML = '<p>Error al cargar turnos. Intente nuevamente.</p>';
                });
        }
    </script>
</body>
</html>