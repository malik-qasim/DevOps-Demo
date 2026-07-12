<?php
function env_value(string $key, string $default = ''): string
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $host = env_value('DB_HOST', 'db');
        $name = env_value('DB_NAME', 'helpdesk');
        $user = env_value('DB_USER', 'helpdesk');
        $pass = env_value('DB_PASSWORD', 'helpdesk');
        $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    return $pdo;
}
