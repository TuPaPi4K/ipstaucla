<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    switch ($method) {
        case 'GET':
            $stmt = $pdo->query("
                SELECT u.idUsuario, u.nombre, u.estado, u.idRol,
                       r.nombre AS rol_nombre
                FROM Usuario u
                LEFT JOIN Rol r ON u.idRol = r.idRol
                ORDER BY u.idUsuario
            ");
            echo json_encode($stmt->fetchAll());
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $nombre = trim($data['nombre'] ?? '');
            $pass   = trim($data['contrasena'] ?? '');
            $idRol  = intval($data['id_rol'] ?? 0);
            if (!$nombre || !$pass || !$idRol) {
                http_response_code(400);
                echo json_encode(["error" => "Nombre, contraseña y rol son requeridos"]);
                break;
            }
            $stmt = $pdo->prepare("INSERT INTO Usuario (nombre, contrasena, idRol, estado) VALUES (?, ?, ?, 1)");
            $stmt->execute([$nombre, $pass, $idRol]);
            echo json_encode(["success" => true, "id" => $pdo->lastInsertId(), "message" => "Usuario creado"]);
            break;

        case 'PUT':
            if (!$id) { http_response_code(400); echo json_encode(["error" => "ID requerido"]); break; }
            $data = json_decode(file_get_contents("php://input"), true);
            $nombre = trim($data['nombre'] ?? '');
            $idRol  = intval($data['id_rol'] ?? 0);
            $estado = isset($data['estado']) ? intval($data['estado']) : 1;

            if (isset($data['contrasena']) && !empty($data['contrasena'])) {
                $stmt = $pdo->prepare("UPDATE Usuario SET nombre=?, contrasena=?, idRol=?, estado=? WHERE idUsuario=?");
                $stmt->execute([$nombre, $data['contrasena'], $idRol, $estado, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE Usuario SET nombre=?, idRol=?, estado=? WHERE idUsuario=?");
                $stmt->execute([$nombre, $idRol, $estado, $id]);
            }
            echo json_encode(["success" => true, "message" => "Usuario actualizado"]);
            break;

        case 'DELETE':
            if (!$id) { http_response_code(400); echo json_encode(["error" => "ID requerido"]); break; }
            // Desactivar en lugar de eliminar para preservar integridad
            $stmt = $pdo->prepare("UPDATE Usuario SET estado = 0 WHERE idUsuario = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "Usuario desactivado"]);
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
