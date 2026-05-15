<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;
$idOdontologo = isset($_GET['id_odontologo']) ? intval($_GET['id_odontologo']) : null;

try {
    switch ($method) {
        case 'GET':
            if ($idOdontologo) {
                $stmt = $pdo->prepare("
                    SELECT h.*, o.nombre AS odontologo_nombre, o.especialidad
                    FROM Horario h
                    INNER JOIN Odontologo o ON h.idOdontologo = o.idOdontologo
                    WHERE h.idOdontologo = ?
                    ORDER BY FIELD(h.dia,'Lunes','Martes','Miercoles','Jueves','Viernes','Sabado','Domingo'), h.hora_inicio
                ");
                $stmt->execute([$idOdontologo]);
                echo json_encode($stmt->fetchAll());
            } else {
                $stmt = $pdo->query("
                    SELECT h.*, o.nombre AS odontologo_nombre, o.especialidad
                    FROM Horario h
                    INNER JOIN Odontologo o ON h.idOdontologo = o.idOdontologo
                    ORDER BY o.nombre, FIELD(h.dia,'Lunes','Martes','Miercoles','Jueves','Viernes','Sabado','Domingo')
                ");
                echo json_encode($stmt->fetchAll());
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $idOdon = intval($data['id_odontologo'] ?? 0);
            $dia = trim($data['dia'] ?? '');
            $horaInicio = trim($data['hora_inicio'] ?? '');
            $horaFin = trim($data['hora_fin'] ?? '');

            if (!$idOdon || !$dia || !$horaInicio || !$horaFin) {
                http_response_code(400);
                echo json_encode(["error" => "Faltan campos: id_odontologo, dia, hora_inicio, hora_fin"]);
                break;
            }

            // Verificar que no exista ya ese día para ese odontólogo
            $check = $pdo->prepare("SELECT idHorario FROM Horario WHERE idOdontologo = ? AND dia = ?");
            $check->execute([$idOdon, $dia]);
            if ($check->fetch()) {
                http_response_code(409);
                echo json_encode(["error" => "Ya existe un horario para ese día y odontólogo. Elimínelo primero para modificarlo."]);
                break;
            }

            $stmt = $pdo->prepare("INSERT INTO Horario (dia, hora_inicio, hora_fin, idOdontologo) VALUES (?, ?, ?, ?)");
            $stmt->execute([$dia, $horaInicio, $horaFin, $idOdon]);
            echo json_encode(["success" => true, "id" => $pdo->lastInsertId(), "message" => "Horario registrado"]);
            break;

        case 'PUT':
            if (!$id) { http_response_code(400); echo json_encode(["error" => "ID requerido"]); break; }
            $data = json_decode(file_get_contents("php://input"), true);
            $stmt = $pdo->prepare("UPDATE Horario SET dia = ?, hora_inicio = ?, hora_fin = ? WHERE idHorario = ?");
            $stmt->execute([$data['dia'] ?? '', $data['hora_inicio'] ?? '', $data['hora_fin'] ?? '', $id]);
            echo json_encode(["success" => true, "message" => "Horario actualizado"]);
            break;

        case 'DELETE':
            if (!$id) { http_response_code(400); echo json_encode(["error" => "ID requerido"]); break; }
            $stmt = $pdo->prepare("DELETE FROM Horario WHERE idHorario = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "Horario eliminado"]);
            break;

        default:
            http_response_code(405);
            echo json_encode(["error" => "Método no permitido"]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error de base de datos: " . $e->getMessage()]);
}
?>
