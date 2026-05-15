<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    switch ($method) {
        case 'GET':
            $stmt = $pdo->query("SELECT *, idTratamiento as id_tratamiento FROM Tratamiento WHERE estado = 1 ORDER BY idTratamiento DESC");
            echo json_encode($stmt->fetchAll());
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $stmt = $pdo->prepare("INSERT INTO Tratamiento (codigo, nombre, descripcion, precio, estado) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([
                $data['codigo'] ?? '', 
                $data['nombre'] ?? '', 
                $data['descripcion'] ?? '', 
                floatval($data['precio'] ?? 0)
            ]);
            
            $newId = $pdo->lastInsertId();
            $sel = $pdo->prepare("SELECT *, idTratamiento as id_tratamiento FROM Tratamiento WHERE idTratamiento = ?");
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
            $stmt = $pdo->prepare("UPDATE Tratamiento SET nombre=?, descripcion=?, precio=? WHERE idTratamiento=?");
            $stmt->execute([
                $data['nombre'] ?? '', 
                $data['descripcion'] ?? '', 
                floatval($data['precio'] ?? 0), 
                $id
            ]);
            echo json_encode(["message" => "Tratamiento actualizado con éxito"]);
            break;
            
        case 'DELETE':
            if (!$id) { 
                http_response_code(400); 
                echo json_encode(["error" => "ID requerido"]);
                break; 
            }
            $stmt = $pdo->prepare("UPDATE Tratamiento SET estado = 0 WHERE idTratamiento = ?");
            $stmt->execute([$id]);
            echo json_encode(["message" => "Tratamiento eliminado con éxito"]);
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