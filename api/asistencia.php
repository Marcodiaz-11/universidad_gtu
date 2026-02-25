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

    // ── PROFESOR: obtener lista de asistencia por curso y fecha ──
    case 'lista':
        $oid_curso = $_GET['oid_curso'] ?? '';
        $fecha     = $_GET['fecha'] ?? date('Y-m-d');
        // Traer todos los alumnos inscritos con su asistencia si existe
        $stmt = $pdo->prepare("
            SELECT p.oid, p.nombre, p.email, est.matricula,
                   a.oid as oid_asistencia,
                   a.estado,
                   a.observacion
            FROM inscripcion i
            JOIN persona p ON p.oid = i.oid_estudiante
            JOIN estudiante est ON est.oid_persona = i.oid_estudiante
            LEFT JOIN asistencia a ON a.oid_curso = i.oid_curso
                AND a.oid_estudiante = i.oid_estudiante
                AND a.fecha = ?
            WHERE i.oid_curso = ? AND UPPER(i.estado) = 'ACTIVO'
            ORDER BY p.nombre ASC
        ");
        $stmt->execute([$fecha, $oid_curso]);
        echo json_encode($stmt->fetchAll());
        break;

    // ── PROFESOR: guardar asistencia (upsert) ──
    case 'guardar':
        $data = json_decode(file_get_contents('php://input'), true);
        $registros = $data['registros'] ?? [];
        $oid_curso = $data['oid_curso'] ?? '';
        $fecha     = $data['fecha'] ?? date('Y-m-d');
        $guardados = 0;
        foreach ($registros as $r) {
            // Verificar si ya existe
            $check = $pdo->prepare("SELECT oid FROM asistencia WHERE oid_curso=? AND oid_estudiante=? AND fecha=?");
            $check->execute([$oid_curso, $r['oid_estudiante'], $fecha]);
            $existing = $check->fetch();
            if ($existing) {
                $pdo->prepare("UPDATE asistencia SET estado=?, observacion=? WHERE oid=?")
                    ->execute([$r['estado'], $r['observacion']??'', $existing['oid']]);
            } else {
                $oid = 'ASIST_' . uniqid('', true);
                $pdo->prepare("INSERT INTO asistencia (oid, oid_curso, oid_estudiante, fecha, estado, observacion) VALUES (?,?,?,?,?,?)")
                    ->execute([$oid, $oid_curso, $r['oid_estudiante'], $fecha, $r['estado'], $r['observacion']??'']);
            }
            $guardados++;
        }
        echo json_encode(['success' => true, 'guardados' => $guardados]);
        break;

    // ── PROFESOR: fechas con asistencia registrada ──
    case 'fechas':
        $oid_curso = $_GET['oid_curso'] ?? '';
        $stmt = $pdo->prepare("SELECT DISTINCT fecha, COUNT(*) as total FROM asistencia WHERE oid_curso=? GROUP BY fecha ORDER BY fecha DESC");
        $stmt->execute([$oid_curso]);
        echo json_encode($stmt->fetchAll());
        break;

    // ── ALUMNO: ver su historial de asistencia ──
    case 'mi_historial':
        $stmt = $pdo->prepare("
            SELECT a.fecha, a.estado, a.observacion, c.nombre as nombre_curso, c.codigo_curso
            FROM asistencia a
            JOIN curso c ON c.oid = a.oid_curso
            WHERE a.oid_estudiante = ?
            ORDER BY a.fecha DESC
        ");
        $stmt->execute([$user['oid']]);
        echo json_encode($stmt->fetchAll());
        break;

    // ── CHATBOT: datos del usuario ──
    case 'datos_chat':
        $tipo = strtoupper($user['tipo'] ?? '');
        $resp = ['tipo' => $tipo, 'nombre' => $user['nombre']];
        if ($tipo === 'ESTUDIANTE') {
            // Cursos
            $stmt = $pdo->prepare("
                SELECT c.nombre, c.codigo_curso, c.creditos, p.nombre as profesor,
                       i.oid as oid_inscripcion, i.oid_estudiante
                FROM inscripcion i
                JOIN curso c ON c.oid = i.oid_curso
                LEFT JOIN persona p ON p.oid = c.oid_profesor
                WHERE i.oid_estudiante = ? AND UPPER(i.estado)='ACTIVO'
            ");
            $stmt->execute([$user['oid']]);
            $resp['cursos'] = $stmt->fetchAll();
            // Calificaciones
            $stmt2 = $pdo->prepare("
                SELECT e.tipo_evaluacion, e.calificacion, c.nombre as curso
                FROM evaluacion e
                JOIN inscripcion i ON i.oid = e.oid_inscripcion
                JOIN curso c ON c.oid = i.oid_curso
                WHERE i.oid_estudiante = ?
            ");
            $stmt2->execute([$user['oid']]);
            $resp['calificaciones'] = $stmt2->fetchAll();
            // Asistencias
            $stmt3 = $pdo->prepare("
                SELECT a.fecha, a.estado, c.nombre as curso
                FROM asistencia a JOIN curso c ON c.oid=a.oid_curso
                WHERE a.oid_estudiante=? ORDER BY a.fecha DESC LIMIT 30
            ");
            $stmt3->execute([$user['oid']]);
            $resp['asistencias'] = $stmt3->fetchAll();
            // Actividades
            $stmt4 = $pdo->prepare("
                SELECT act.titulo, act.tipo, act.fecha_entrega, act.valor,
                       c.nombre as curso, ent.estado as estado_entrega, ent.calificacion
                FROM actividad act
                JOIN inscripcion i ON i.oid_curso=act.oid_curso AND i.oid_estudiante=?
                JOIN curso c ON c.oid=act.oid_curso
                LEFT JOIN entrega ent ON ent.oid_actividad=act.oid AND ent.oid_estudiante=?
            ");
            $stmt4->execute([$user['oid'], $user['oid']]);
            $resp['actividades'] = $stmt4->fetchAll();
        } else {
            // Cursos del profesor
            $stmt = $pdo->prepare("
                SELECT c.nombre, c.codigo_curso, c.creditos,
                       (SELECT COUNT(*) FROM inscripcion i WHERE i.oid_curso=c.oid AND UPPER(i.estado)='ACTIVO') as total_alumnos
                FROM curso c WHERE c.oid_profesor=?
            ");
            $stmt->execute([$user['oid']]);
            $resp['cursos'] = $stmt->fetchAll();
        }
        echo json_encode($resp);
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
}
?>
