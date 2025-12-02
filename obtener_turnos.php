<?php
session_start();
include 'conexion.php';

if (!isset($_GET['id_servicio']) || !isset($_GET['fecha'])) {
    echo json_encode(['success' => false, 'message' => 'Parámetros incompletos']);
    exit;
}

 $id_servicio = $_GET['id_servicio'];
 $fecha = $_GET['fecha'];

 $conexion = new Conexion();
 $pdo = $conexion->getConexion();

try {
    // Obtener día de la semana de la fecha seleccionada
    $dia_semana = date('l', strtotime($fecha));
    
    // Traducir a español para comparar con la base de datos
    $dias = [
        'Monday' => 'lunes',
        'Tuesday' => 'martes',
        'Wednesday' => 'miércoles',
        'Thursday' => 'jueves',
        'Friday' => 'viernes',
        'Saturday' => 'sábado',
        'Sunday' => 'domingo'
    ];
    
    $dia_semana_es = $dias[$dia_semana] ?? $dia_semana;
    
    // Obtener TODOS los turnos para el día de la semana seleccionado
    $stmt = $pdo->prepare("
        SELECT 
            t.id_turno, 
            t.hora_inicio, 
            t.hora_fin, 
            t.capacidad_maxima,
            t.dia_semana,
            (SELECT COUNT(*) FROM reservas r 
             WHERE r.id_turno = t.id_turno 
             AND r.fecha_reserva = ? 
             AND r.estado != 'cancelada') as reservas_realizadas,
            (t.capacidad_maxima - (SELECT COUNT(*) FROM reservas r 
                                  WHERE r.id_turno = t.id_turno 
                                  AND r.fecha_reserva = ? 
                                  AND r.estado != 'cancelada')) as cupos_disponibles
        FROM 
            turnos t
        WHERE 
            t.dia_semana = ?
        ORDER BY 
            t.hora_inicio
    ");
    $stmt->execute([$fecha, $fecha, $dia_semana_es]);
    $turnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Formatear la hora
    foreach ($turnos as &$turno) {
        $turno['hora_inicio'] = date('H:i', strtotime($turno['hora_inicio']));
        $turno['hora_fin'] = date('H:i', strtotime($turno['hora_fin']));
    }

    echo json_encode(['success' => true, 'turnos' => $turnos]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener turnos: ' . $e->getMessage()]);
}
?>