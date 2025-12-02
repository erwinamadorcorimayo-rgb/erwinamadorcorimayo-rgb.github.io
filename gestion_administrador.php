<?php
session_start();
include 'conexion.php';

// Verificar si el administrador ha iniciado sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'administrador') {
    header("Location: index.php");
    exit();
}

// Verificar si el administrador ha excedido el número de registros permitidos
if (!isset($_SESSION['registros_admin'])) {
    $_SESSION['registros_admin'] = 0;
}

if ($_SESSION['registros_admin'] >= 5) {
    $_SESSION['error'] = "Ha alcanzado el límite de registros permitidos";
    header("Location: index.php");
    exit();
}

 $conexion = new Conexion();
 $pdo = $conexion->getConexion();

// Obtener lista de clientes
 $stmt = $pdo->prepare("SELECT * FROM lavadero_clientes");
 $stmt->execute();
 $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de servicios
 $stmt = $pdo->prepare("SELECT * FROM servicios");
 $stmt->execute();
 $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener reservas recientes no atendidas
 $stmt = $pdo->prepare("SELECT r.*, c.nombre as nombre_cliente, s.nombre_servicio, t.hora_inicio, t.hora_fin 
                      FROM reservas r 
                      JOIN lavadero_clientes c ON r.id_cliente = c.id_cliente 
                      JOIN servicios s ON r.id_servicio = s.id_servicio 
                      JOIN turnos t ON r.id_turno = t.id_turno 
                      WHERE r.estado IN ('pendiente', 'confirmada') 
                      ORDER BY r.fecha_reserva DESC");
 $stmt->execute();
 $reservas_pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener reservas ya atendidas
 $stmt = $pdo->prepare("SELECT r.*, c.nombre as nombre_cliente, s.nombre_servicio, t.hora_inicio, t.hora_fin 
                      FROM reservas r 
                      JOIN lavadero_clientes c ON r.id_cliente = c.id_cliente 
                      JOIN servicios s ON r.id_servicio = s.id_servicio 
                      JOIN turnos t ON r.id_turno = t.id_turno 
                      WHERE r.estado = 'completada' 
                      ORDER BY r.fecha_reserva DESC");
 $stmt->execute();
 $reservas_completadas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener configuración actual (QR y número de celular)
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
    }
} catch (PDOException $e) {
    // Error al consultar la tabla
    error_log("Error al consultar configuración: " . $e->getMessage());
}

// Procesar formulario de actualización de configuración
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'actualizar_configuracion') {
    $numero_celular = $_POST['numero_celular'];
    $qr_pago = $configuracion['qr_pago']; // Mantener el QR actual por defecto
    
    // Manejar la imagen QR
    if (isset($_FILES['qr_pago']) && $_FILES['qr_pago']['error'] == 0) {
        // Validar tipo de archivo
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!in_array($_FILES['qr_pago']['type'], $allowed_types)) {
            $_SESSION['configuracion_error'] = "Solo se permiten imágenes JPG o PNG";
            header("Location: admin.php?section=configuracion");
            exit();
        }
        
        // Validar tamaño (máximo 2MB)
        if ($_FILES['qr_pago']['size'] > 2097152) {
            $_SESSION['configuracion_error'] = "La imagen no puede superar los 2MB";
            header("Location: admin.php?section=configuracion");
            exit();
        }
        
        $directorio = 'imagenes/';
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        $archivo = $directorio . 'qr_pago_' . time() . '_' . basename($_FILES['qr_pago']['name']);
        
        if (move_uploaded_file($_FILES['qr_pago']['tmp_name'], $archivo)) {
            $qr_pago = $archivo;
        } else {
            $_SESSION['configuracion_error'] = "Error al subir la imagen";
            header("Location: admin.php?section=configuracion");
            exit();
        }
    }
    
    try {
        // Verificar si la tabla configuración existe
        $stmt = $pdo->query("SHOW TABLES LIKE 'configuracion'");
        $table_exists = $stmt->rowCount() > 0;
        
        if ($table_exists) {
            // Actualizar configuración existente
            $stmt = $pdo->prepare("UPDATE configuracion SET qr_pago = ?, numero_celular = ? WHERE id = 1");
            $stmt->execute([$qr_pago, $numero_celular]);
        } else {
            // Crear tabla y configuración si no existe
            $pdo->exec("CREATE TABLE configuracion (
                id INT AUTO_INCREMENT PRIMARY KEY,
                qr_pago VARCHAR(255) NOT NULL,
                numero_celular VARCHAR(20) NOT NULL
            )");
            
            $stmt = $pdo->prepare("INSERT INTO configuracion (qr_pago, numero_celular) VALUES (?, ?)");
            $stmt->execute([$qr_pago, $numero_celular]);
        }
        
        // Actualizar la variable de configuración para la vista actual
        $configuracion['qr_pago'] = $qr_pago;
        $configuracion['numero_celular'] = $numero_celular;
        
        $_SESSION['configuracion_success'] = "Configuración actualizada correctamente";
        header("Location: admin.php?section=configuracion");
        exit();
    } catch (PDOException $e) {
        $_SESSION['configuracion_error'] = "Error al actualizar configuración: " . $e->getMessage();
        header("Location: admin.php?section=configuracion");
        exit();
    }
}

