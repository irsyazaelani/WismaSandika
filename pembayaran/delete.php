<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . ws_url('pembayaran/index.php'));
    exit;
}

$pembayaranId = (int) ($_POST['pembayaran_id'] ?? 0);
$redirect = (string) ($_POST['redirect'] ?? ws_url('pembayaran/index.php'));

if ($pembayaranId <= 0) {
    ws_set_flash('Tagihan pembayaran tidak valid.', 'warn');
    header('Location: ' . $redirect);
    exit;
}

db_exec($conn, 'DELETE FROM pembayaran WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
ws_set_flash("Tagihan pembayaran #{$pembayaranId} berhasil dihapus");

header('Location: ' . $redirect);
exit;