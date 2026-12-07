<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

$pembayaranId = (int) ($_GET['id'] ?? $_POST['pembayaran_id'] ?? 0);
$bill = db_fetch_one(
    $conn,
    'SELECT pm.*, ph.nama AS nama_penghuni, k.nama_kamar,
            c.besar_angsuran, l.jumlah_lunas_bulanan, n.tenggat_pembayaran,
            CASE WHEN c.pembayaran_id IS NOT NULL AND l.pembayaran_id IS NULL THEN \'Cicilan\' ELSE \'Lunas\' END AS jenis
     FROM pembayaran pm
     JOIN penyewaan s ON s.penyewaan_id = pm.penyewaan_id
     JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
     JOIN kamar k ON k.kamar_id = s.kamar_id
     LEFT JOIN cicilan c ON c.pembayaran_id = pm.pembayaran_id
     LEFT JOIN lunas l ON l.pembayaran_id = pm.pembayaran_id
     LEFT JOIN notifikasi n ON n.pembayaran_id = pm.pembayaran_id
     WHERE pm.pembayaran_id = ?',
    'i',
    [$pembayaranId]
);

if (!$bill) {
    ws_set_flash('Data pembayaran tidak ditemukan.', 'warn');
    header('Location: ' . ws_url('pembayaran/index.php'));
    exit;
}

$ctx = ws_get_global_context($conn);
$errorMsg = null;

$alamatPembayaran = trim((string) ($_POST['alamat_pembayaran'] ?? $bill['alamat_pembayaran']));
$besarBiaya = (float) ($_POST['besar_biaya'] ?? $bill['besar_biaya']);
$jenis = ($_POST['jenis'] ?? $bill['jenis']) === 'Lunas' ? 'Lunas' : 'Cicilan';
$besarAngsuran = (float) ($_POST['besar_angsuran'] ?? ($bill['besar_angsuran'] ?? round($besarBiaya / 2)));
$tenggatPembayaran = trim((string) ($_POST['tenggat_pembayaran'] ?? ($bill['tenggat_pembayaran'] ?? '2026-12-01')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($alamatPembayaran === '') {
        $errorMsg = 'Alamat / metode pembayaran wajib diisi.';
    } elseif ($besarBiaya < 0) {
        $errorMsg = 'Besar biaya tidak boleh bernilai negatif.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tenggatPembayaran)) {
        $errorMsg = 'Tenggat pembayaran tidak valid.';
    }

    if ($errorMsg === null) {
        $conn->begin_transaction();
        try {
            db_exec(
                $conn,
                'UPDATE pembayaran SET alamat_pembayaran = ?, besar_biaya = ? WHERE pembayaran_id = ?',
                'sdi',
                [$alamatPembayaran, $besarBiaya, $pembayaranId]
            );

            if ($jenis === 'Lunas') {
                db_exec($conn, 'DELETE FROM cicilan WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
                $hasLunas = db_fetch_one($conn, 'SELECT pembayaran_id FROM lunas WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
                if ($hasLunas) {
                    db_exec($conn, 'UPDATE lunas SET jumlah_lunas_bulanan = ? WHERE pembayaran_id = ?', 'di', [$besarBiaya, $pembayaranId]);
                } else {
                    db_exec($conn, 'INSERT INTO lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES (?, ?)', 'id', [$pembayaranId, $besarBiaya]);
                }
            } else {
                db_exec($conn, 'DELETE FROM lunas WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
                $angsuranVal = max(0.0, min($besarBiaya, $besarAngsuran));
                $hasCicilan = db_fetch_one($conn, 'SELECT pembayaran_id FROM cicilan WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
                if ($hasCicilan) {
                    db_exec($conn, 'UPDATE cicilan SET besar_angsuran = ? WHERE pembayaran_id = ?', 'di', [$angsuranVal, $pembayaranId]);
                } else {
                    db_exec($conn, 'INSERT INTO cicilan (pembayaran_id, besar_angsuran) VALUES (?, ?)', 'id', [$pembayaranId, $angsuranVal]);
                }
            }

            $hasNotif = db_fetch_one($conn, 'SELECT notifikasi_id FROM notifikasi WHERE pembayaran_id = ?', 'i', [$pembayaranId]);
            if ($hasNotif) {
                db_exec(
                    $conn,
                    'UPDATE notifikasi SET tenggat_pembayaran = ?, besar_biaya = ? WHERE pembayaran_id = ?',
                    'sdi',
                    [$tenggatPembayaran, $besarBiaya, $pembayaranId]
                );
            } else {
                db_exec(
                    $conn,
                    'INSERT INTO notifikasi (pembayaran_id, tenggat_pembayaran, besar_biaya) VALUES (?, ?, ?)',
                    'isd',
                    [$pembayaranId, $tenggatPembayaran, $besarBiaya]
                );
            }

            $conn->commit();
            ws_set_flash("Data pembayaran #{$pembayaranId} berhasil diperbarui");
            header('Location: ' . ws_url('pembayaran/index.php'));
            exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $errorMsg = 'Gagal mengubah pembayaran: ' . $ex->getMessage();
        }
    }
}

$activeNav = 'tagihan';
$pageTitle = 'Ubah Data Pembayaran';
$pageSub = $bill['nama_penghuni'] . ' · ' . $bill['nama_kamar'];
require __DIR__ . '/../layout/header.php';
?>

<section class="wisma-card" style="max-width: 640px;">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h2 class="wisma-section-title">Edit Pembayaran #<?= (int) $bill['pembayaran_id'] ?></h2>
      <p class="wisma-section-sub"><?= e($bill['nama_penghuni']) ?> · <?= e($bill['nama_kamar']) ?></p>
    </div>
    <a href="<?= e(ws_url('pembayaran/index.php')) ?>" class="wisma-btn-outline">Kembali</a>
  </div>

  <?php if ($errorMsg): ?>
    <div class="wisma-alert-error mb-4" role="alert"><?= e($errorMsg) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(ws_url('pembayaran/edit.php')) ?>" class="flex flex-col gap-3">
    <input type="hidden" name="pembayaran_id" value="<?= (int) $bill['pembayaran_id'] ?>" />

    <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
      Tujuan / Alamat Pembayaran *
      <input type="text" name="alamat_pembayaran" required maxlength="100" value="<?= e($alamatPembayaran) ?>" class="wisma-select" />
    </label>

    <div class="cinema-form-grid" style="margin-bottom: 0;">
      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Total Biaya (Rp) *
        <input type="number" name="besar_biaya" required min="0" step="50000" value="<?= (int) $besarBiaya ?>" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Tenggat Pembayaran *
        <input type="date" name="tenggat_pembayaran" required value="<?= e($tenggatPembayaran) ?>" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Status Pembayaran *
        <select name="jenis" class="wisma-select">
          <option value="Lunas" <?= $jenis === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
          <option value="Cicilan" <?= $jenis === 'Cicilan' ? 'selected' : '' ?>>Cicilan</option>
        </select>
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Nominal Angsuran Masuk (jika Cicilan)
        <input type="number" name="besar_angsuran" min="0" step="50000" value="<?= (int) $besarAngsuran ?>" class="wisma-select" />
      </label>
    </div>

    <div class="flex justify-end gap-2 mt-4">
      <a href="<?= e(ws_url('pembayaran/index.php')) ?>" class="wisma-btn-outline">Batal</a>
      <button type="submit" class="wisma-btn-primary">Simpan Perubahan</button>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>