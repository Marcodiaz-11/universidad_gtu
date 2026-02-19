<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Diagnóstico — Universidad GTU</title>
<style>
body { font-family: monospace; background: #0a0e1a; color: #e2e8f0; padding: 40px; }
h2 { color: #3b82f6; margin-bottom: 20px; }
.ok  { color: #10b981; }
.err { color: #ef4444; }
.box { background: #111827; border: 1px solid #1f2d45; border-radius: 10px; padding: 20px; margin-bottom: 16px; }
</style>
</head>
<body>
<h2>🔍 Diagnóstico de conexión — Universidad GTU</h2>

<div class="box">
<b>PHP Version:</b> <?php echo phpversion(); ?><br>
<b>PDO disponible:</b> <?php echo class_exists('PDO') ? '<span class="ok">✅ Sí</span>' : '<span class="err">❌ No</span>'; ?><br>
<b>PDO MySQL disponible:</b> <?php echo in_array('mysql', PDO::getAvailableDrivers()) ? '<span class="ok">✅ Sí</span>' : '<span class="err">❌ No — activa la extensión php_pdo_mysql en php.ini</span>'; ?>
</div>

<?php
$configs = [
    ['host'=>'localhost', 'port'=>'3306', 'pass'=>'123456789'],
    ['host'=>'localhost', 'port'=>'3306', 'pass'=>''],
    ['host'=>'127.0.0.1', 'port'=>'3306', 'pass'=>'123456789'],
    ['host'=>'127.0.0.1', 'port'=>'3306', 'pass'=>''],
];

foreach ($configs as $cfg) {
    $label = "host={$cfg['host']} port={$cfg['port']} pass=" . ($cfg['pass'] ? '123456789' : '(vacío)');
    try {
        $pdo = new PDO(
            "mysql:host={$cfg['host']};port={$cfg['port']};charset=utf8mb4",
            'root',
            $cfg['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        echo "<div class='box'><span class='ok'>✅ CONEXIÓN EXITOSA</span> con: <b>$label</b><br>";
        // Verificar si existe la BD
        $dbs = $pdo->query("SHOW DATABASES LIKE 'universidad_gtu'")->fetchAll();
        if ($dbs) {
            echo "<span class='ok'>✅ Base de datos 'universidad_gtu' encontrada</span><br>";
            // Verificar tablas
            $pdo->exec("USE universidad_gtu");
            $tablas = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            echo "<b>Tablas encontradas:</b> " . implode(', ', $tablas);
        } else {
            echo "<span class='err'>❌ La base de datos 'universidad_gtu' NO existe en este servidor</span>";
        }
        echo "</div>";
    } catch (Exception $e) {
        echo "<div class='box'><span class='err'>❌ Falló</span> con: <b>$label</b><br>Error: {$e->getMessage()}</div>";
    }
}
?>

<div class="box">
<b>¿Qué hacer con esta info?</b><br>
Copia y pega el resultado de arriba en el chat para que te ayude a corregir la configuración.
</div>
</body>
</html>
