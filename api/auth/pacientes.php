<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    switch ($method) {
        case 'GET':
            $stmt = $pdo->query("SELECT *, idPaciente as id_paciente, fecha_nac as fecha_nacimiento FROM Paciente WHERE estado = 1 ORDER BY idPaciente DESC");
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $fecha = empty($data['fecha_nacimiento']) ? null : $data['fecha_nacimiento'];
            
            $stmt = $pdo->prepare("INSERT INTO Paciente (cedula, nombre, apellido, fecha_nac, telefono, tipo_paciente, estado) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $data['cedula'] ?? '', 
                $data['nombre'] ?? '', 
                $data['apellido'] ?? '',
                $fecha, 
                $data['telefono'] ?? '', 
                $data['tipo_paciente'] ?? 'Externo'
            ]);
            
            $newId = $pdo->lastInsertId();
            $sel = $pdo->prepare("SELECT *, idPaciente as id_paciente, fecha_nac as fecha_nacimiento FROM Paciente WHERE idPaciente = ?");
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
            $stmt = $pdo->prepare("UPDATE Paciente SET nombre=?, apellido=?, telefono=?, tipo_paciente=? WHERE idPaciente=?");
            $stmt->execute([
                $data['nombre'] ?? '', 
                $data['apellido'] ?? '', 
                $data['telefono'] ?? '', 
                $data['tipo_paciente'] ?? 'Externo', 
                $id
            ]);
            echo json_encode(["message" => "Paciente actualizado con éxito"]);
            break;
            
        case 'DELETE':
            if (!$id) { 
                http_response_code(400); 
                echo json_encode(["error" => "ID requerido"]);
                break; 
            }
            $stmt = $pdo->prepare("UPDATE Paciente SET estado = 0 WHERE idPaciente = ?");
            $stmt->execute([$id]);
            echo json_encode(["message" => "Paciente eliminado con éxito"]);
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