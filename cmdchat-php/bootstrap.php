<?php
// /opt/cmdchat-php/bootstrap.php
declare(strict_types=1);

spl_autoload_register(function ($class) {
    $prefix = 'Src\\';
    $baseDir = __DIR__ . '/src/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, $len));
    $file = $baseDir . $relative . '.php';
    if (file_exists($file)) require $file;
});

$dsn  = getenv('CMDCHAT_DSN')  ?: 'mysql:host=127.0.0.1;dbname=cmdchat;charset=utf8mb4';
$user = getenv('CMDCHAT_DBUSER') ?: 'cmdchat';
$pass = getenv('CMDCHAT_DBPASS') ?: 'cmdchat';

$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_PERSISTENT         => false,
]);

// Repositories
$userRepo    = new Src\Repository\PdoUserRepository($pdo);
$messageRepo = new Src\Repository\PdoMessageRepository($pdo);
$fileRepo    = new Src\Repository\PdoFileRepository($pdo);

// Service
$chatService = new Src\Service\ChatService($userRepo, $messageRepo, $fileRepo);

/**
 * Helper: read JSON from STDIN and decode.
 */
function read_json_stdin(): array {
    $raw = stream_get_contents(STDIN);
    if ($raw === false || trim($raw) === '') return [];
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    return $data;
}
