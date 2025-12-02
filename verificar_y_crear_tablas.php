<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'conexion.php';

 $conexion = new Conexion();
 $pdo = $conexion->getConexion();

echo "<h1>Verificación y Creación de Tablas</h1>";

try {
    // Verificar si la base de datos existe
    $stmt = $pdo->query("SELECT DATABASE()");
    $db_name = $stmt->fetchColumn();
    echo "<p>Base de datos actual: <strong>" . $db_name . "</strong></p>";
    
    // Lista de tablas necesarias
    $tablas_necesarias = [
        'roles',
        'usuarios',
        'lavadero_clientes',
        'servicios',
        'turnos',
        'reservas',
        'pagos',
        'reporte_ingresos',
        'reporte_reservas',
        'tipos_ingreso'
    ];
    
    // Verificar tablas existentes
    $stmt = $pdo->query("SHOW TABLES");
    $tablas_existentes = [];
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $tablas_existentes[] = $row[0];
    }
    
    echo "<h2>Tablas existentes:</h2>";
    echo "<ul>";
    foreach ($tablas_existentes as $tabla) {
        echo "<li>" . $tabla . "</li>";
    }
    echo "</ul>";
    
    echo "<h2>Tablas faltantes:</h2>";
    $tablas_faltantes = array_diff($tablas_necesarias, $tablas_existentes);
    
    if (empty($tablas_faltantes)) {
        echo "<p>Todas las tablas necesarias existen.</p>";
    } else {
        echo "<ul>";
        foreach ($tablas_faltantes as $tabla) {
            echo "<li style='color: red;'>" . $tabla . "</li>";
        }
        echo "</ul>";
        
        echo "<p>Se crearán las tablas faltantes...</p>";
        
        // Crear tabla de roles si no existe
        if (in_array('roles', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE roles (
                id_rol INT AUTO_INCREMENT PRIMARY KEY,
                nombre_rol VARCHAR(50) NOT NULL UNIQUE,
                descripcion VARCHAR(100),
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB");
            
            // Insertar roles básicos
            $pdo->exec("INSERT IGNORE INTO roles (nombre_rol, descripcion) VALUES 
                ('cliente', 'Usuario que solicita servicios de lavado'),
                ('dueno', 'Propietario del lavadero con acceso a reportes'),
                ('administrador', 'Gestiona clientes, servicios y reservas')");
            
            echo "<p>Tabla 'roles' creada correctamente.</p>";
        }
        
        // Crear tabla de usuarios si no existe
        if (in_array('usuarios', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE usuarios (
                id_usuario INT AUTO_INCREMENT PRIMARY KEY,
                ci VARCHAR(20) NOT NULL UNIQUE,
                contrasena VARCHAR(255),
                id_rol INT NOT NULL,
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                ultimo_acceso TIMESTAMP NULL,
                estado ENUM('activo', 'inactivo') DEFAULT 'activo',
                FOREIGN KEY (id_rol) REFERENCES roles(id_rol) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB");
            
            echo "<p>Tabla 'usuarios' creada correctamente.</p>";
        }
        
        // Crear tabla de clientes si no existe
        if (in_array('lavadero_clientes', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE lavadero_clientes (
                id_cliente INT AUTO_INCREMENT PRIMARY KEY,
                ci VARCHAR(20) NOT NULL UNIQUE,
                nombre VARCHAR(100) NOT NULL,
                direccion VARCHAR(255),
                telefono VARCHAR(20),
                email VARCHAR(100) UNIQUE,
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                id_usuario INT UNIQUE,
                FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB");
            
            echo "<p>Tabla 'lavadero_clientes' creada correctamente.</p>";
        }
        
        // Crear tabla de servicios si no existe
        if (in_array('servicios', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE servicios (
                id_servicio INT AUTO_INCREMENT PRIMARY KEY,
                nombre_servicio VARCHAR(100) NOT NULL UNIQUE,
                descripcion TEXT,
                precio DECIMAL(10,2) NOT NULL,
                duracion_estimada INT NOT NULL,
                estado ENUM('activo', 'inactivo') DEFAULT 'activo',
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB");
            
            echo "<p>Tabla 'servicios' creada correctamente.</p>";
        }
        
        // Crear tabla de turnos si no existe
        if (in_array('turnos', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE turnos (
                id_turno INT AUTO_INCREMENT PRIMARY KEY,
                hora_inicio TIME NOT NULL,
                hora_fin TIME NOT NULL,
                capacidad_maxima INT NOT NULL DEFAULT 1,
                dia_semana ENUM('lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'),
                UNIQUE KEY (hora_inicio, hora_fin, dia_semana)
            ) ENGINE=InnoDB");
            
            echo "<p>Tabla 'turnos' creada correctamente.</p>";
        }
        
        // Crear tabla de reservas si no existe
        if (in_array('reservas', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE reservas (
                id_reserva INT AUTO_INCREMENT PRIMARY KEY,
                id_cliente INT NOT NULL,
                id_servicio INT NOT NULL,
                id_turno INT NOT NULL,
                fecha_reserva DATE NOT NULL,
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                estado ENUM('pendiente', 'confirmada', 'en_progreso', 'completada', 'cancelada') DEFAULT 'pendiente',
                notas TEXT,
                FOREIGN KEY (id_cliente) REFERENCES lavadero_clientes(id_cliente) ON DELETE RESTRICT ON UPDATE CASCADE,
                FOREIGN KEY (id_servicio) REFERENCES servicios(id_servicio) ON DELETE RESTRICT ON UPDATE CASCADE,
                FOREIGN KEY (id_turno) REFERENCES turnos(id_turno) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB");
            
            echo "<p>Tabla 'reservas' creada correctamente.</p>";
        }
        
        // Crear tabla de pagos si no existe
        if (in_array('pagos', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE pagos (
                id_pago INT AUTO_INCREMENT PRIMARY KEY,
                id_reserva INT NOT NULL,
                monto DECIMAL(10,2) NOT NULL,
                fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                metodo_pago ENUM('efectivo', 'tarjeta_credito', 'tarjeta_debito', 'transferencia') NOT NULL,
                referencia VARCHAR(100),
                estado ENUM('pendiente', 'completado', 'fallido', 'reembolsado') DEFAULT 'pendiente',
                FOREIGN KEY (id_reserva) REFERENCES reservas(id_reserva) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB");
            
            echo "<p>Tabla 'pagos' creada correctamente.</p>";
        }
        
        // Crear tabla de reporte_ingresos si no existe
        if (in_array('reporte_ingresos', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE reporte_ingresos (
                id_reporte INT AUTO_INCREMENT PRIMARY KEY,
                fecha_generacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                periodo_inicio DATE NOT NULL,
                periodo_fin DATE NOT NULL,
                total_ingresos DECIMAL(12,2) NOT NULL,
                total_reservas INT NOT NULL,
                ci_generador VARCHAR(20) NOT NULL,
                FOREIGN KEY (ci_generador) REFERENCES usuarios(ci) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB");
            
            echo "<p>Tabla 'reporte_ingresos' creada correctamente.</p>";
        }
        
        // Crear tabla de reporte_reservas si no existe
        if (in_array('reporte_reservas', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE reporte_reservas (
                id_reporte INT AUTO_INCREMENT PRIMARY KEY,
                fecha_generacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                periodo_inicio DATE NOT NULL,
                periodo_fin DATE NOT NULL,
                total_reservas INT NOT NULL,
                reservas_completadas INT NOT NULL,
                reservas_canceladas INT NOT NULL,
                ci_generador VARCHAR(20) NOT NULL,
                FOREIGN KEY (ci_generador) REFERENCES usuarios(ci) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB");
            
            echo "<p>Tabla 'reporte_reservas' creada correctamente.</p>";
        }
        
        // Crear tabla de tipos_ingreso si no existe
        if (in_array('tipos_ingreso', $tablas_faltantes)) {
            $pdo->exec("CREATE TABLE tipos_ingreso (
                id_tipo_ingreso INT AUTO_INCREMENT PRIMARY KEY,
                nombre_tipo VARCHAR(50) NOT NULL UNIQUE,
                descripcion VARCHAR(100),
                activo BOOLEAN DEFAULT TRUE
            ) ENGINE=InnoDB");
            
            // Insertar tipos de ingreso básicos
            $pdo->exec("INSERT IGNORE INTO tipos_ingreso (nombre_tipo, descripcion) VALUES 
                ('servicio_lavado', 'Ingresos por servicios de lavado'),
                ('productos_adicionales', 'Ingresos por productos adicionales'),
                ('multas', 'Ingresos por multas o cargos adicionales')");
            
            echo "<p>Tabla 'tipos_ingreso' creada correctamente.</p>";
        }
        
        echo "<h2>Procedimientos almacenados</h2>";
        
        // Crear procedimiento autenticar_cliente si no existe
        $pdo->exec("DROP PROCEDURE IF EXISTS autenticar_cliente");
        $pdo->exec("CREATE PROCEDURE autenticar_cliente(
            IN p_ci VARCHAR(20)
        )
        BEGIN
            DECLARE v_id_cliente INT;
            DECLARE v_nombre VARCHAR(100);
            
            -- Verificar si el CI existe como cliente
            SELECT c.id_cliente, c.nombre 
            INTO v_id_cliente, v_nombre
            FROM lavadero_clientes c
            JOIN usuarios u ON c.id_usuario = u.id_usuario
            WHERE c.ci = p_ci AND u.estado = 'activo';
            
            IF v_id_cliente IS NOT NULL THEN
                -- Actualizar último acceso
                UPDATE usuarios 
                SET ultimo_acceso = CURRENT_TIMESTAMP 
                WHERE ci = p_ci;
                
                -- Devolver información del cliente
                SELECT v_id_cliente AS id_cliente, v_nombre AS nombre, 'cliente' AS rol;
            ELSE
                SELECT NULL AS id_cliente, NULL AS nombre, 'no_encontrado' AS rol;
            END IF;
        END");
        
        echo "<p>Procedimiento 'autenticar_cliente' creado correctamente.</p>";
        
        // Crear procedimiento autenticar_usuario_con_contrasena si no existe
        $pdo->exec("DROP PROCEDURE IF EXISTS autenticar_usuario_con_contrasena");
        $pdo->exec("CREATE PROCEDURE autenticar_usuario_con_contrasena(
            IN p_ci VARCHAR(20),
            IN p_contrasena VARCHAR(255)
        )
        BEGIN
            DECLARE v_id_usuario INT;
            DECLARE v_rol VARCHAR(50);
            
            -- Verificar CI y contraseña
            SELECT u.id_usuario, r.nombre_rol
            INTO v_id_usuario, v_rol
            FROM usuarios u
            JOIN roles r ON u.id_rol = r.id_rol
            WHERE u.ci = p_ci 
            AND u.contrasena = SHA2(p_contrasena, 256)
            AND u.estado = 'activo'
            AND r.nombre_rol IN ('dueno', 'administrador');
            
            IF v_id_usuario IS NOT NULL THEN
                -- Actualizar último acceso
                UPDATE usuarios 
                SET ultimo_acceso = CURRENT_TIMESTAMP 
                WHERE id_usuario = v_id_usuario;
                
                -- Devolver información del usuario
                SELECT v_id_usuario AS id_usuario, v_rol AS rol;
            ELSE
                SELECT NULL AS id_usuario, NULL AS rol;
            END IF;
        END");
        
        echo "<p>Procedimiento 'autenticar_usuario_con_contrasena' creado correctamente.</p>";
        
        // Crear procedimiento cancelar_reserva si no existe
        $pdo->exec("DROP PROCEDURE IF EXISTS cancelar_reserva");
        $pdo->exec("CREATE PROCEDURE cancelar_reserva(
            IN p_id_reserva INT,
            IN p_ci_cliente VARCHAR(20)
        )
        BEGIN
            DECLARE v_id_cliente INT;
            
            -- Verificar que la reserva pertenece al cliente
            SELECT id_cliente INTO v_id_cliente 
            FROM reservas 
            WHERE id_reserva = p_id_reserva;
            
            IF v_id_cliente IS NULL THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reserva no encontrada';
            ELSEIF NOT EXISTS (
                SELECT 1 FROM lavadero_clientes 
                WHERE id_cliente = v_id_cliente AND ci = p_ci_cliente
            ) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No tiene permiso para cancelar esta reserva';
            ELSE
                -- Actualizar estado de la reserva
                UPDATE reservas 
                SET estado = 'cancelada' 
                WHERE id_reserva = p_id_reserva;
                
                -- Actualizar estado del pago si existe
                UPDATE pagos 
                SET estado = 'reembolsado' 
                WHERE id_reserva = p_id_reserva;
            END IF;
        END");
        
        echo "<p>Procedimiento 'cancelar_reserva' creado correctamente.</p>";
        
        // Crear procedimiento generar_reporte_ingresos si no existe
        $pdo->exec("DROP PROCEDURE IF EXISTS generar_reporte_ingresos");
        $pdo->exec("CREATE PROCEDURE generar_reporte_ingresos(
            IN p_fecha_inicio DATE,
            IN p_fecha_fin DATE,
            IN p_ci_usuario VARCHAR(20)
        )
        BEGIN
            DECLARE v_total_ingresos DECIMAL(12,2);
            DECLARE v_total_reservas INT;
            
            -- Calcular totales
            SELECT 
                SUM(p.monto), 
                COUNT(DISTINCT p.id_reserva)
            INTO 
                v_total_ingresos, 
                v_total_reservas
            FROM 
                pagos p
            JOIN 
                reservas r ON p.id_reserva = r.id_reserva
            WHERE 
                p.fecha_pago BETWEEN p_fecha_inicio AND p_fecha_fin
                AND p.estado = 'completado';
            
            -- Insertar reporte
            INSERT INTO reporte_ingresos (
                periodo_inicio, 
                periodo_fin, 
                total_ingresos, 
                total_reservas, 
                ci_generador
            ) VALUES (
                p_fecha_inicio, 
                p_fecha_fin, 
                COALESCE(v_total_ingresos, 0), 
                COALESCE(v_total_reservas, 0), 
                p_ci_usuario
            );
        END");
        
        echo "<p>Procedimiento 'generar_reporte_ingresos' creado correctamente.</p>";
        
        // Crear procedimiento generar_reporte_reservas si no existe
        $pdo->exec("DROP PROCEDURE IF EXISTS generar_reporte_reservas");
        $pdo->exec("CREATE PROCEDURE generar_reporte_reservas(
            IN p_fecha_inicio DATE,
            IN p_fecha_fin DATE,
            IN p_ci_usuario VARCHAR(20)
        )
        BEGIN
            DECLARE v_total_reservas INT;
            DECLARE v_reservas_completadas INT;
            DECLARE v_reservas_canceladas INT;
            
            -- Calcular estadísticas
            SELECT 
                COUNT(r.id_reserva),
                SUM(CASE WHEN r.estado = 'completada' THEN 1 ELSE 0 END),
                SUM(CASE WHEN r.estado = 'cancelada' THEN 1 ELSE 0 END)
            INTO 
                v_total_reservas, 
                v_reservas_completadas, 
                v_reservas_canceladas
            FROM 
                reservas r
            WHERE 
                r.fecha_reserva BETWEEN p_fecha_inicio AND p_fecha_fin;
            
            -- Insertar reporte
            INSERT INTO reporte_reservas (
                periodo_inicio, 
                periodo_fin, 
                total_reservas, 
                reservas_completadas, 
                reservas_canceladas, 
                ci_generador
            ) VALUES (
                p_fecha_inicio, 
                p_fecha_fin, 
                COALESCE(v_total_reservas, 0), 
                COALESCE(v_reservas_completadas, 0), 
                COALESCE(v_reservas_canceladas, 0), 
                p_ci_usuario
            );
        END");
        
        echo "<p>Procedimiento 'generar_reporte_reservas' creado correctamente.</p>";
        
        // Crear vista horarios_disponibles si no existe
        $pdo->exec("DROP VIEW IF EXISTS horarios_disponibles");
        $pdo->exec("CREATE VIEW horarios_disponibles AS
        SELECT 
            t.id_turno,
            t.hora_inicio,
            t.hora_fin,
            t.dia_semana,
            t.capacidad_maxima,
            COUNT(r.id_reserva) AS reservas_actuales,
            (t.capacidad_maxima - COUNT(r.id_reserva)) AS cupos_disponibles
        FROM 
            turnos t
        LEFT JOIN 
            reservas r ON t.id_turno = r.id_turno 
            AND r.fecha_reserva = CURDATE()
            AND r.estado IN ('pendiente', 'confirmada', 'en_progreso')
        GROUP BY 
            t.id_turno, t.hora_inicio, t.hora_fin, t.dia_semana, t.capacidad_maxima
        HAVING 
            cupos_disponibles > 0");
        
        echo "<p>Vista 'horarios_disponibles' creada correctamente.</p>";
        
        // Crear vista historial_reservas_cliente si no existe
        $pdo->exec("DROP VIEW IF EXISTS historial_reservas_cliente");
        $pdo->exec("CREATE VIEW historial_reservas_cliente AS
        SELECT 
            r.id_reserva,
            r.fecha_reserva,
            r.estado,
            s.nombre_servicio,
            s.precio,
            t.hora_inicio,
            t.hora_fin,
            p.estado AS estado_pago,
            p.fecha_pago,
            c.nombre AS nombre_cliente,
            c.ci AS ci_cliente
        FROM 
            reservas r
        JOIN 
            lavadero_clientes c ON r.id_cliente = c.id_cliente
        JOIN 
            servicios s ON r.id_servicio = s.id_servicio
        JOIN 
            turnos t ON r.id_turno = t.id_turno
        LEFT JOIN 
            pagos p ON r.id_reserva = p.id_reserva");
        
        echo "<p>Vista 'historial_reservas_cliente' creada correctamente.</p>";
        
        echo "<h2>Insertar datos de ejemplo</h2>";
        
        // Insertar servicios de ejemplo si no existen
        $stmt = $pdo->query("SELECT COUNT(*) FROM servicios");
        if ($stmt->fetchColumn() == 0) {
            $pdo->exec("INSERT INTO servicios (nombre_servicio, descripcion, precio, duracion_estimada) VALUES
                ('Lavado Completo', 'Lavado completo del vehículo, interior y exterior', 35, 30),
                ('Lavado de Chapa', 'Lavado solo de la chapa exterior del vehículo', 20, 15),
                ('Lavado Completo Taxi Mediano', 'Lavado completo para taxis medianos', 40, 35),
                ('Lavado de Chapa Taxi Mediano', 'Lavado de chapa para taxis medianos', 25, 20),
                ('Lavado Completo Hilux/Vagoneta', 'Lavado completo para camionetas y vagonetas', 55, 45),
                ('Lavado de Chapa Hilux/Vagoneta', 'Lavado de chapa para camionetas y vagonetas', 30, 25)");
            
            echo "<p>Servicios de ejemplo insertados correctamente.</p>";
        }
        
        // Insertar turnos de ejemplo si no existen
        $stmt = $pdo->query("SELECT COUNT(*) FROM turnos");
        if ($stmt->fetchColumn() == 0) {
            $pdo->exec("INSERT INTO turnos (hora_inicio, hora_fin, capacidad_maxima, dia_semana) VALUES
                ('08:00:00', '09:00:00', 3, 'lunes'),
                ('09:00:00', '10:00:00', 3, 'lunes'),
                ('10:00:00', '11:00:00', 3, 'lunes'),
                ('11:00:00', '12:00:00', 3, 'lunes'),
                ('14:00:00', '15:00:00', 3, 'lunes'),
                ('15:00:00', '16:00:00', 3, 'lunes'),
                ('16:00:00', '17:00:00', 3, 'lunes'),
                ('08:00:00', '09:00:00', 3, 'martes'),
                ('09:00:00', '10:00:00', 3, 'martes'),
                ('10:00:00', '11:00:00', 3, 'martes'),
                ('11:00:00', '12:00:00', 3, 'martes'),
                ('14:00:00', '15:00:00', 3, 'martes'),
                ('15:00:00', '16:00:00', 3, 'martes'),
                ('16:00:00', '17:00:00', 3, 'martes'),
                ('08:00:00', '09:00:00', 3, 'miércoles'),
                ('09:00:00', '10:00:00', 3, 'miércoles'),
                ('10:00:00', '11:00:00', 3, 'miércoles'),
                ('11:00:00', '12:00:00', 3, 'miércoles'),
                ('14:00:00', '15:00:00', 3, 'miércoles'),
                ('15:00:00', '16:00:00', 3, 'miércoles'),
                ('16:00:00', '17:00:00', 3, 'miércoles'),
                ('08:00:00', '09:00:00', 3, 'jueves'),
                ('09:00:00', '10:00:00', 3, 'jueves'),
                ('10:00:00', '11:00:00', 3, 'jueves'),
                ('11:00:00', '12:00:00', 3, 'jueves'),
                ('14:00:00', '15:00:00', 3, 'jueves'),
                ('15:00:00', '16:00:00', 3, 'jueves'),
                ('16:00:00', '17:00:00', 3, 'jueves'),
                ('08:00:00', '09:00:00', 3, 'viernes'),
                ('09:00:00', '10:00:00', 3, 'viernes'),
                ('10:00:00', '11:00:00', 3, 'viernes'),
                ('11:00:00', '12:00:00', 3, 'viernes'),
                ('14:00:00', '15:00:00', 3, 'viernes'),
                ('15:00:00', '16:00:00', 3, 'viernes'),
                ('16:00:00', '17:00:00', 3, 'viernes'),
                ('08:00:00', '09:00:00', 3, 'sábado'),
                ('09:00:00', '10:00:00', 3, 'sábado'),
                ('10:00:00', '11:00:00', 3, 'sábado'),
                ('11:00:00', '12:00:00', 3, 'sábado'),
                ('14:00:00', '15:00:00', 3, 'sábado'),
                ('15:00:00', '16:00:00', 3, 'sábado'),
                ('16:00:00', '17:00:00', 3, 'sábado'),
                ('08:00:00', '09:00:00', 2, 'domingo'),
                ('09:00:00', '10:00:00', 2, 'domingo'),
                ('10:00:00', '11:00:00', 2, 'domingo'),
                ('11:00:00', '12:00:00', 2, 'domingo'),
                ('14:00:00', '15:00:00', 2, 'domingo'),
                ('15:00:00', '16:00:00', 2, 'domingo'),
                ('16:00:00', '17:00:00', 2, 'domingo')");
            
            echo "<p>Turnos de ejemplo insertados correctamente.</p>";
        }
        
        echo "<h2>¡Todo se ha creado correctamente!</h2>";
        echo "<p><a href='index.php'>Ir al inicio</a></p>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error de conexión: " . $e->getMessage() . "</p>";
}
?>