// Verificar si hay un parámetro section en la URL
 $sectionActiva = 'clientes'; // Valor por defecto
if (isset($_GET['section']) && in_array($_GET['section'], ['clientes', 'servicios', 'reservas', 'calendario', 'configuracion'])) {
    $sectionActiva = $_GET['section'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Administrador - Lavadero</title>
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
        
        .btn-danger {
            background-color: var(--error-color);
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
        }
        
        .btn-success {
            background-color: var(--success-color);
        }
        
        .btn-success:hover {
            background-color: #27ae60;
        }
        
        .btn-warning {
            background-color: #f39c12;
        }
        
        .btn-warning:hover {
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
            display: flex;
            align-items: center;
        }
        
        .notification i {
            margin-right: 10px;
            font-size: 18px;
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
        
        .hidden {
            display: none;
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
        
        .modal-footer {
            padding: 20px;
            border-top: 1px solid #ddd;
            text-align: right;
        }
        
        .close {
            font-size: 24px;
            cursor: pointer;
            color: #777;
        }
        
        .close:hover {
            color: var(--dark-color);
        }
        
        .search-form {
            display: flex;
            margin-bottom: 20px;
        }
        
        .search-form input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px 0 0 4px;
            font-size: 16px;
        }
        
        .search-form button {
            padding: 10px 20px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            font-size: 16px;
            cursor: pointer;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 7px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1;
            color: #fff;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 10px;
        }
        
        .badge-warning {
            background-color: #f39c12;
        }
        
        .badge-info {
            background-color: #3498db;
        }
        
        .badge-primary {
            background-color: #2c3e50;
        }
        
        .badge-success {
            background-color: #2ecc71;
        }
        
        .badge-danger {
            background-color: #e74c3c;
        }
        
        .qr-container {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        
        .qr-container img {
            max-width: 200px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 15px;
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
        
        .file-upload {
            margin-top: 15px;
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
        
        /* Estilos para vista previa de imagen */
        .preview-container {
            margin-top: 15px;
            text-align: center;
        }
        
        .preview-container img {
            max-width: 200px;
            max-height: 200px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        /* Estilos para el spinner de carga */
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-car"></i> Lavadero</h2>
                <p>Panel de Administrador</p>
            </div>
            <div class="sidebar-menu">
                <a href="#clientes" class="menu-item <?php echo ($sectionActiva == 'clientes') ? 'active' : ''; ?>" data-section="clientes">
                    <i class="fas fa-users"></i> Lista de Clientes
                </a>
                <a href="#servicios" class="menu-item <?php echo ($sectionActiva == 'servicios') ? 'active' : ''; ?>" data-section="servicios">
                    <i class="fas fa-list"></i> Lista de Servicios
                </a>
                <a href="#reservas" class="menu-item <?php echo ($sectionActiva == 'reservas') ? 'active' : ''; ?>" data-section="reservas">
                    <i class="fas fa-calendar-check"></i> Reservas de Usuario
                </a>
                <a href="#calendario" class="menu-item <?php echo ($sectionActiva == 'calendario') ? 'active' : ''; ?>" data-section="calendario">
                    <i class="fas fa-calendar-alt"></i> Calendario de Reservas
                </a>
                <a href="#configuracion" class="menu-item <?php echo ($sectionActiva == 'configuracion') ? 'active' : ''; ?>" data-section="configuracion">
                    <i class="fas fa-qrcode"></i> Configuración de Pago
                </a>
                <a href="index.php?logout=true" class="menu-item">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
        
        <div class="content">
            <div class="content-header">
                <h1>Gestión de Administrador</h1>
                <p>Administre clientes, servicios y reservas</p>
            </div>
            
            <?php if (isset($_SESSION['cliente_registrado'])): ?>
                <div class="notification success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['cliente_registrado']; unset($_SESSION['cliente_registrado']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['cliente_actualizado'])): ?>
                <div class="notification success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['cliente_actualizado']; unset($_SESSION['cliente_actualizado']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['cliente_eliminado'])): ?>
                <div class="notification success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['cliente_eliminado']; unset($_SESSION['cliente_eliminado']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['servicio_registrado'])): ?>
                <div class="notification success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['servicio_registrado']; unset($_SESSION['servicio_registrado']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['servicio_actualizado'])): ?>
                <div class="notification success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['servicio_actualizado']; unset($_SESSION['servicio_actualizado']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['servicio_eliminado'])): ?>
                <div class="notification success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['servicio_eliminado']; unset($_SESSION['servicio_eliminado']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['reserva_finalizada'])): ?>
                <div class="notification success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['reserva_finalizada']; unset($_SESSION['reserva_finalizada']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Sección de Lista de Clientes -->
            <div id="clientes" class="content-section <?php echo ($sectionActiva == 'clientes') ? '' : 'hidden'; ?>">
                <div class="card">
                    <div class="card-header">
                        <h2>Lista de Clientes</h2>
                        <button class="btn btn-success" id="nuevoClienteBtn">Nuevo Cliente</button>
                    </div>
                    <div class="card-body">
                        <div class="search-form">
                            <input type="text" id="buscarCliente" placeholder="Buscar cliente por nombre, CI o teléfono...">
                            <button type="button" id="buscarClienteBtn"><i class="fas fa-search"></i></button>
                        </div>
                        
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>CI</th>
                                    <th>Teléfono</th>
                                    <th>Email</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaClientes">
                                <?php foreach ($clientes as $cliente): ?>
                                    <tr>
                                        <td><?php echo $cliente['id_cliente']; ?></td>
                                        <td><?php echo $cliente['nombre']; ?></td>
                                        <td><?php echo $cliente['ci']; ?></td>
                                        <td><?php echo $cliente['telefono']; ?></td>
                                        <td><?php echo $cliente['email']; ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn btn-sm editar-cliente-btn" data-id="<?php echo $cliente['id_cliente']; ?>">Editar</button>
                                                <button class="btn btn-sm btn-danger eliminar-cliente-btn" data-id="<?php echo $cliente['id_cliente']; ?>">Eliminar</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Sección de Lista de Servicios -->
            <div id="servicios" class="content-section <?php echo ($sectionActiva == 'servicios') ? '' : 'hidden'; ?>">
                <div class="card">
                    <div class="card-header">
                        <h2>Lista de Servicios</h2>
                        <button class="btn btn-success" id="nuevoServicioBtn">Nuevo Servicio</button>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Descripción</th>
                                    <th>Precio</th>
                                    <th>Duración</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaServicios">
                                <?php foreach ($servicios as $servicio): ?>
                                    <tr>
                                        <td><?php echo $servicio['id_servicio']; ?></td>
                                        <td><?php echo $servicio['nombre_servicio']; ?></td>
                                        <td><?php echo $servicio['descripcion']; ?></td>
                                        <td>Bs. <?php echo $servicio['precio']; ?></td>
                                        <td><?php echo $servicio['duracion_estimada']; ?> min</td>
                                        <td>
                                            <?php 
                                            $estado = $servicio['estado'];
                                            $clase_estado = ($estado == 'activo') ? 'success' : 'danger';
                                            echo "<span class='badge badge-$clase_estado'>$estado</span>";
                                            ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn btn-sm editar-servicio-btn" data-id="<?php echo $servicio['id_servicio']; ?>">Editar</button>
                                                <button class="btn btn-sm btn-danger eliminar-servicio-btn" data-id="<?php echo $servicio['id_servicio']; ?>">Eliminar</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Sección de Reservas de Usuario -->
            <div id="reservas" class="content-section <?php echo ($sectionActiva == 'reservas') ? '' : 'hidden'; ?>">
                <div class="card">
                    <div class="card-header">
                        <h2>Reservas de Usuario</h2>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Cliente</th>
                                    <th>Servicio</th>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Estado</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservas_pendientes as $reserva): ?>
                                    <tr>
                                        <td><?php echo $reserva['id_reserva']; ?></td>
                                        <td><?php echo $reserva['nombre_cliente']; ?></td>
                                        <td><?php echo $reserva['nombre_servicio']; ?></td>
                                        <td><?php echo $reserva['fecha_reserva']; ?></td>
                                        <td><?php echo $reserva['hora_inicio'] . " - " . $reserva['hora_fin']; ?></td>
                                        <td>
                                            <?php 
                                            $estado = $reserva['estado'];
                                            $clase_estado = '';
                                            
                                            switch ($estado) {
                                                case 'pendiente':
                                                    $clase_estado = 'warning';
                                                    break;
                                                case 'confirmada':
                                                    $clase_estado = 'info';
                                                    break;
                                                case 'en_progreso':
                                                    $clase_estado = 'primary';
                                                    break;
                                            }
                                            
                                            echo "<span class='badge badge-$clase_estado'>$estado</span>";
                                            ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-success btn-sm finalizar-reserva-btn" data-id="<?php echo $reserva['id_reserva']; ?>">Registro Finalizado</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Sección de Calendario de Reservas -->
            <div id="calendario" class="content-section <?php echo ($sectionActiva == 'calendario') ? '' : 'hidden'; ?>">
                <div class="card">
                    <div class="card-header">
                        <h2>Calendario de Reservas</h2>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Cliente</th>
                                    <th>Servicio</th>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservas_completadas as $reserva): ?>
                                    <tr>
                                        <td><?php echo $reserva['id_reserva']; ?></td>
                                        <td><?php echo $reserva['nombre_cliente']; ?></td>
                                        <td><?php echo $reserva['nombre_servicio']; ?></td>
                                        <td><?php echo $reserva['fecha_reserva']; ?></td>
                                        <td><?php echo $reserva['hora_inicio'] . " - " . $reserva['hora_fin']; ?></td>
                                        <td>
                                            <?php 
                                            $estado = $reserva['estado'];
                                            $clase_estado = '';
                                            
                                            switch ($estado) {
                                                case 'completada':
                                                    $clase_estado = 'success';
                                                    break;
                                                case 'cancelada':
                                                    $clase_estado = 'danger';
                                                    break;
                                            }
                                            
                                            echo "<span class='badge badge-$clase_estado'>$estado</span>";
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Sección de Configuración de Pago QR -->
            <div id="configuracion" class="content-section <?php echo ($sectionActiva == 'configuracion') ? '' : 'hidden'; ?>">
                <div class="card">
                    <div class="card-header">
                        <h2>Configuración de Pago QR</h2>
                        <button class="btn btn-success" id="editarConfiguracionBtn">Editar Configuración</button>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['configuracion_error'])): ?>
                            <div class="notification error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $_SESSION['configuracion_error']; unset($_SESSION['configuracion_error']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['configuracion_success'])): ?>
                            <div class="notification success">
                                <i class="fas fa-check-circle"></i>
                                <?php echo $_SESSION['configuracion_success']; unset($_SESSION['configuracion_success']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="qr-container">
                            <h3>Código QR de Pago Actual</h3>
                            <img src="<?php echo htmlspecialchars($configuracion['qr_pago']); ?>" alt="QR de pago">
                            
                            <div class="contact-info">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($configuracion['numero_celular']); ?></span>
                            </div>
                            <p>Este código QR y número de celular se mostrarán a los clientes cuando seleccionen el método de pago QR.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para Nuevo Cliente -->
    <div id="nuevoClienteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Nuevo Cliente</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="nuevoClienteNotification" class="notification"></div>
                
                <form id="nuevoClienteForm" method="post" action="registrar_cliente_admin.php">
                    <div class="form-group">
                        <label for="nuevoNombre">Nombre Completo</label>
                        <input type="text" id="nuevoNombre" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nuevoCI">Cédula de Identidad</label>
                        <input type="text" id="nuevoCI" name="ci" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nuevoTelefono">Teléfono</label>
                        <input type="text" id="nuevoTelefono" name="telefono">
                    </div>
                    
                    <div class="form-group">
                        <label for="nuevoEmail">Email</label>
                        <input type="email" id="nuevoEmail" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="nuevoDireccion">Dirección</label>
                        <input type="text" id="nuevoDireccion" name="direccion">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">Registrar Cliente</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para Editar Cliente -->
    <div id="editarClienteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Editar Cliente</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="editarClienteNotification" class="notification"></div>
                
                <form id="editarClienteForm" method="post" action="actualizar_cliente_admin.php">
                    <input type="hidden" id="editarIdCliente" name="id_cliente">
                    
                    <div class="form-group">
                        <label for="editarNombre">Nombre Completo</label>
                        <input type="text" id="editarNombre" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editarCI">Cédula de Identidad</label>
                        <input type="text" id="editarCI" name="ci" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editarTelefono">Teléfono</label>
                        <input type="text" id="editarTelefono" name="telefono">
                    </div>
                    
                    <div class="form-group">
                        <label for="editarEmail">Email</label>
                        <input type="email" id="editarEmail" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="editarDireccion">Dirección</label>
                        <input type="text" id="editarDireccion" name="direccion">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para Nuevo Servicio -->
    <div id="nuevoServicioModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Nuevo Servicio</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="nuevoServicioNotification" class="notification"></div>
                
                <form id="nuevoServicioForm" method="post" action="registrar_servicio.php">
                    <div class="form-group">
                        <label for="nuevoNombreServicio">Nombre del Servicio</label>
                        <input type="text" id="nuevoNombreServicio" name="nombre_servicio" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nuevaDescripcion">Descripción</label>
                        <textarea id="nuevaDescripcion" name="descripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="nuevoPrecio">Precio (Bs.)</label>
                        <input type="number" id="nuevoPrecio" name="precio" step="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nuevaDuracion">Duración Estimada (minutos)</label>
                        <input type="number" id="nuevaDuracion" name="duracion_estimada" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nuevoEstado">Estado</label>
                        <select id="nuevoEstado" name="estado">
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">Registrar Servicio</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para Editar Servicio -->
    <div id="editarServicioModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Editar Servicio</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="editarServicioNotification" class="notification"></div>
                
                <form id="editarServicioForm" method="post" action="actualizar_servicio.php">
                    <input type="hidden" id="editarIdServicio" name="id_servicio">
                    
                    <div class="form-group">
                        <label for="editarNombreServicio">Nombre del Servicio</label>
                        <input type="text" id="editarNombreServicio" name="nombre_servicio" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editarDescripcion">Descripción</label>
                        <textarea id="editarDescripcion" name="descripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="editarPrecio">Precio (Bs.)</label>
                        <input type="number" id="editarPrecio" name="precio" step="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editarDuracion">Duración Estimada (minutos)</label>
                        <input type="number" id="editarDuracion" name="duracion_estimada" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editarEstado">Estado</label>
                        <select id="editarEstado" name="estado">
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para Editar Configuración de Pago QR -->
    <div id="editarConfiguracionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Editar Configuración de Pago QR</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="editarConfiguracionNotification" class="notification"></div>
                
                <form id="editarConfiguracionForm" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="actualizar_configuracion">
                    
                    <div class="form-group">
                        <label for="editarNumeroCelular">Número de Celular</label>
                        <input type="text" id="editarNumeroCelular" name="numero_celular" value="<?php echo htmlspecialchars($configuracion['numero_celular']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editarQRPago">Código QR de Pago</label>
                        <div class="qr-container">
                            <img src="<?php echo htmlspecialchars($configuracion['qr_pago']); ?>" alt="QR de pago actual">
                        </div>
                        <div class="file-upload">
                            <label for="editarQRPago">
                                <i class="fas fa-upload"></i> Cambiar QR
                            </label>
                            <input type="file" id="editarQRPago" name="qr_pago" accept="image/*">
                            <span class="file-name" id="qrFileName"></span>
                        </div>
                        <div class="preview-container" id="qrPreview"></div>
                        <small>Formato: JPG, PNG. Tamaño máximo: 2MB</small>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-success" id="guardarConfiguracionBtn">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para Confirmar Eliminación -->
    <div id="confirmarEliminarModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Confirmar Eliminación</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <p>¿Está seguro que desea eliminar este elemento? Esta acción no se puede deshacer.</p>
                <div class="modal-footer">
                    <button class="btn btn-danger" id="confirmarEliminarBtn">Eliminar</button>
                    <button class="btn" id="cancelarEliminarBtn">Cancelar</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para Finalizar Reserva -->
    <div id="finalizarReservaModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Finalizar Reserva</h2>
                <button class="close">&times;</button>
            </div>
            <div class="modal-body">
                <p>¿Está seguro que desea marcar esta reserva como finalizada?</p>
                <p>Una vez finalizada, la reserva aparecerá en el calendario de reservas completadas.</p>
                <div class="modal-footer">
                    <button class="btn btn-success" id="confirmarFinalizarBtn">Finalizar</button>
                    <button class="btn" id="cancelarFinalizarBtn">Cancelar</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Verificar si hay un parámetro 'section' en la URL
            const urlParams = new URLSearchParams(window.location.search);
            const sectionParam = urlParams.get('section');
            
            // Navegación entre secciones
            const menuItems = document.querySelectorAll('.menu-item[data-section]');
            const contentSections = document.querySelectorAll('.content-section');
            
            // Función para mostrar una sección específica
            function showSection(sectionId) {
                // Remover clase active de todos los items
                menuItems.forEach(i => i.classList.remove('active'));
                
                // Agregar clase active al item actual
                const menuItem = document.querySelector(`.menu-item[data-section="${sectionId}"]`);
                if (menuItem) {
                    menuItem.classList.add('active');
                }
                
                // Ocultar todas las secciones
                contentSections.forEach(section => {
                    section.classList.add('hidden');
                });
                
                // Mostrar la sección correspondiente
                const section = document.getElementById(sectionId);
                if (section) {
                    section.classList.remove('hidden');
                }
            }
            
            // Si hay un parámetro section en la URL, mostrar esa sección
            if (sectionParam) {
                showSection(sectionParam);
            }
            
            // Asignar eventos a los items del menú
            menuItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const sectionId = this.getAttribute('data-section');
                    showSection(sectionId);
                    
                    // Actualizar la URL sin recargar la página
                    const url = new URL(window.location);
                    url.searchParams.set('section', sectionId);
                    window.history.pushState({}, '', url);
                });
            });
            
            // Modales
            const modals = document.querySelectorAll('.modal');
            const closeBtns = document.querySelectorAll('.close');
            
            // Cerrar modales
            closeBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    this.closest('.modal').style.display = 'none';
                });
            });
            
            // Cerrar modal al hacer clic fuera del contenido
            window.addEventListener('click', function(event) {
                if (event.target.classList.contains('modal')) {
                    event.target.style.display = 'none';
                }
            });
            
            // Nuevo Cliente
            const nuevoClienteBtn = document.getElementById('nuevoClienteBtn');
            const nuevoClienteModal = document.getElementById('nuevoClienteModal');
            
            nuevoClienteBtn.addEventListener('click', function() {
                nuevoClienteModal.style.display = 'flex';
            });
            
            // Editar Cliente
            const editarClienteBtns = document.querySelectorAll('.editar-cliente-btn');
            const editarClienteModal = document.getElementById('editarClienteModal');
            
            editarClienteBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const idCliente = this.getAttribute('data-id');
                    
                    // Obtener datos del cliente
                    fetch(`obtener_cliente.php?id=${idCliente}`)
                        .then(response => response.json())
                        .then(data => {
                            document.getElementById('editarIdCliente').value = data.id_cliente;
                            document.getElementById('editarNombre').value = data.nombre;
                            document.getElementById('editarCI').value = data.ci;
                            document.getElementById('editarTelefono').value = data.telefono;
                            document.getElementById('editarEmail').value = data.email;
                            document.getElementById('editarDireccion').value = data.direccion;
                            
                            editarClienteModal.style.display = 'flex';
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error al obtener los datos del cliente');
                        });
                });
            });
            
            // Eliminar Cliente
            const eliminarClienteBtns = document.querySelectorAll('.eliminar-cliente-btn');
            const confirmarEliminarModal = document.getElementById('confirmarEliminarModal');
            let elementoAEliminar = null;
            let tipoElemento = null;
            
            eliminarClienteBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const idCliente = this.getAttribute('data-id');
                    elementoAEliminar = idCliente;
                    tipoElemento = 'cliente';
                    confirmarEliminarModal.style.display = 'flex';
                });
            });
            
            // Nuevo Servicio
            const nuevoServicioBtn = document.getElementById('nuevoServicioBtn');
            const nuevoServicioModal = document.getElementById('nuevoServicioModal');
            
            nuevoServicioBtn.addEventListener('click', function() {
                nuevoServicioModal.style.display = 'flex';
            });
            
            // Editar Servicio
            const editarServicioBtns = document.querySelectorAll('.editar-servicio-btn');
            const editarServicioModal = document.getElementById('editarServicioModal');
            
            editarServicioBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const idServicio = this.getAttribute('data-id');
                    
                    // Obtener datos del servicio
                    fetch(`obtener_servicio.php?id=${idServicio}`)
                        .then(response => response.json())
                        .then(data => {
                            document.getElementById('editarIdServicio').value = data.id_servicio;
                            document.getElementById('editarNombreServicio').value = data.nombre_servicio;
                            document.getElementById('editarDescripcion').value = data.descripcion;
                            document.getElementById('editarPrecio').value = data.precio;
                            document.getElementById('editarDuracion').value = data.duracion_estimada;
                            document.getElementById('editarEstado').value = data.estado;
                            
                            editarServicioModal.style.display = 'flex';
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error al obtener los datos del servicio');
                        });
                });
            });
            
            // Eliminar Servicio
            const eliminarServicioBtns = document.querySelectorAll('.eliminar-servicio-btn');
            
            eliminarServicioBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const idServicio = this.getAttribute('data-id');
                    elementoAEliminar = idServicio;
                    tipoElemento = 'servicio';
                    confirmarEliminarModal.style.display = 'flex';
                });
            });
            
            // Confirmar Eliminación
            const confirmarEliminarBtn = document.getElementById('confirmarEliminarBtn');
            const cancelarEliminarBtn = document.getElementById('cancelarEliminarBtn');
            
            confirmarEliminarBtn.addEventListener('click', function() {
                if (elementoAEliminar && tipoElemento) {
                    if (tipoElemento === 'cliente') {
                        window.location.href = `eliminar_cliente.php?id=${elementoAEliminar}`;
                    } else if (tipoElemento === 'servicio') {
                        window.location.href = `eliminar_servicio.php?id=${elementoAEliminar}`;
                    }
                }
            });
            
            cancelarEliminarBtn.addEventListener('click', function() {
                confirmarEliminarModal.style.display = 'none';
                elementoAEliminar = null;
                tipoElemento = null;
            });
            
            // Finalizar Reserva
            const finalizarReservaBtns = document.querySelectorAll('.finalizar-reserva-btn');
            const finalizarReservaModal = document.getElementById('finalizarReservaModal');
            let reservaAFinalizar = null;
            
            finalizarReservaBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const idReserva = this.getAttribute('data-id');
                    reservaAFinalizar = idReserva;
                    finalizarReservaModal.style.display = 'flex';
                });
            });
            
            // Confirmar Finalizar Reserva
            const confirmarFinalizarBtn = document.getElementById('confirmarFinalizarBtn');
            const cancelarFinalizarBtn = document.getElementById('cancelarFinalizarBtn');
            
            confirmarFinalizarBtn.addEventListener('click', function() {
                if (reservaAFinalizar) {
                    // Mostrar notificación de que se está procesando
                    const notificacion = document.createElement('div');
                    notificacion.className = 'notification success';
                    notificacion.innerHTML = '<i class="fas fa-spinner spinner"></i> Procesando...';
                    document.querySelector('.content').prepend(notificacion);
                    
                    // Simular un retraso de 2 segundos
                    setTimeout(() => {
                        window.location.href = `finalizar_reserva.php?id=${reservaAFinalizar}`;
                    }, 2000);
                }
            });
            
            cancelarFinalizarBtn.addEventListener('click', function() {
                finalizarReservaModal.style.display = 'none';
                reservaAFinalizar = null;
            });
            
            // Editar Configuración de Pago QR
            const editarConfiguracionBtn = document.getElementById('editarConfiguracionBtn');
            const editarConfiguracionModal = document.getElementById('editarConfiguracionModal');
            
            editarConfiguracionBtn.addEventListener('click', function() {
                editarConfiguracionModal.style.display = 'flex';
            });
            
            // Mostrar nombre del archivo QR seleccionado y vista previa
            const qrInput = document.getElementById('editarQRPago');
            const qrFileName = document.getElementById('qrFileName');
            const qrPreview = document.getElementById('qrPreview');
            
            if (qrInput && qrFileName && qrPreview) {
                qrInput.addEventListener('change', function(e) {
                    if (this.files.length > 0) {
                        qrFileName.textContent = this.files[0].name;
                        
                        // Mostrar vista previa de la imagen
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            qrPreview.innerHTML = `<img src="${event.target.result}" alt="Vista previa del QR">`;
                        };
                        reader.readAsDataURL(this.files[0]);
                    } else {
                        qrFileName.textContent = '';
                        qrPreview.innerHTML = '';
                    }
                });
            }
            
            // Manejar el envío del formulario de configuración
            const editarConfiguracionForm = document.getElementById('editarConfiguracionForm');
            const guardarConfiguracionBtn = document.getElementById('guardarConfiguracionBtn');
            
            if (editarConfiguracionForm && guardarConfiguracionBtn) {
                editarConfiguracionForm.addEventListener('submit', function(e) {
                    // Deshabilitar el botón para evitar envíos múltiples
                    guardarConfiguracionBtn.disabled = true;
                    guardarConfiguracionBtn.innerHTML = '<span class="spinner"></span> Guardando...';
                });
            }
            
            // Buscar Cliente
            const buscarClienteInput = document.getElementById('buscarCliente');
            const buscarClienteBtn = document.getElementById('buscarClienteBtn');
            const tablaClientes = document.getElementById('tablaClientes');
            
            buscarClienteBtn.addEventListener('click', function() {
                const termino = buscarClienteInput.value.trim();
                
                if (termino) {
                    fetch(`buscar_clientes.php?termino=${encodeURIComponent(termino)}`)
                        .then(response => response.json())
                        .then(data => {
                            tablaClientes.innerHTML = '';
                            
                            if (data.length > 0) {
                                data.forEach(cliente => {
                                    const row = document.createElement('tr');
                                    row.innerHTML = `
                                        <td>${cliente.id_cliente}</td>
                                        <td>${cliente.nombre}</td>
                                        <td>${cliente.ci}</td>
                                        <td>${cliente.telefono}</td>
                                        <td>${cliente.email}</td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn btn-sm editar-cliente-btn" data-id="${cliente.id_cliente}">Editar</button>
                                                <button class="btn btn-sm btn-danger eliminar-cliente-btn" data-id="${cliente.id_cliente}">Eliminar</button>
                                            </div>
                                        </td>
                                    `;
                                    tablaClientes.appendChild(row);
                                });
                                
                                // Volver a asignar eventos a los botones
                                asignarEventosClientes();
                            } else {
                                tablaClientes.innerHTML = '<tr><td colspan="6">No se encontraron resultados</td></tr>';
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error al buscar clientes');
                        });
                } else {
                    // Recargar la página para mostrar todos los clientes
                    location.reload();
                }
            });
            
            // Función para asignar eventos a los botones de cliente
            function asignarEventosClientes() {
                const editarBtns = document.querySelectorAll('.editar-cliente-btn');
                const eliminarBtns = document.querySelectorAll('.eliminar-cliente-btn');
                
                editarBtns.forEach(btn => {
                    btn.addEventListener('click', function() {
                        const idCliente = this.getAttribute('data-id');
                        
                        // Obtener datos del cliente
                        fetch(`obtener_cliente.php?id=${idCliente}`)
                            .then(response => response.json())
                            .then(data => {
                                document.getElementById('editarIdCliente').value = data.id_cliente;
                                document.getElementById('editarNombre').value = data.nombre;
                                document.getElementById('editarCI').value = data.ci;
                                document.getElementById('editarTelefono').value = data.telefono;
                                document.getElementById('editarEmail').value = data.email;
                                document.getElementById('editarDireccion').value = data.direccion;
                                
                                editarClienteModal.style.display = 'flex';
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('Error al obtener los datos del cliente');
                            });
                    });
                });
                
                eliminarBtns.forEach(btn => {
                    btn.addEventListener('click', function() {
                        const idCliente = this.getAttribute('data-id');
                        elementoAEliminar = idCliente;
                        tipoElemento = 'cliente';
                        confirmarEliminarModal.style.display = 'flex';
                    });
                });
            }
        });
    </script>
</body>
</html>