<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
$nombre_usuario = $data['nombre_usuario'] ?? '';
$contrasena = $data['contrasena'] ?? '';

try {
    $stmt = $pdo->prepare("SELECT idUsuario, nombre, idRol, estado FROM Usuario WHERE nombre = ? AND contrasena = ? AND estado = 1");
    $stmt->execute([$nombre_usuario, $contrasena]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo json_encode(["success" => true, "user" => $user]);
    } else {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Usuario o contraseña incorrectos"]);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error interno: " . $e->getMessage()]);
}
?>