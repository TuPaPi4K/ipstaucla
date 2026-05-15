<?php
require_once __DIR__ . '/../config/db.php';

$tipo = isset($_GET['tipo']) ? intval($_GET['tipo']) : 0;

try {
    switch ($tipo) {
        // ==========================================
        // REPORTES OPERACIONALES
        // ==========================================
        case 1: // R1: Citas Programadas
            $stmt = $pdo->query("
                SELECT 
                    c.fecha_cita, 
                    c.hora_cita, 
                    c.motivo, 
                    p.nombre AS paciente_nombre, 
                    p.apellido AS paciente_apellido, 
                    p.cedula AS paciente_cedula, 
                    o.nombre AS odontologo_nombre 
                FROM Cita c 
                INNER JOIN Paciente p ON c.idPaciente = p.idPaciente 
                INNER JOIN Odontologo o ON c.idOdontologo = o.idOdontologo 
                WHERE c.estado = 1 
                ORDER BY c.fecha_cita DESC, c.hora_cita DESC
            ");
            echo json_encode(["titulo" => "Reporte Operacional: Listado de Citas Programadas", "data" => $stmt->fetchAll()]);
            break;

        case 2: // R2: Catálogo de Servicios y Precios
            $stmt = $pdo->query("
                SELECT codigo, nombre, descripcion, precio 
                FROM Tratamiento 
                WHERE estado = 1 
                ORDER BY nombre ASC
            ");
            echo json_encode(["titulo" => "Reporte Operacional: Catálogo Activo de Tratamientos y Precios", "data" => $stmt->fetchAll()]);
            break;

        case 3: // R3: Directorio Activo de Pacientes
            $stmt = $pdo->query("
                SELECT cedula, nombre, apellido, fecha_nac, telefono, tipo_paciente 
                FROM Paciente 
                WHERE estado = 1 
                ORDER BY nombre ASC, apellido ASC
            ");
            echo json_encode(["titulo" => "Reporte Operacional: Directorio Activo de Pacientes Registrados", "data" => $stmt->fetchAll()]);
            break;

        // ==========================================
        // REPORTES DE SUPERVISIÓN
        // ==========================================
        case 4: // R4: Carga de Citas por Odontólogo
            $stmt = $pdo->query("
                SELECT 
                    o.nombre, 
                    o.especialidad, 
                    SUM(CASE WHEN c.estado = 1 THEN 1 ELSE 0 END) AS citas_activas,
                    SUM(CASE WHEN c.estado = 0 THEN 1 ELSE 0 END) AS citas_canceladas,
                    COUNT(c.idCita) AS total_citas
                FROM Odontologo o
                LEFT JOIN Cita c ON o.idOdontologo = c.idOdontologo
                GROUP BY o.idOdontologo, o.nombre, o.especialidad
                ORDER BY total_citas DESC
            ");
            echo json_encode(["titulo" => "Reporte de Supervisión: Carga y Estado de Citas por Odontólogo", "data" => $stmt->fetchAll()]);
            break;

        case 5: // R5: Presupuestos Emitidos por Paciente
            $stmt = $pdo->query("
                SELECT 
                    p.idPresupuesto, 
                    p.fecha_pre, 
                    pac.nombre AS paciente_nombre, 
                    pac.apellido AS paciente_apellido, 
                    pac.cedula AS paciente_cedula,
                    COUNT(dp.idTratamiento) AS cantidad_tratamientos,
                    COALESCE(SUM(dp.cantidad * dp.precio_pre), 0) AS monto_total
                FROM Presupuesto p
                INNER JOIN Paciente pac ON p.idPaciente = pac.idPaciente
                LEFT JOIN Detalle_Presupuesto dp ON p.idPresupuesto = dp.idPresupuesto
                WHERE p.estado = 1
                GROUP BY p.idPresupuesto, p.fecha_pre, pac.nombre, pac.apellido, pac.cedula
                ORDER BY p.idPresupuesto DESC
            ");
            echo json_encode(["titulo" => "Reporte de Supervisión: Presupuestos Emitidos y Subtotales por Paciente", "data" => $stmt->fetchAll()]);
            break;

        case 6: // R6: Alertas Clínicas en Historias Médicas
            $stmt = $pdo->query("
                SELECT 
                    p.cedula, 
                    p.nombre, 
                    p.apellido, 
                    h.alergia, 
                    h.observacion
                FROM Historia_Medica h
                INNER JOIN Paciente p ON h.idPaciente = p.idPaciente
                WHERE h.alergia IS NOT NULL AND h.alergia != ''
                ORDER BY p.nombre ASC
            ");
            echo json_encode(["titulo" => "Reporte de Supervisión: Alertas Críticas de Alergias en Pacientes", "data" => $stmt->fetchAll()]);
            break;

        // ==========================================
        // REPORTES GERENCIALES
        // ==========================================
        case 7: // R7: Ingresos Totales Proyectados por Presupuestos
            $stmt = $pdo->query("
                SELECT 
                    COUNT(DISTINCT p.idPresupuesto) AS total_presupuestos_emitidos,
                    COALESCE(SUM(dp.cantidad * dp.precio_pre), 0) AS ingresos_proyectados_totales
                FROM Presupuesto p
                INNER JOIN Detalle_Presupuesto dp ON p.idPresupuesto = dp.idPresupuesto
                WHERE p.estado = 1
            ");
            echo json_encode(["titulo" => "Reporte Gerencial: Ingresos Totales Proyectados por Presupuestos", "data" => $stmt->fetchAll()]);
            break;

        case 8: // R8: Tratamientos Más Demandados / Cotizados
            $stmt = $pdo->query("
                SELECT 
                    t.codigo, 
                    t.nombre, 
                    SUM(dp.cantidad) AS total_solicitado,
                    SUM(dp.cantidad * dp.precio_pre) AS monto_acumulado
                FROM Detalle_Presupuesto dp
                INNER JOIN Tratamiento t ON dp.idTratamiento = t.idTratamiento
                INNER JOIN Presupuesto p ON dp.idPresupuesto = p.idPresupuesto
                WHERE p.estado = 1
                GROUP BY t.idTratamiento, t.codigo, t.nombre
                ORDER BY total_solicitado DESC
            ");
            echo json_encode(["titulo" => "Reporte Gerencial: Ranking de Tratamientos Más Demandados", "data" => $stmt->fetchAll()]);
            break;

        case 9: // R9: Distribución de Pacientes por Tipo
            $stmt = $pdo->query("
                SELECT 
                    tipo_paciente, 
                    COUNT(idPaciente) AS cantidad,
                    ROUND((COUNT(idPaciente) / (SELECT COUNT(*) FROM Paciente WHERE estado = 1)) * 100, 2) AS porcentaje
                FROM Paciente
                WHERE estado = 1
                GROUP BY tipo_paciente
            ");
            echo json_encode(["titulo" => "Reporte Gerencial: Distribución de Pacientes por Tipo de Afiliación", "data" => $stmt->fetchAll()]);
            break;

        default:
            http_response_code(400);
            echo json_encode(["error" => "Tipo de reporte inválido. Debe ser del 1 al 9."]);
            break;
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error al generar reporte: " . $e->getMessage()]);
}
?>
