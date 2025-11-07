<?php
/**
 * Script de pruebas para verificar que todo funciona correctamente
 */

require_once 'config/cors.php';
require_once 'config/database.php';
require_once 'classes/GameRoom.php';
require_once 'classes/Rating.php';
require_once 'classes/Notification.php';

header('Content-Type: application/json');

$tests = [];
$passed = 0;
$failed = 0;

// Test 1: Conexión a base de datos
try {
    $stmt = $pdo->query("SELECT 1");
    $tests[] = ['name' => 'Conexión a base de datos', 'status' => 'PASS', 'message' => 'Conexión exitosa'];
    $passed++;
} catch (Exception $e) {
    $tests[] = ['name' => 'Conexión a base de datos', 'status' => 'FAIL', 'message' => $e->getMessage()];
    $failed++;
}

// Test 2: Verificar tablas existen
$requiredTables = ['game_rooms', 'players', 'congratulation_messages', 'ratings', 'notifications'];
foreach ($requiredTables as $table) {
    try {
        $stmt = $pdo->query("SELECT 1 FROM {$table} LIMIT 1");
        $tests[] = ['name' => "Tabla {$table}", 'status' => 'PASS', 'message' => 'Tabla existe'];
        $passed++;
    } catch (Exception $e) {
        $tests[] = ['name' => "Tabla {$table}", 'status' => 'FAIL', 'message' => $e->getMessage()];
        $failed++;
    }
}

// Test 3: Verificar datos iniciales
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM congratulation_messages");
    $count = $stmt->fetch()['count'];
    if ($count >= 11) {
        $tests[] = ['name' => 'Mensajes de felicitaciones', 'status' => 'PASS', 'message' => "{$count} mensajes encontrados"];
        $passed++;
    } else {
        $tests[] = ['name' => 'Mensajes de felicitaciones', 'status' => 'FAIL', 'message' => "Solo {$count} mensajes, se esperaban 11"];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'Mensajes de felicitaciones', 'status' => 'FAIL', 'message' => $e->getMessage()];
    $failed++;
}

// Test 4: Probar clases principales
try {
    $gameRoom = new GameRoom($pdo);
    $rating = new Rating($pdo);
    $notification = new Notification($pdo);
    $tests[] = ['name' => 'Clases PHP', 'status' => 'PASS', 'message' => 'Todas las clases se cargan correctamente'];
    $passed++;
} catch (Exception $e) {
    $tests[] = ['name' => 'Clases PHP', 'status' => 'FAIL', 'message' => $e->getMessage()];
    $failed++;
}

// Test 5: Crear y eliminar sala de prueba
try {
    $gameRoom = new GameRoom($pdo);
    $result = $gameRoom->createRoom('Test Player', null, 1); // 1 hora para que expire pronto
    
    if ($result['success']) {
        $roomId = $result['data']['room_id'];
        
        // Limpiar sala de prueba
        $stmt = $pdo->prepare("DELETE FROM game_rooms WHERE id = ?");
        $stmt->execute([$roomId]);
        
        $tests[] = ['name' => 'Crear/eliminar sala', 'status' => 'PASS', 'message' => 'Sala creada y eliminada exitosamente'];
        $passed++;
    } else {
        $tests[] = ['name' => 'Crear/eliminar sala', 'status' => 'FAIL', 'message' => $result['error']];
        $failed++;
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'Crear/eliminar sala', 'status' => 'FAIL', 'message' => $e->getMessage()];
    $failed++;
}

// Test 6: Verificar configuración de PHP
$requiredExtensions = ['pdo', 'pdo_mysql', 'json'];
foreach ($requiredExtensions as $ext) {
    if (extension_loaded($ext)) {
        $tests[] = ['name' => "Extensión PHP {$ext}", 'status' => 'PASS', 'message' => 'Extensión disponible'];
        $passed++;
    } else {
        $tests[] = ['name' => "Extensión PHP {$ext}", 'status' => 'FAIL', 'message' => 'Extensión no disponible'];
        $failed++;
    }
}

// Test 7: Verificar permisos de escritura (si aplica)
if (is_writable(__DIR__)) {
    $tests[] = ['name' => 'Permisos de escritura', 'status' => 'PASS', 'message' => 'Directorio escribible'];
    $passed++;
} else {
    $tests[] = ['name' => 'Permisos de escritura', 'status' => 'WARN', 'message' => 'Directorio no escribible (puede afectar logs)'];
}

// Resultado final
$result = [
    'success' => $failed === 0,
    'summary' => [
        'total' => count($tests),
        'passed' => $passed,
        'failed' => $failed
    ],
    'tests' => $tests,
    'timestamp' => date('Y-m-d H:i:s'),
    'php_version' => PHP_VERSION,
    'server_info' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'
];

echo json_encode($result, JSON_PRETTY_PRINT);
?>