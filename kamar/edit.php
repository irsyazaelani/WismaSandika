<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

$kamarId = (int) ($_GET['id'] ?? $_POST['kamar_id'] ?? 0);
$room = db_fetch_one(
    $conn,
    'SELECT k.*, kf.fasil_kamar_id
     FROM kamar k
     JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
     WHERE k.kamar_id = ?',
    'i',
    [$kamarId]
);

if (!$room) {
    ws_set_flash('Data kamar tidak ditemukan.', 'warn');
    header('Location: ' . ws_url('kamar/index.php?view=tabel'));
    exit;
}

$ctx = ws_get_global_context($conn);
$errorMsg = null;

$bangunanId = (int) ($_POST['bangunan_id'] ?? $room['bangunan_id']);
$nomorKamar = strtoupper(trim((string) ($_POST['nomor_kamar'] ?? $room['nomor_kamar'])));
$lantaiKamar = (int) ($_POST['lantai_kamar'] ?? $room['lantai_kamar']);
$namaKamar = trim((string) ($_POST['nama_kamar'] ?? $room['nama_kamar']));
$fasilKamarId = (int) ($_POST['fasil_kamar_id'] ?? $room['fasil_kamar_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($nomorKamar === '' || strlen($nomorKamar) > 10) {
        $errorMsg = 'Kode kamar wajib diisi (maksimal 10 karakter).';
    } elseif ($namaKamar === '' || strlen($namaKamar) > 50) {
        $errorMsg = 'Nama kamar wajib diisi (maksimal 50 karakter).';
    } elseif (!in_array($lantaiKamar, [1, 2], true)) {
        $errorMsg = 'Lantai kamar harus 1 atau 2.';
    } else {
        $dup = db_fetch_one(
            $conn,
            'SELECT kamar_id FROM kamar WHERE bangunan_id = ? AND lantai_kamar = ? AND nomor_kamar = ? AND kamar_id <> ?',
            'iisi',
            [$bangunanId, $lantaiKamar, $nomorKamar, $kamarId]
        );
        if ($dup) {
            $errorMsg = "Kamar {$nomorKamar} pada lantai {$lantaiKamar} gedung tersebut sudah ada.";
        }
    }

    if ($errorMsg === null) {
        $fk = db_fetch_one($conn, 'SELECT * FROM fasilitas_kamar WHERE fasil_kamar_id = ?', 'i', [$fasilKamarId]);
        $conn->begin_transaction();
        try {
            db_exec(
                $conn,
                'UPDATE kamar SET bangunan_id = ?, nomor_kamar = ?, lantai_kamar = ?, nama_kamar = ? WHERE kamar_id = ?',
                'isisi',
                [$bangunanId, $nomorKamar, $lantaiKamar, $namaKamar, $kamarId]
            );
            db_exec(
                $conn,
                'UPDATE kamar_fasil SET fasil_kamar_id = ? WHERE kamar_id = ?',
                'ii',
                [$fasilKamarId, $kamarId]
            );

            if ($fk && (int) $room['fasil_kamar_id'] !== $fasilKamarId) {
                $sewa = db_fetch_one($conn, 'SELECT penyewaan_id FROM penyewaan WHERE kamar_id = ?', 'i', [$kamarId]);
                if ($sewa) {
                    $tarif = (float) $fk['tarif_bulanan'];
                    $pm = db_fetch_one($conn, 'SELECT pembayaran_id FROM pembayaran WHERE penyewaan_id = ? LIMIT 1', 'i', [(int) $sewa['penyewaan_id']]);
                    if ($pm) {
                        $pmId = (int) $pm['pembayaran_id'];
                        db_exec($conn, 'UPDATE pembayaran SET besar_biaya = ? WHERE pembayaran_id = ?', 'di', [$tarif, $pmId]);
                        db_exec($conn, 'UPDATE lunas SET jumlah_lunas_bulanan = ? WHERE pembayaran_id = ?', 'di', [$tarif, $pmId]);
                        db_exec($conn, 'UPDATE cicilan SET besar_angsuran = ? WHERE pembayaran_id = ?', 'di', [round($tarif / 2), $pmId]);
                        db_exec($conn, 'UPDATE notifikasi SET besar_biaya = ? WHERE pembayaran_id = ?', 'di', [$tarif, $pmId]);
                    }
                }
            }

            $conn->commit();
            ws_set_flash("Data kamar {$namaKamar} berhasil diperbarui");
            header('Location: ' . ws_url("kamar/index.php?gedung={$bangunanId}&kamar_id={$kamarId}"));
            exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $errorMsg = 'Gagal mengubah data kamar: ' . $ex->getMessage();
        }
    }
}

$activeNav = 'denah';
$pageTitle = 'Ubah Data Kamar';
$pageSub = 'Mengubah data lama untuk ' . $room['nama_kamar'];
require __DIR__ . '/../layout/header.php';
?>

<section class="wisma-card" style="max-width: 620px;">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h2 class="wisma-section-title">Edit Kamar #<?= (int) $room['kamar_id'] ?></h2>
      <p class="wisma-section-sub">Ubah informasi kamar dan simpan ke database.</p>
    </div>
    <a href="<?= e(ws_url('kamar/index.php?view=tabel')) ?>" class="wisma-btn-outline">Kembali</a>
  </div>

  <?php if ($errorMsg): ?>
    <div class="wisma-alert-error mb-4" role="alert"><?= e($errorMsg) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(ws_url('kamar/edit.php')) ?>" class="flex flex-col gap-3">
    <input type="hidden" name="kamar_id" value="<?= (int) $room['kamar_id'] ?>" />

    <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
      Gedung *
      <select name="bangunan_id" required class="wisma-select">
        <?php foreach ($ctx['bangunan_list'] as $b): ?>
          <option value="<?= (int) $b['bangunan_id'] ?>" <?= $bangunanId === (int) $b['bangunan_id'] ? 'selected' : '' ?>>
            <?= e($b['nama_bangunan']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <div class="cinema-form-grid" style="margin-bottom: 0;">
      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Kode Kamar *
        <input type="text" name="nomor_kamar" required maxlength="10"
               value="<?= e($nomorKamar) ?>" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Lantai *
        <select name="lantai_kamar" required class="wisma-select">
          <option value="1" <?= $lantaiKamar === 1 ? 'selected' : '' ?>>1 (Bawah)</option>
          <option value="2" <?= $lantaiKamar === 2 ? 'selected' : '' ?>>2 (Atas)</option>
        </select>
      </label>
    </div>

    <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
      Nama Label Kamar *
      <input type="text" name="nama_kamar" required maxlength="50"
             value="<?= e($namaKamar) ?>" class="wisma-select" />
    </label>

    <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
      Tipe Fasilitas Kamar *
      <select name="fasil_kamar_id" required class="wisma-select">
        <?php foreach ($ctx['fasilitas_kamar_list'] as $f): ?>
          <option value="<?= (int) $f['fasil_kamar_id'] ?>" <?= $fasilKamarId === (int) $f['fasil_kamar_id'] ? 'selected' : '' ?>>
            <?= e($f['jenis_kamar']) ?> (<?= e(format_rupiah($f['tarif_bulanan'])) ?>/bln)
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <div class="flex justify-end gap-2 mt-3">
      <a href="<?= e(ws_url('kamar/index.php?view=tabel')) ?>" class="wisma-btn-outline">Batal</a>
      <button type="submit" class="wisma-btn-primary">Simpan Perubahan</button>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>