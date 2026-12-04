<?php
$host     = 'aws-1-ap-southeast-1.pooler.supabase.com';
$port     = '6543';
$dbname   = 'postgres';
$user     = 'postgres.lggkwmzmapkqxkvirfyo';
$password = 'g3g3_G3m1nk_cuy';

$dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode=require";

try {
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}




