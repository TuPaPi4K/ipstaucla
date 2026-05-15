<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    switch ($method) {
        case 'GET':
            $stmt = $pdo->query("SELECT idRol, nombre FROM Rol ORDER BY idRol");
            echo json_encode($stmt->fetchAll());
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $nombre = trim($data['nombre'] ?? '');
            if (!$nombre) { http_response_code(400); echo json_encode(["error" => "El nombre del rol es requerido"]); break; }
            $stmt = $pdo->prepare("INSERT INTO Rol (nombre) VALUES (?)");
            $stmt->execute([$nombre]);
            echo json_encode(["success" => true, "id" => $pdo->lastInsertId(), "message" => "Rol creado"]);
            break;

        case 'PUT':
            if (!$id) { http_response_code(400); echo json_encode(["error" => "ID requerido"]); break; }
            $data = json_decode(file_get_contents("php://input"), true);
            $stmt = $pdo->prepare("UPDATE Rol SET nombre = ? WHERE idRol = ?");
            $stmt->execute([trim($data['nombre'] ?? ''), $id]);
            echo json_encode(["success" => true, "message" => "Rol actualizado"]);
            break;

        case 'DELETE':
            if (!$id) { http_response_code(400); echo json_encode(["error" => "ID requerido"]); break; }
            // Verificar si hay usuarios con este rol
            $check = $pdo->prepare("SELECT COUNT(*) as cnt FROM Usuario WHERE idRol = ?");
            $check->execute([$id]);
            $row = $check->fetch();
            if ($row['cnt'] > 0) {
                http_response_code(409);
                echo json_encode(["error" => "No se puede eliminar: hay {$row['cnt']} usuario(s) con este rol. Reasígnelos primero."]);
                break;
            }
            $stmt = $pdo->prepare("DELETE FROM Rol WHERE idRol = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "Rol eliminado"]);
            break;

        default:
            http_response_code(405);
            echo json_encode(["error" => "Método no permitido"]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error: " . $e->getMessage()]);
}
?>
