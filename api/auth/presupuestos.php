<?php
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    switch ($method) {
        case 'GET':
            // Obtener todos los presupuestos activos
            $stmt = $pdo->query("
                SELECT 
                    p.*, 
                    p.idPresupuesto as id_presupuesto,
                    pac.nombre as paciente_nombre,
                    pac.apellido as paciente_apellido,
                    pac.cedula as paciente_cedula
                FROM Presupuesto p
                INNER JOIN Paciente pac ON p.idPaciente = pac.idPaciente
                WHERE p.estado = 1
                ORDER BY p.idPresupuesto DESC
            ");
            $presupuestos = $stmt->fetchAll();
            
            // Para cada presupuesto, obtener sus detalles y calcular el total
            foreach ($presupuestos as &$pre) {
                $detStmt = $pdo->prepare("
                    SELECT 
                        dp.*,
                        t.nombre as tratamiento_nombre,
                        t.codigo as tratamiento_codigo
                    FROM Detalle_Presupuesto dp
                    INNER JOIN Tratamiento t ON dp.idTratamiento = t.idTratamiento
                    WHERE dp.idPresupuesto = ?
                ");
                $detStmt->execute([$pre['idPresupuesto']]);
                $detalles = $detStmt->fetchAll();
                
                $total = 0;
                foreach ($detalles as $d) {
                    $total += (floatval($d['precio_pre']) * intval($d['cantidad']));
                }
                
                $pre['detalles'] = $detalles;
                $pre['total'] = $total;
            }
            
            echo json_encode($presupuestos);
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            $idPaciente = intval($data['id_paciente'] ?? 0);
            $fechaPre = $data['fecha_pre'] ?? date('Y-m-d');
            $detalles = $data['detalles'] ?? [];
            
            if (!$idPaciente || empty($detalles)) {
                http_response_code(400);
                echo json_encode(["error" => "Paciente y al menos un detalle son requeridos"]);
                break;
            }
            
            $pdo->beginTransaction();
            
            // Insertar cabecera de presupuesto
            $stmt = $pdo->prepare("INSERT INTO Presupuesto (fecha_pre, idPaciente, estado) VALUES (?, ?, 1)");
            $stmt->execute([$fechaPre, $idPaciente]);
            $idPresupuesto = $pdo->lastInsertId();
            
            // Insertar detalles
            $stmtDet = $pdo->prepare("INSERT INTO Detalle_Presupuesto (idPresupuesto, idTratamiento, cantidad, precio_pre) VALUES (?, ?, ?, ?)");
            foreach ($detalles as $det) {
                $stmtDet->execute([
                    $idPresupuesto,
                    intval($det['id_tratamiento']),
                    intval($det['cantidad']),
                    floatval($det['precio_pre'])
                ]);
            }
            
            $pdo->commit();
            echo json_encode(["success" => true, "id_presupuesto" => $idPresupuesto, "message" => "Presupuesto creado exitosamente"]);
            break;
            
        case 'DELETE':
            if (!$id) { 
                http_response_code(400); 
                echo json_encode(["error" => "ID requerido"]);
                break; 
            }
            $stmt = $pdo->prepare("UPDATE Presupuesto SET estado = 0 WHERE idPresupuesto = ?");
            $stmt->execute([$id]);
            echo json_encode(["message" => "Presupuesto eliminado con éxito"]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(["error" => "Método no permitido"]);
    }
} catch(PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(["error" => "Error de base de datos: " . $e->getMessage()]);
}
?>
