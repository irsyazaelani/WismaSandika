<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . ws_url('kamar/index.php'));
    exit;
}

$action = $_POST['action'] ?? 'delete_kamar';
$kamarId = (int) ($_POST['kamar_id'] ?? 0);
$redirect = (string) ($_POST['redirect'] ?? ws_url('kamar/index.php'));

if ($kamarId <= 0) {
    ws_set_flash('Kamar tidak valid.', 'warn');
    header('Location: ' . $redirect);
    exit;
}

if ($action === 'empty_kamar') {
    db_exec($conn, 'DELETE FROM penyewaan WHERE kamar_id = ?', 'i', [$kamarId]);
    ws_set_flash('Kamar dikosongkan dan siap di-booking kembali');
    header('Location: ' . $redirect);
    exit;
}

if ($action === 'empty_and_delete_user') {
    $sewaInfo = db_fetch_one(
        $conn,
        'SELECT s.penghuni_id, ph.nama AS nama_penghuni, k.nama_kamar
         FROM penyewaan s
         JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
         JOIN kamar k ON k.kamar_id = s.kamar_id
         WHERE s.kamar_id = ?',
        'i',
        [$kamarId]
    );

    if (!$sewaInfo) {
        ws_set_flash('Kamar sudah dalam kondisi kosong.', 'warn');
        header('Location: ' . $redirect);
        exit;
    }

    $penghuniId = (int) $sewaInfo['penghuni_id'];
    $conn->begin_transaction();
    try {
        db_exec($conn, 'DELETE FROM penyewaan WHERE kamar_id = ?', 'i', [$kamarId]);
        db_exec($conn, 'DELETE FROM penghuni WHERE penghuni_id = ?', 'i', [$penghuniId]);
        $conn->commit();
        ws_set_flash("Kamar {$sewaInfo['nama_kamar']} dikosongkan dan data penghuni {$sewaInfo['nama_penghuni']} berhasil dihapus");
    } catch (Throwable $ex) {
        $conn->rollback();
        ws_set_flash('Gagal mengosongkan kamar dan menghapus user: ' . $ex->getMessage(), 'warn');
    }

    header('Location: ' . $redirect);
    exit;
}

if ($action === 'delete_kamar') {
    $occ = db_fetch_one($conn, 'SELECT penyewaan_id FROM penyewaan WHERE kamar_id = ?', 'i', [$kamarId]);
    if ($occ) {
        ws_set_flash('Tidak dapat menghapus kamar yang sedang disewa penghuni', 'warn');
        header('Location: ' . $redirect);
        exit;
    }

    db_exec($conn, 'DELETE FROM kamar WHERE kamar_id = ?', 'i', [$kamarId]);
    ws_set_flash('Kamar kosong berhasil dihapus');
    header('Location: ' . $redirect);
    exit;
}

header('Location: ' . $redirect);
exit;