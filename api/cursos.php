<?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);
session_start();
ob_clean();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user'])) {
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

$user   = $_SESSION['user'];
$action = $_GET['action'] ?? '';

switch ($action) {

    // ─── ALUMNO ───────────────────────────────────────────────
    case 'mis_cursos':
        $stmt = $pdo->prepare("
            SELECT c.oid, c.codigo_curso, c.nombre, c.creditos, c.descripcion,
                   c.fecha_creacion, c.oid_profesor,
                   i.oid as oid_inscripcion, i.estado, i.fecha_inscripcion,
                   p.nombre as nombre_profesor
            FROM inscripcion i
            JOIN curso c ON c.oid = i.oid_curso
            LEFT JOIN persona p ON p.oid = c.oid_profesor
            WHERE i.oid_estudiante = ?
        ");
        $stmt->execute([$user['oid']]);
        echo json_encode($stmt->fetchAll());
        break;

    case 'calificaciones':
        $oid_inscripcion = $_GET['oid_inscripcion'] ?? '';
        $stmt = $pdo->prepare("
            SELECT e.oid, e.oid_inscripcion, e.tipo_evaluacion, e.calificacion,
                   e.fecha_evaluacion, e.observaciones,
                   i.oid_curso, c.nombre as nombre_curso
            FROM evaluacion e
            JOIN inscripcion i ON i.oid = e.oid_inscripcion
            JOIN curso c ON c.oid = i.oid_curso
            WHERE e.oid_inscripcion = ?
        ");
        $stmt->execute([$oid_inscripcion]);
        echo json_encode($stmt->fetchAll());
        break;

    case 'todas_calificaciones':
        $stmt = $pdo->prepare("
            SELECT e.oid, e.tipo_evaluacion, e.calificacion,
                   e.fecha_evaluacion, e.observaciones,
                   c.nombre as nombre_curso, c.codigo_curso
            FROM evaluacion e
            JOIN inscripcion i ON i.oid = e.oid_inscripcion
            JOIN curso c ON c.oid = i.oid_curso
            WHERE i.oid_estudiante = ?
            ORDER BY e.fecha_evaluacion DESC
        ");
        $stmt->execute([$user['oid']]);
        echo json_encode($stmt->fetchAll());
        break;

    // ─── PROFESOR ─────────────────────────────────────────────
    case 'cursos_profesor':
        $stmt = $pdo->prepare("
            SELECT c.oid, c.codigo_curso, c.nombre, c.creditos, c.descripcion,
                   c.fecha_creacion, c.oid_profesor,
                   (SELECT COUNT(*) FROM inscripcion i
                    WHERE i.oid_curso = c.oid
                    AND UPPER(i.estado) = 'ACTIVO') as total_alumnos
            FROM curso c
            WHERE c.oid_profesor = ?
        ");
        $stmt->execute([$user['oid']]);
        echo json_encode($stmt->fetchAll());
        break;

    case 'alumnos_curso':
        $oid_curso = $_GET['oid_curso'] ?? '';
        $stmt = $pdo->prepare("
            SELECT p.nombre, p.email, p.id_persona, p.oid as oid_persona,
                   est.matricula, est.carrera,
                   i.oid as oid_inscripcion, i.estado, i.fecha_inscripcion
            FROM inscripcion i
            JOIN persona p ON p.oid = i.oid_estudiante
            JOIN estudiante est ON est.oid_persona = i.oid_estudiante
            WHERE i.oid_curso = ?
            ORDER BY p.nombre ASC
        ");
        $stmt->execute([$oid_curso]);
        echo json_encode($stmt->fetchAll());
        break;

    case 'calificaciones_alumno_curso':
        $oid_inscripcion = $_GET['oid_inscripcion'] ?? '';
        $stmt = $pdo->prepare("
            SELECT oid, oid_inscripcion, tipo_evaluacion, calificacion,
                   fecha_evaluacion, observaciones
            FROM evaluacion
            WHERE oid_inscripcion = ?
            ORDER BY fecha_evaluacion DESC
        ");
        $stmt->execute([$oid_inscripcion]);
        echo json_encode($stmt->fetchAll());
        break;

    case 'guardar_calificacion':
        $data = json_decode(file_get_contents('php://input'), true);
        $oid_eval = $data['oid'] ?? '';
        if ($oid_eval) {
            $stmt = $pdo->prepare("
                UPDATE evaluacion
                SET calificacion = ?, tipo_evaluacion = ?, observaciones = ?, fecha_evaluacion = NOW()
                WHERE oid = ?
            ");
            $stmt->execute([$data['calificacion'], $data['tipo_evaluacion'], $data['observaciones'], $oid_eval]);
        } else {
            $nuevo_oid = uniqid('EVAL_', true);
            $stmt = $pdo->prepare("
                INSERT INTO evaluacion (oid, oid_inscripcion, tipo_evaluacion, calificacion, fecha_evaluacion, observaciones)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $stmt->execute([$nuevo_oid, $data['oid_inscripcion'], $data['tipo_evaluacion'], $data['calificacion'], $data['observaciones']]);
        }
        echo json_encode(['success' => true]);
        break;

    case 'eliminar_calificacion':
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("DELETE FROM evaluacion WHERE oid = ?");
        $stmt->execute([$data['oid']]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['error' => 'Accion no valida']);
}
?>
