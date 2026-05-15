<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;
$idPacienteParam = isset($_GET['id_paciente']) ? intval($_GET['id_paciente']) : null;

try {
    switch ($method) {
        case 'GET':
            if ($idPacienteParam) {
                // Obtener historia de un paciente en específico
                $stmt = $pdo->prepare("
                    SELECT 
                        h.*,
                        h.idHistoria_Medica as id_historia_medica,
                        p.nombre as paciente_nombre,
                        p.apellido as paciente_apellido,
                        p.cedula as paciente_cedula
                    FROM Historia_Medica h
                    INNER JOIN Paciente p ON h.idPaciente = p.idPaciente
                    WHERE h.idPaciente = ?
                ");
                $stmt->execute([$idPacienteParam]);
                echo json_encode($stmt->fetch() ?: null);
            } else {
                // Obtener todas las historias
                $stmt = $pdo->query("
                    SELECT 
                        h.*,
                        h.idHistoria_Medica as id_historia_medica,
                        p.nombre as paciente_nombre,
                        p.apellido as paciente_apellido,
                        p.cedula as paciente_cedula
                    FROM Historia_Medica h
                    INNER JOIN Paciente p ON h.idPaciente = p.idPaciente
                    ORDER BY h.idHistoria_Medica DESC
                ");
                echo json_encode($stmt->fetchAll());
            }
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $idPaciente = intval($data['id_paciente'] ?? 0);
            $alergia = $data['alergia'] ?? '';
            $observacion = $data['observacion'] ?? '';
            
            if (!$idPaciente) {
                http_response_code(400);
                echo json_encode(["error" => "ID de paciente requerido"]);
                break;
            }
            
            // Verificar si ya existe historia para este paciente
            $check = $pdo->prepare("SELECT idHistoria_Medica FROM Historia_Medica WHERE idPaciente = ?");
            $check->execute([$idPaciente]);
            $exist = $check->fetch();
            
            if ($exist) {
                // Actualizar
                $stmt = $pdo->prepare("UPDATE Historia_Medica SET alergia = ?, observacion = ? WHERE idHistoria_Medica = ?");
                $stmt->execute([$alergia, $observacion, $exist['idHistoria_Medica']]);
                $idHistoria = $exist['idHistoria_Medica'];
                $msg = "Historia actualizada con éxito";
            } else {
                // Insertar
                $stmt = $pdo->prepare("INSERT INTO Historia_Medica (alergia, observacion, idPaciente) VALUES (?, ?, ?)");
                $stmt->execute([$alergia, $observacion, $idPaciente]);
                $idHistoria = $pdo->lastInsertId();
                $msg = "Historia creada con éxito";
            }
            
            echo json_encode(["success" => true, "id_historia_medica" => $idHistoria, "message" => $msg]);
            break;
            
        case 'PUT':
            if (!$id) { 
                http_response_code(400); 
                echo json_encode(["error" => "ID requerido"]);
                break; 
            }
            $data = json_decode(file_get_contents("php://input"), true);
            $stmt = $pdo->prepare("UPDATE Historia_Medica SET alergia = ?, observacion = ? WHERE idHistoria_Medica = ?");
            $stmt->execute([
                $data['alergia'] ?? '',
                $data['observacion'] ?? '',
                $id
            ]);
            echo json_encode(["message" => "Historia médica actualizada con éxito"]);
            break;
            
        case 'DELETE':
            if (!$id) { 
                http_response_code(400); 
                echo json_encode(["error" => "ID requerido"]);
                break; 
            }
            $stmt = $pdo->prepare("DELETE FROM Historia_Medica WHERE idHistoria_Medica = ?");
            $stmt->execute([$id]);
            echo json_encode(["message" => "Historia médica eliminada con éxito"]);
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
