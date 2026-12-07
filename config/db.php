<?php

declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!function_exists('ws_load_env')) {
    function ws_load_env(string $path): array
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
            if ($trimmed === '' || strpos($trimmed, '#') === 0) {
                continue;
            }
            $parts = explode('=', $trimmed, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $key = trim($parts[0]);
            $val = trim($parts[1]);
            if (strlen($val) >= 2) {
                $first = $val[0];
                $last = $val[strlen($val) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $val = substr($val, 1, -1);
                }
            }
            if ($key !== '') {
                $vars[$key] = $val;
            }
        }
        return $vars;
    }
}

$envVars = ws_load_env(__DIR__ . '/../.env');

$DB_HOST = getenv('DB_HOST') ?: ($envVars['DB_HOST'] ?? '127.0.0.1');
$DB_PORT = (int) (getenv('DB_PORT') ?: ($envVars['DB_PORT'] ?? '3306'));
$DB_NAME = getenv('DB_NAME') ?: ($envVars['DB_NAME'] ?? 'wisma_sandika');
$DB_USER = getenv('DB_USER') ?: ($envVars['DB_USER'] ?? 'root');
$DB_PASS = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : ($envVars['DB_PASS'] ?? '');

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    $errMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Koneksi Database Gagal · Wisma Sandika</title>
  <style>
    body { font-family: 'Inter', system-ui, sans-serif; background: #e9ebe9; color: #131a15; margin: 0; padding: 32px 16px; }
    .box { max-width: 580px; margin: 40px auto; background: #fdfdfc; border: 1px solid #e3e7e4; border-radius: 20px; padding: 24px; box-shadow: 0 10px 30px rgba(19,26,21,0.08); }
    h1 { margin: 0 0 8px; font-size: 20px; color: #1d7347; }
    p { margin: 8px 0; font-size: 14px; line-height: 1.55; }
    code { background: #f5f6f5; padding: 2px 6px; border-radius: 6px; font-size: 13px; }
    .err { background: #fdeceb; color: #c23b3b; padding: 10px 12px; border-radius: 10px; font-size: 13px; margin-top: 12px; }
  </style>
</head>
<body>
  <div class="box">
    <h1>Database Wisma Sandika Belum Terhubung</h1>
    <p>Pastikan <strong>MySQL</strong> di <strong>XAMPP Control Panel</strong> sudah berjalan (<em>Start</em>), lalu import file <code>database/wisma_sandika.sql</code> melalui <strong>phpMyAdmin</strong>.</p>
    <p>Konfigurasi aktif di <code>config/db.php</code>: Host <code>{$DB_HOST}:{$DB_PORT}</code> · Database <code>{$DB_NAME}</code> · User <code>{$DB_USER}</code>.</p>
    <div class="err">Detail error: {$errMsg}</div>
  </div>
</body>
</html>
HTML;
    exit;
}

function db_fetch_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = $conn->prepare($sql);
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

function db_fetch_one(mysqli $conn, string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_fetch_all($conn, $sql, $types, $params);
    return $rows[0] ?? null;
}

function db_exec(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = $conn->prepare($sql);
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $info = [
        'affected' => $stmt->affected_rows,
        'insert_id' => (int) $conn->insert_id,
    ];
    $stmt->close();
    return $info;
}