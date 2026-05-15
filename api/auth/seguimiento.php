<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;
$idPaciente = isset($_GET['id_paciente']) ? intval($_GET['id_paciente']) : null;

try {
    switch ($method) {

        // ──────────────────────────────────────────────
        // GET: Obtener todos los seguimientos de un paciente
        // ──────────────────────────────────────────────
        case 'GET':
            if (!$idPaciente) {
                http_response_code(400);
                echo json_encode(["error" => "Se requiere el parámetro id_paciente"]);
                break;
            }

            $stmt = $pdo->prepare("
                SELECT
                    s.idSeguimiento,
                    s.diente,
                    s.estado,
                    s.fecha_registro,
                    s.fecha_completado,
                    s.observacion,
                    t.idTratamiento,
                    t.codigo   AS tratamiento_codigo,
                    t.nombre   AS tratamiento_nombre,
                    t.precio   AS tratamiento_precio
                FROM Seguimiento_Dental s
                INNER JOIN Tratamiento t ON s.idTratamiento = t.idTratamiento
                WHERE s.idPaciente = ?
                ORDER BY s.fecha_registro DESC, s.idSeguimiento DESC
            ");
            $stmt->execute([$idPaciente]);
            $registros = $stmt->fetchAll();

            // Resumen de estadísticas
            $resumen = ['Pendiente' => 0, 'En Proceso' => 0, 'Completado' => 0, 'total' => count($registros)];
            foreach ($registros as $r) {
                if (isset($resumen[$r['estado']])) {
                    $resumen[$r['estado']]++;
                }
            }

            echo json_encode([
                "registros" => $registros,
                "resumen"   => $resumen
            ]);
            break;

        // ──────────────────────────────────────────────
        // POST: Registrar un nuevo seguimiento / intervención
        // ──────────────────────────────────────────────
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);

            $idPac  = intval($data['id_paciente']    ?? 0);
            $idTrat = intval($data['id_tratamiento'] ?? 0);
            $diente = trim($data['diente']           ?? '');
            $estado = $data['estado']                ?? 'Pendiente';
            $fecha  = $data['fecha_registro']        ?? date('Y-m-d');
            $obs    = $data['observacion']           ?? '';
            $fechaComp = ($estado === 'Completado') ? $fecha : null;

            if (!$idPac || !$idTrat || !$diente) {
                http_response_code(400);
                echo json_encode(["error" => "Faltan campos obligatorios: id_paciente, id_tratamiento, diente"]);
                break;
            }

            $stmt = $pdo->prepare("
                INSERT INTO Seguimiento_Dental
                    (idPaciente, idTratamiento, diente, estado, fecha_registro, fecha_completado, observacion)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$idPac, $idTrat, $diente, $estado, $fecha, $fechaComp, $obs]);
            $newId = $pdo->lastInsertId();

            echo json_encode(["success" => true, "id" => $newId, "message" => "Intervención registrada correctamente"]);
            break;

        // ──────────────────────────────────────────────
        // PUT: Actualizar estado de un seguimiento
        // ──────────────────────────────────────────────
        case 'PUT':
            if (!$id) {
                http_response_code(400);
                echo json_encode(["error" => "Se requiere el parámetro id"]);
                break;
            }
            $data = json_decode(file_get_contents("php://input"), true);

            $estado    = $data['estado']      ?? 'Pendiente';
            $obs       = $data['observacion'] ?? '';
            $fechaComp = ($estado === 'Completado') ? ($data['fecha_completado'] ?? date('Y-m-d')) : null;

            $stmt = $pdo->prepare("
                UPDATE Seguimiento_Dental
                SET estado = ?, observacion = ?, fecha_completado = ?
                WHERE idSeguimiento = ?
            ");
            $stmt->execute([$estado, $obs, $fechaComp, $id]);

            echo json_encode(["success" => true, "message" => "Seguimiento actualizado correctamente"]);
            break;

        // ──────────────────────────────────────────────
        // DELETE: Eliminar un registro de seguimiento
        // ──────────────────────────────────────────────
        case 'DELETE':
            if (!$id) {
                http_response_code(400);
                echo json_encode(["error" => "Se requiere el parámetro id"]);
                break;
            }
            $stmt = $pdo->prepare("DELETE FROM Seguimiento_Dental WHERE idSeguimiento = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "Registro eliminado correctamente"]);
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
