<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    switch ($method) {
        case 'GET':
            $stmt = $pdo->query("SELECT *, idOdontologo as id_odontologo FROM Odontologo WHERE estado = 1 ORDER BY nombre ASC");
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $stmt = $pdo->prepare("INSERT INTO Odontologo (cedula, nombre, especialidad, telefono, email, horario_atencion, estado) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $data['cedula'] ?? '', 
                $data['nombre'] ?? '', 
                $data['especialidad'] ?? '',
                $data['telefono'] ?? '', 
                $data['email'] ?? '', 
                $data['horario_atencion'] ?? ''
            ]);
            
            $newId = $pdo->lastInsertId();
            $sel = $pdo->prepare("SELECT *, idOdontologo as id_odontologo FROM Odontologo WHERE idOdontologo = ?");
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
            $stmt = $pdo->prepare("UPDATE Odontologo SET nombre=?, especialidad=?, telefono=?, horario_atencion=? WHERE idOdontologo=?");
            $stmt->execute([
                $data['nombre'] ?? '', 
                $data['especialidad'] ?? '', 
                $data['telefono'] ?? '', 
                $data['horario_atencion'] ?? '', 
                $id
            ]);
            echo json_encode(["message" => "Odontólogo actualizado con éxito"]);
            break;
            
        case 'DELETE':
            if (!$id) { 
                http_response_code(400); 
                echo json_encode(["error" => "ID requerido"]);
                break; 
            }
            $stmt = $pdo->prepare("UPDATE Odontologo SET estado = 0 WHERE idOdontologo = ?");
            $stmt->execute([$id]);
            echo json_encode(["message" => "Odontólogo eliminado con éxito"]);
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