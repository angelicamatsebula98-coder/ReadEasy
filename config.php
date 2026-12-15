<?php
// Local XAMPP defaults. For deployment, create config.local.php from its
// example and put the host's database credentials there.
$localConfig = __DIR__.'/config.local.php';
if (is_file($localConfig)) {
    $dbConfig = require $localConfig;
} else {
    $dbConfig = [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'name' => getenv('DB_NAME') ?: 'readeasy',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
    ];
}
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    global $dbConfig;
    $pdo = new PDO('mysql:host='.$dbConfig['host'].';dbname='.$dbConfig['name'].';charset=utf8mb4', $dbConfig['user'], $dbConfig['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
