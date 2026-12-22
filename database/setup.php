<?php
declare(strict_types=1);

$envPath = dirname(__DIR__) . '/.env';
$env = [];
if (file_exists($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

$host = $env['DB_HOST'] ?? '127.0.0.1';
$port = $env['DB_PORT'] ?? '3306';
$user = $env['DB_USER'] ?? 'root';
$pass = $env['DB_PASS'] ?? '';
$dbName = $env['DB_NAME'] ?? 'acadsync_db';

$pdo = new PDO(
    "mysql:host={$host};port={$port};charset=utf8mb4",
    $user,
    $pass,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]
);

$runSqlFile = static function (PDO $pdo, string $filePath): void {
    $sql = file_get_contents($filePath);
    // Remove single-line SQL comments
    $lines = explode("\n", str_replace("\r\n", "\n", $sql));
    $clean = [];
    foreach ($lines as $line) {
        if (str_starts_with(ltrim($line), '--')) {
            continue;
        }
        $clean[] = $line;
    }
    $statements = array_filter(
        array_map('trim', explode(";\n", implode("\n", $clean))),
        static fn(string $s): bool => $s !== ''
    );
    foreach ($statements as $stmt) {
        $pdo->exec($stmt);
    }
};

$runSqlFile($pdo, __DIR__ . '/schema.sql');
$runSqlFile($pdo, __DIR__ . '/seed.sql');

$appPdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
    $user,
    $pass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$stmt = $appPdo->prepare('UPDATE users SET password = ? WHERE email = ?');
$stmt->execute([password_hash('admin123', PASSWORD_DEFAULT), 'admin@neust.edu.ph']);
$stmt->execute([password_hash('faculty123', PASSWORD_DEFAULT), 'faculty@neust.edu.ph']);

echo "Database '{$dbName}' initialized and seeded successfully.\n";
