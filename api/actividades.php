<?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';
ob_clean();

if (!isset($_SESSION['user'])) {
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

$user   = $_SESSION['user'];
$action = $_GET['action'] ?? '';

switch ($action) {

    // ── PROFESOR: crear actividad ─────────────────
    case 'crear':
        $data = json_decode(file_get_contents('php://input'), true);
        $oid  = 'ACT_' . uniqid('', true);
        $stmt = $pdo->prepare("
            INSERT INTO actividad (oid, oid_curso, titulo, descripcion, tipo, fecha_entrega, valor)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $oid,
            $data['oid_curso'],
            $data['titulo'],
            $data['descripcion'] ?? '',
            $data['tipo'],
            $data['fecha_entrega'] ?? null,
            $data['valor'] ?? 10
        ]);
        echo json_encode(['success' => true, 'oid' => $oid]);
        break;

    // ── PROFESOR: editar actividad ────────────────
    case 'editar':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("
            UPDATE actividad
            SET titulo=?, descripcion=?, tipo=?, fecha_entrega=?, valor=?
            WHERE oid=?
        ");
        $stmt->execute([
            $data['titulo'],
            $data['descripcion'] ?? '',
            $data['tipo'],
            $data['fecha_entrega'] ?? null,
            $data['valor'] ?? 10,
            $data['oid']
        ]);
        echo json_encode(['success' => true]);
        break;

    // ── PROFESOR: eliminar actividad ──────────────
    case 'eliminar':
        $data = json_decode(file_get_contents('php://input'), true);
        $pdo->prepare("DELETE FROM entrega WHERE oid_actividad = ?")->execute([$data['oid']]);
        $pdo->prepare("DELETE FROM actividad WHERE oid = ?")->execute([$data['oid']]);
        echo json_encode(['success' => true]);
        break;

    // ── PROFESOR: actividades de su curso ─────────
    case 'por_curso':
        $oid_curso = $_GET['oid_curso'] ?? '';
        $stmt = $pdo->prepare("
            SELECT a.*,
                   (SELECT COUNT(*) FROM entrega e WHERE e.oid_actividad = a.oid) as total_entregas,
                   (SELECT COUNT(*) FROM inscripcion i WHERE i.oid_curso = a.oid_curso AND UPPER(i.estado)='ACTIVO') as total_alumnos
            FROM actividad a
            WHERE a.oid_curso = ?
            ORDER BY a.fecha_entrega ASC
        ");
        $stmt->execute([$oid_curso]);
        echo json_encode($stmt->fetchAll());
        break;

    // ── ALUMNO: ver actividades de su curso ───────
    case 'mis_actividades':
        $oid_curso = $_GET['oid_curso'] ?? '';
        $stmt = $pdo->prepare("
            SELECT a.*,
                   e.oid as oid_entrega,
                   e.fecha_entrega as fecha_entregado,
                   e.comentario,
                   e.estado as estado_entrega
            FROM actividad a
            LEFT JOIN entrega e ON e.oid_actividad = a.oid AND e.oid_estudiante = ?
            WHERE a.oid_curso = ?
            ORDER BY a.fecha_entrega ASC
        ");
        $stmt->execute([$user['oid'], $oid_curso]);
        echo json_encode($stmt->fetchAll());
        break;

    // ── ALUMNO: todas sus actividades ─────────────
    case 'todas_mis_actividades':
        $stmt = $pdo->prepare("
            SELECT a.*, c.nombre as nombre_curso, c.codigo_curso,
                   e.oid as oid_entrega,
                   e.fecha_entrega as fecha_entregado,
                   e.comentario,
                   e.estado as estado_entrega,
                   e.calificacion,
                   e.observaciones_calif
            FROM actividad a
            JOIN inscripcion i ON i.oid_curso = a.oid_curso AND i.oid_estudiante = ?
            JOIN curso c ON c.oid = a.oid_curso
            LEFT JOIN entrega e ON e.oid_actividad = a.oid AND e.oid_estudiante = ?
            ORDER BY a.fecha_entrega ASC
        ");
        $stmt->execute([$user['oid'], $user['oid']]);
        echo json_encode($stmt->fetchAll());
        break;

    // ── ALUMNO: entregar actividad ────────────────
    case 'entregar':
        $data = json_decode(file_get_contents('php://input'), true);
        // Verificar si ya entregó
        $check = $pdo->prepare("SELECT oid FROM entrega WHERE oid_actividad=? AND oid_estudiante=?");
        $check->execute([$data['oid_actividad'], $user['oid']]);
        if ($check->fetch()) {
            // Actualizar
            $stmt = $pdo->prepare("UPDATE entrega SET comentario=?, fecha_entrega=NOW(), estado='ENTREGADA' WHERE oid_actividad=? AND oid_estudiante=?");
            $stmt->execute([$data['comentario'] ?? '', $data['oid_actividad'], $user['oid']]);
        } else {
            // Nueva entrega
            $oid = 'ENT_' . uniqid('', true);
            $stmt = $pdo->prepare("INSERT INTO entrega (oid, oid_actividad, oid_estudiante, comentario, estado) VALUES (?,?,?,?,'ENTREGADA')");
            $stmt->execute([$oid, $data['oid_actividad'], $user['oid'], $data['comentario'] ?? '']);
        }
        echo json_encode(['success' => true]);
        break;

    // ── PROFESOR: ver entregas de una actividad ───
    case 'entregas_actividad':
        $oid_actividad = $_GET['oid_actividad'] ?? '';
        $stmt = $pdo->prepare("
            SELECT e.*, p.nombre, p.email, est.matricula,
                   e.oid_estudiante
            FROM entrega e
            JOIN persona p ON p.oid = e.oid_estudiante
            JOIN estudiante est ON est.oid_persona = e.oid_estudiante
            WHERE e.oid_actividad = ?
            ORDER BY e.fecha_entrega DESC
        ");
        $stmt->execute([$oid_actividad]);
        echo json_encode($stmt->fetchAll());
        break;

    // ── PROFESOR: calificar entrega ───────────────
    case 'calificar_entrega':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("
            UPDATE entrega 
            SET calificacion = ?, observaciones_calif = ?
            WHERE oid = ?
        ");
        $stmt->execute([
            $data['calificacion'],
            $data['observaciones'] ?? '',
            $data['oid_entrega']
        ]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
}
?>
