<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

$ctx = ws_get_global_context($conn);
$errorMsg = null;

$bangunanId = (int) ($_POST['bangunan_id'] ?? 2);
$nomorKamar = strtoupper(trim((string) ($_POST['nomor_kamar'] ?? '')));
$lantaiKamar = (int) ($_POST['lantai_kamar'] ?? 1);
$fasilKamarId = (int) ($_POST['fasil_kamar_id'] ?? 1);
$customNama = trim((string) ($_POST['nama_kamar'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($bangunanId <= 0) {
        $errorMsg = 'Pilih gedung yang valid.';
    } elseif ($nomorKamar === '' || strlen($nomorKamar) > 10) {
        $errorMsg = 'Kode / nomor kamar wajib diisi (maksimal 10 karakter).';
    } elseif (!in_array($lantaiKamar, [1, 2], true)) {
        $errorMsg = 'Lantai kamar harus 1 (Bawah) atau 2 (Atas).';
    } else {
        $dup = db_fetch_one(
            $conn,
            'SELECT kamar_id FROM kamar WHERE bangunan_id = ? AND lantai_kamar = ? AND nomor_kamar = ?',
            'iis',
            [$bangunanId, $lantaiKamar, $nomorKamar]
        );
        if ($dup) {
            $errorMsg = "Kamar {$nomorKamar} pada lantai {$lantaiKamar} gedung tersebut sudah terdaftar.";
        }
    }

    if ($errorMsg === null) {
        $gedungPrefix = $bangunanId <= 2 ? 'G1' : 'G2';
        $lantaiLabel = $lantaiKamar >= 2 ? 'Atas' : 'Bawah';
        $namaKamar = $customNama !== '' ? $customNama : "{$gedungPrefix} - {$lantaiLabel} - {$nomorKamar}";

        $conn->begin_transaction();
        try {
            $res = db_exec(
                $conn,
                'INSERT INTO kamar (bangunan_id, nomor_kamar, lantai_kamar, nama_kamar) VALUES (?, ?, ?, ?)',
                'isis',
                [$bangunanId, $nomorKamar, $lantaiKamar, $namaKamar]
            );
            $newKamarId = $res['insert_id'];
            db_exec(
                $conn,
                'INSERT INTO kamar_fasil (kamar_id, fasil_kamar_id) VALUES (?, ?)',
                'ii',
                [$newKamarId, $fasilKamarId]
            );
            $conn->commit();
            ws_set_flash("Kamar {$namaKamar} ditambahkan");
            header('Location: ' . ws_url("kamar/index.php?gedung={$bangunanId}&kamar_id={$newKamarId}"));
            exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $errorMsg = 'Gagal menyimpan kamar baru: ' . $ex->getMessage();
        }
    }
}

$activeNav = 'denah';
$pageTitle = 'Tambah Kamar Baru';
$pageSub = 'Form tambah data kamar & tipe fasilitas';
require __DIR__ . '/../layout/header.php';
?>

<section class="wisma-card" style="max-width: 620px;">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h2 class="wisma-section-title">Form Tambah Kamar</h2>
      <p class="wisma-section-sub">Lengkapi detail kamar baru yang akan ditambahkan ke basis data.</p>
    </div>
    <a href="<?= e(ws_url('kamar/index.php?view=tabel')) ?>" class="wisma-btn-outline">Kembali</a>
  </div>

  <?php if ($errorMsg): ?>
    <div class="wisma-alert-error mb-4" role="alert"><?= e($errorMsg) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(ws_url('kamar/create.php')) ?>" class="flex flex-col gap-3">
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
        <input type="text" name="nomor_kamar" required maxlength="10" placeholder="Misal: U"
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
      Nama Label Kamar (Opsional — otomatis dibuat jika dikosongkan)
      <input type="text" name="nama_kamar" maxlength="50" placeholder="Contoh: G1 - Bawah - U"
             value="<?= e($customNama) ?>" class="wisma-select" />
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
      <button type="submit" class="wisma-btn-primary">Simpan Kamar</button>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>