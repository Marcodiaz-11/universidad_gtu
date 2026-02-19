<?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/db.php';
ob_clean();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'login':
        login($pdo);
        break;
    case 'logout':
        session_destroy();
        echo json_encode(['success' => true]);
        break;
    case 'check':
        if (isset($_SESSION['user'])) {
            echo json_encode(['loggedIn' => true, 'user' => $_SESSION['user']]);
        } else {
            echo json_encode(['loggedIn' => false]);
        }
        break;
    default:
        echo json_encode(['error' => 'Accion no valida']);
}

function login($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    $email      = $data['email']      ?? '';
    $id_persona = $data['id_persona'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM persona WHERE email = ? OR id_persona = ? LIMIT 1");
    $stmt->execute([$email, $id_persona]);
    $persona = $stmt->fetch();

    if (!$persona) {
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
        return;
    }

    $user = [
        'oid'        => $persona['oid'],
        'nombre'     => $persona['nombre'],
        'email'      => $persona['email'],
        'tipo'       => $persona['tipo'],
        'id_persona' => $persona['id_persona'],
    ];

    if (strtoupper($persona['tipo']) === 'ESTUDIANTE') {
        $stmt2 = $pdo->prepare("SELECT * FROM estudiante WHERE oid_persona = ?");
        $stmt2->execute([$persona['oid']]);
        $extra = $stmt2->fetch();
        if ($extra) {
            $user['matricula'] = $extra['matricula'];
            $user['carrera']   = $extra['carrera'];
        }
    } elseif (strtoupper($persona['tipo']) === 'PROFESOR') {
        $stmt2 = $pdo->prepare("SELECT * FROM profesor WHERE oid_persona = ?");
        $stmt2->execute([$persona['oid']]);
        $extra = $stmt2->fetch();
        if ($extra) {
            $user['no_empleado']  = $extra['no_empleado'];
            $user['especialidad'] = $extra['especialidad'];
            $user['departamento'] = $extra['departamento'];
        }
    }

    $_SESSION['user'] = $user;
    echo json_encode(['success' => true, 'user' => $user]);
}
?>
