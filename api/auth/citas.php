<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    switch ($method) {
        case 'GET':
            $query = "
                SELECT 
                    c.*, 
                    c.idCita as id_cita,
                    o.nombre as odontologo_nombre,
                    o.especialidad as odontologo_especialidad,
                    p.nombre as paciente_nombre,
                    p.apellido as paciente_apellido,
                    p.cedula as paciente_cedula
                FROM Cita c
                INNER JOIN Odontologo o ON c.idOdontologo = o.idOdontologo
                INNER JOIN Paciente p ON c.idPaciente = p.idPaciente
                WHERE c.estado = 1
                ORDER BY c.fecha_cita DESC, c.hora_cita DESC
            ";
            $stmt = $pdo->query($query);
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $stmt = $pdo->prepare("INSERT INTO Cita (fecha_cita, hora_cita, motivo, idOdontologo, idPaciente, estado) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $data['fecha_cita'] ?? null, 
                $data['hora_cita'] ?? '', 
                $data['motivo'] ?? '', 
                intval($data['id_odontologo'] ?? 0),
                intval($data['id_paciente'] ?? 0)
            ]);
            
            $newId = $pdo->lastInsertId();
            $sel = $pdo->prepare("
                SELECT 
                    c.*, 
                    c.idCita as id_cita,
                    o.nombre as odontologo_nombre,
                    p.nombre as paciente_nombre,
                    p.apellido as paciente_apellido
                FROM Cita c
                INNER JOIN Odontologo o ON c.idOdontologo = o.idOdontologo
                INNER JOIN Paciente p ON c.idPaciente = p.idPaciente
                WHERE c.idCita = ?
            ");
            $sel->execute([$newId]);
            echo json_encode($sel->fetch());
            break;
            
        case 'PUT':
            if (!$id) { 
                http_response_code(400); 
                echo json_encode(["error" => "ID requerido"]);
                break; 
            }
            $data = json_decode(file_get_contents("php://input"), true);
            $stmt = $pdo->prepare("UPDATE Cita SET fecha_cita=?, hora_cita=?, motivo=?, idOdontologo=?, idPaciente=? WHERE idCita=?");
            $stmt->execute([
                $data['fecha_cita'] ?? null, 
                $data['hora_cita'] ?? '', 
                $data['motivo'] ?? '', 
                intval($data['id_odontologo'] ?? 0),
                intval($data['id_paciente'] ?? 0),
                $id
            ]);
            echo json_encode(["message" => "Cita actualizada con éxito"]);
            break;
            
        case 'DELETE':
            if (!$id) { 
                http_response_code(400); 
                echo json_encode(["error" => "ID requerido"]);
                break; 
            }
            $stmt = $pdo->prepare("UPDATE Cita SET estado = 0 WHERE idCita = ?");
            $stmt->execute([$id]);
            echo json_encode(["message" => "Cita eliminada con éxito"]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(["error" => "Método no permitido"]);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error de base de datos: " . $e->getMessage()]);
}
?>
