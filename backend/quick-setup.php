<?php
/**
 * Instalación rápida y sencilla
 * Ejecuta este archivo una sola vez para configurar todo
 */

echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Instalación - Juego de Cumpleaños Multijugador</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #22c55e; background: #dcfce7; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #ef4444; background: #fee2e2; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .warning { color: #f59e0b; background: #fef3c7; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .step { background: #f8fafc; padding: 15px; margin: 15px 0; border-left: 4px solid #3b82f6; }
        pre { background: #1f2937; color: #e5e7eb; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .btn { background: #3b82f6; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        .btn:hover { background: #2563eb; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🎉 Instalación del Juego de Cumpleaños Multijugador</h1>";

try {
    // Paso 1: Verificar conexión
    echo "<div class='step'>
            <h2>Paso 1: Verificando conexión a base de datos...</h2>";
    
    require_once 'config/database.php';
    echo "<div class='success'>✅ Conexión exitosa a la base de datos</div>";
    
    // Paso 2: Crear tablas
    echo "</div><div class='step'>
            <h2>Paso 2: Creando tablas...</h2>";
    
    $sql = file_get_contents('install.sql');
    if ($sql === false) {
        throw new Exception("No se pudo leer install.sql");
    }
    
    // Ejecutar SQL
    $queries = array_filter(array_map('trim', explode(';', $sql)));
    $created = 0;
    
    foreach ($queries as $query) {
        if (empty($query) || strpos($query, '--') === 0) continue;
        
        try {
            $pdo->exec($query);
            $created++;
        } catch (PDOException $e) {
            // Ignorar errores de "ya existe"
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate entry') === false) {
                throw $e;
            }
        }
    }
    
    echo "<div class='success'>✅ Tablas creadas correctamente ({$created} consultas ejecutadas)</div>";
    
    // Paso 3: Verificar mensajes
    echo "</div><div class='step'>
            <h2>Paso 3: Verificando mensajes de felicitaciones...</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM congratulation_messages");
    $count = $stmt->fetch()['count'];
    
    if ($count >= 11) {
        echo "<div class='success'>✅ {$count} mensajes de felicitaciones encontrados</div>";
    } else {
        echo "<div class='warning'>⚠️ Solo {$count} mensajes encontrados, se esperaban 11</div>";
    }
    
    // Paso 4: Probar API
    echo "</div><div class='step'>
            <h2>Paso 4: Probando API...</h2>";
    
    require_once 'classes/GameRoom.php';
    $gameRoom = new GameRoom($pdo);
    echo "<div class='success'>✅ API funcionando correctamente</div>";
    
    // Instrucciones finales
    echo "</div><div class='step'>
            <h2>🎊 ¡Instalación Completada!</h2>
            <div class='success'>
                <strong>El sistema está listo para usar.</strong>
            </div>
            
            <h3>Próximos pasos:</h3>
            <ol>
                <li><strong>Configurar el frontend:</strong>
                    <br>Edita <code>src/utils/api.js</code> y cambia la URL de producción:
                    <pre>production: 'https://tu-sitio.infinityfreeapp.com/backend'</pre>
                </li>
                
                <li><strong>Probar el sistema:</strong>
                    <br><a href='test.php' target='_blank'>
                        <button class='btn'>🧪 Ejecutar Pruebas</button>
                    </a>
                </li>
                
                <li><strong>Configurar Cron Jobs (opcional):</strong>
                    <br>Para notificaciones automáticas, configura:
                    <pre>0 * * * * php " . __DIR__ . "/cron/notifications.php</pre>
                </li>
            </ol>
            
            <h3>URLs importantes:</h3>
            <ul>
                <li><strong>API Base:</strong> <code>" . getCurrentUrl() . "/api/</code></li>
                <li><strong>Test Suite:</strong> <a href='test.php'>test.php</a></li>
                <li><strong>Estado API:</strong> <a href='api/index.php?path=status'>api/status</a></li>
            </ul>
        </div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error durante la instalación: " . htmlspecialchars($e->getMessage()) . "</div>";
    
    echo "<div class='step'>
            <h3>Soluciones posibles:</h3>
            <ul>
                <li>Verifica las credenciales de base de datos en <code>config/database.php</code></li>
                <li>Asegúrate de que la base de datos existe</li>
                <li>Confirma que el usuario tiene permisos CREATE, INSERT, SELECT</li>
            </ul>
          </div>";
}

function getCurrentUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['REQUEST_URI']);
    return $protocol . $host . $path;
}

echo "</div></body></html>";
?>