<?php
// Copia este archivo como db.php y llena con tus datos
$host = 'localhost';       // o 127.0.0.1
$port = '3306';
$db   = 'universidad_gtu';
$user = 'root';
$pass = 'TU_CONTRASEÑA';  // ← cambia esto
$charset = 'utf8mb4';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$db;charset=$charset",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die(json_encode(['error' => 'Error de conexión: ' . $e->getMessage()]));
}
?>
