<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . ws_url('penghuni/index.php'));
    exit;
}

$penghuniId = (int) ($_POST['penghuni_id'] ?? 0);
if ($penghuniId <= 0) {
    ws_set_flash('Penghuni tidak valid.', 'warn');
    header('Location: ' . ws_url('penghuni/index.php'));
    exit;
}

$target = db_fetch_one($conn, 'SELECT nama FROM penghuni WHERE penghuni_id = ?', 'i', [$penghuniId]);
if (!$target) {
    ws_set_flash('Data penghuni tidak ditemukan.', 'warn');
    header('Location: ' . ws_url('penghuni/index.php'));
    exit;
}

db_exec($conn, 'DELETE FROM penghuni WHERE penghuni_id = ?', 'i', [$penghuniId]);
ws_set_flash('Penghuni ' . $target['nama'] . ' beserta data sewanya berhasil dihapus');

header('Location: ' . ws_url('penghuni/index.php'));
exit;