<?php

declare(strict_types=1);

function loadEnvFile(string $path): array
{
    if (!is_file($path) || !is_readable($path)) {
        return [];
    }

    $vars = [];
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return [];
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        if (str_starts_with($trimmed, 'export ')) {
            $trimmed = trim(substr($trimmed, 7));
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            continue;
        }

        $key = trim($parts[0]);
        $value = trim($parts[1]);

        if ($key === '') {
            continue;
        }

        // Hapus kutip pembungkus jika ada
        $len = strlen($value);
        if ($len >= 2) {
            $first = $value[0];
            $last = $value[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $vars[$key] = $value;
    }

    return $vars;
}

function getDbConfig(string $key, array $envFileVars, ?string $default = null): ?string
{
    $sysVal = getenv($key);
    if ($sysVal !== false && $sysVal !== '') {
        return $sysVal;
    }

    if (array_key_exists($key, $envFileVars) && $envFileVars[$key] !== '') {
        return $envFileVars[$key];
    }

    return $default;
}

$envFileVars = loadEnvFile(__DIR__ . '/../.env');

$host = getDbConfig('DB_HOST', $envFileVars);
$port = getDbConfig('DB_PORT', $envFileVars, '6543');
$dbname = getDbConfig('DB_NAME', $envFileVars, 'postgres');
$user = getDbConfig('DB_USER', $envFileVars);
$password = getDbConfig('DB_PASS', $envFileVars);

if (!$host || !$user || $password === null || $password === '') {
    http_response_code(500);
    error_log('Konfigurasi database (.env / environment) belum lengkap.');
    exit('Konfigurasi database belum lengkap.');
}

$dsn = sprintf(
    'pgsql:host=%s;port=%s;dbname=%s;sslmode=require',
    $host,
    $port,
    $dbname
);

try {
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Koneksi PDO PostgreSQL gagal: ' . $e->getMessage());
    exit('Koneksi database gagal.');
}
