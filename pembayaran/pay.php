<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . ws_url('pembayaran/index.php'));
    exit;
}

$pembayaranId = (int) ($_POST['pembayaran_id'] ?? 0);
$payAction = $_POST['pay_action'] ?? 'lunasi';
$nominalBayar = (float) ($_POST['nominal_bayar'] ?? 0);
$redirect = (string) ($_POST['redirect'] ?? ws_url('pembayaran/index.php'));

$pm = db_fetch_one(
    $conn,
    'SELECT pm.*, c.besar_angsuran
     FROM pembayaran pm
     LEFT JOIN cicilan c ON c.pembayaran_id = pm.pembayaran_id
     WHERE pm.pembayaran_id = ?',
    'i',
    [$pembayaranId]
);

if (!$pm) {
    ws_set_flash('Tagihan pembayaran tidak ditemukan.', 'warn');
    header('Location: ' . $redirect);
    exit;
}

$besarBiaya = (float) $pm['besar_biaya'];
$conn->begin_transaction();
try {
    if ($payAction === 'lunasi') {
        db_exec($conn, 'DELETE FROM cicilan WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
        $existingLunas = db_fetch_one($conn, 'SELECT pembayaran_id FROM lunas WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
        if ($existingLunas) {
            db_exec($conn, 'UPDATE lunas SET jumlah_lunas_bulanan = ? WHERE pembayaran_id = ?', 'di', [$besarBiaya, $pembayaranId]);
        } else {
            db_exec($conn, 'INSERT INTO lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES (?, ?)', 'id', [$pembayaranId, $besarBiaya]);
        }
        $conn->commit();
        ws_set_flash('Pembayaran lunas via Transfer Rekening Bu Novi');
    } else {
        $cur = (float) ($pm['besar_angsuran'] ?? 0);
        $stepAmount = $nominalBayar > 0 ? $nominalBayar : round($besarBiaya / 2);
        $next = min($besarBiaya, $cur + $stepAmount);

        if ($next >= $besarBiaya) {
            db_exec($conn, 'DELETE FROM cicilan WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
            $existingLunas = db_fetch_one($conn, 'SELECT pembayaran_id FROM lunas WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
            if ($existingLunas) {
                db_exec($conn, 'UPDATE lunas SET jumlah_lunas_bulanan = ? WHERE pembayaran_id = ?', 'di', [$besarBiaya, $pembayaranId]);
            } else {
                db_exec($conn, 'INSERT INTO lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES (?, ?)', 'id', [$pembayaranId, $besarBiaya]);
            }
            $conn->commit();
            ws_set_flash('Pembayaran lunas via Transfer Rekening Bu Novi');
        } else {
            if ($pm['besar_angsuran'] !== null) {
                db_exec($conn, 'UPDATE cicilan SET besar_angsuran = ? WHERE pembayaran_id = ?', 'di', [$next, $pembayaranId]);
            } else {
                db_exec($conn, 'INSERT INTO cicilan (pembayaran_id, besar_angsuran) VALUES (?, ?)', 'id', [$pembayaranId, $next]);
            }
            $conn->commit();
            ws_set_flash('Cicilan masuk (terbayar ' . number_format($next, 0, ',', '.') . ')');
        }
    }
} catch (Throwable $ex) {
    $conn->rollback();
    ws_set_flash('Gagal memproses pembayaran: ' . $ex->getMessage(), 'warn');
}

header('Location: ' . $redirect);
exit;