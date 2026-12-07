<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

$penghuniId = (int) ($_GET['id'] ?? $_POST['penghuni_id'] ?? 0);
$resident = db_fetch_one(
    $conn,
    'SELECT p.*, lt.laundry, s.penyewaan_id, s.kamar_id, s.waktu_sewa, s.tanggal_mulai, s.tanggal_berakhir
     FROM penghuni p
     LEFT JOIN layanan_tambahan lt ON lt.penghuni_id = p.penghuni_id
     LEFT JOIN penyewaan s ON s.penghuni_id = p.penghuni_id
     WHERE p.penghuni_id = ?',
    'i',
    [$penghuniId]
);

if (!$resident) {
    ws_set_flash('Data penghuni tidak ditemukan.', 'warn');
    header('Location: ' . ws_url('penghuni/index.php'));
    exit;
}

$ctx = ws_get_global_context($conn);
$errorMsg = null;

$availableRooms = db_fetch_all(
    $conn,
    'SELECT k.kamar_id, k.nama_kamar, fk.jenis_kamar, fk.tarif_bulanan
     FROM kamar k
     JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
     JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
     LEFT JOIN penyewaan s ON s.kamar_id = k.kamar_id
     WHERE s.penyewaan_id IS NULL OR s.penghuni_id = ?
     ORDER BY k.bangunan_id, k.lantai_kamar, k.nomor_kamar',
    'i',
    [$penghuniId]
);

$nama = trim((string) ($_POST['nama'] ?? $resident['nama']));
$asalKota = trim((string) ($_POST['asal_kota'] ?? $resident['asal_kota']));
$noTelfon = trim((string) ($_POST['no_telfon'] ?? $resident['no_telfon']));
$noOrtu = trim((string) ($_POST['no_telfon_orang_tua'] ?? $resident['no_telfon_orang_tua']));
$email = trim((string) ($_POST['email'] ?? $resident['email']));
$password = (string) ($_POST['password'] ?? $resident['password']);
$laundry = ($_SERVER['REQUEST_METHOD'] === 'POST')
    ? (isset($_POST['laundry']) ? 'Laundry' : null)
    : ($resident['laundry'] === 'Laundry' ? 'Laundry' : null);

$kamarId = (int) ($_POST['kamar_id'] ?? ($resident['kamar_id'] ?? 0));
$waktuSewa = (string) ($_POST['waktu_sewa'] ?? ($resident['waktu_sewa'] ?? '6 Bulan'));
$tanggalMulai = (string) ($_POST['tanggal_mulai'] ?? ($resident['tanggal_mulai'] ?? date('Y-m-d')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($nama === '' || strlen($nama) < 2) {
        $errorMsg = 'Nama lengkap wajib diisi minimal 2 karakter.';
    } elseif ($noTelfon === '' || $noOrtu === '') {
        $errorMsg = 'Nomor HP penghuni dan wali wajib diisi.';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Email valid wajib diisi.';
    } else {
        $dupEmail = db_fetch_one(
            $conn,
            'SELECT penghuni_id FROM penghuni WHERE LOWER(email) = LOWER(?) AND penghuni_id <> ?',
            'si',
            [$email, $penghuniId]
        );
        if ($dupEmail) {
            $errorMsg = "Email {$email} sudah digunakan oleh penghuni lain.";
        }
        if ($kamarId > 0) {
            $occ = db_fetch_one(
                $conn,
                'SELECT penyewaan_id FROM penyewaan WHERE kamar_id = ? AND penghuni_id <> ?',
                'ii',
                [$kamarId, $penghuniId]
            );
            if ($occ) {
                $errorMsg = 'Kamar yang dipilih sudah ditempati penghuni lain.';
            }
        }
    }

    if ($errorMsg === null) {
        $allowedDurasi = ['1 Bulan', '3 Bulan', '6 Bulan', '1 Tahun'];
        if (!in_array($waktuSewa, $allowedDurasi, true)) {
            $waktuSewa = '6 Bulan';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) {
            $tanggalMulai = date('Y-m-d');
        }
        $tanggalBerakhir = hitung_tanggal_berakhir($tanggalMulai, $waktuSewa);

        $conn->begin_transaction();
        try {
            db_exec(
                $conn,
                'UPDATE penghuni SET nama = ?, asal_kota = ?, no_telfon_orang_tua = ?, no_telfon = ?, email = ?, password = ? WHERE penghuni_id = ?',
                'ssssssi',
                [$nama, $asalKota ?: 'Bogor', $noOrtu, $noTelfon, $email, $password ?: 'password123', $penghuniId]
            );

            $existingLay = db_fetch_one($conn, 'SELECT layananplus_id FROM layanan_tambahan WHERE penghuni_id = ?', 'i', [$penghuniId]);
            if ($existingLay) {
                db_exec($conn, 'UPDATE layanan_tambahan SET laundry = ? WHERE penghuni_id = ?', 'si', [$laundry, $penghuniId]);
            } else {
                db_exec($conn, 'INSERT INTO layanan_tambahan (penghuni_id, laundry) VALUES (?, ?)', 'is', [$penghuniId, $laundry]);
            }

            if (!empty($resident['penyewaan_id'])) {
                if ($kamarId > 0) {
                    db_exec(
                        $conn,
                        'UPDATE penyewaan SET kamar_id = ?, waktu_sewa = ?, tanggal_mulai = ?, tanggal_berakhir = ? WHERE penyewaan_id = ?',
                        'isssi',
                        [$kamarId, $waktuSewa, $tanggalMulai, $tanggalBerakhir, (int) $resident['penyewaan_id']]
                    );
                } else {
                    db_exec($conn, 'DELETE FROM penyewaan WHERE penyewaan_id = ?', 'i', [(int) $resident['penyewaan_id']]);
                }
            } elseif ($kamarId > 0) {
                $km = db_fetch_one(
                    $conn,
                    'SELECT k.kamar_id, fk.tarif_bulanan
                     FROM kamar k
                     JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
                     JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
                     WHERE k.kamar_id = ?',
                    'i',
                    [$kamarId]
                );
                $tarifBulanan = (float) ($km['tarif_bulanan'] ?? 1000000);
                $bulanSewa = ws_durasi_bulan($waktuSewa);
                $tarif = $tarifBulanan * $bulanSewa;
                $dp = ($bulanSewa === 1) ? round($tarifBulanan / 2) : $tarifBulanan;
                $sewaRes = db_exec(
                    $conn,
                    'INSERT INTO penyewaan (penghuni_id, kamar_id, waktu_sewa, tanggal_mulai, tanggal_berakhir)
                     VALUES (?, ?, ?, ?, ?)',
                    'iisss',
                    [$penghuniId, $kamarId, $waktuSewa, $tanggalMulai, $tanggalBerakhir]
                );
                $payRes = db_exec(
                    $conn,
                    'INSERT INTO pembayaran (penyewaan_id, alamat_pembayaran, besar_biaya) VALUES (?, \'Transfer Rekening Bu Novi\', ?)',
                    'id',
                    [$sewaRes['insert_id'], $tarif]
                );
                $payId = $payRes['insert_id'];
                db_exec($conn, 'INSERT INTO cicilan (pembayaran_id, besar_angsuran) VALUES (?, ?)', 'id', [$payId, $dp]);
                db_exec($conn, 'INSERT INTO notifikasi (pembayaran_id, tenggat_pembayaran, besar_biaya) VALUES (?, ?, ?)', 'isd', [$payId, date('Y-m-d', strtotime('+10 days')), $tarif]);
            }

            $conn->commit();
            ws_set_flash("Data penghuni {$nama} berhasil diperbarui");
            header('Location: ' . ws_url('penghuni/index.php'));
            exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $errorMsg = 'Gagal mengubah data penghuni: ' . $ex->getMessage();
        }
    }
}

$activeNav = 'home';
$pageTitle = 'Ubah Data Penghuni';
$pageSub = 'Mengubah data lama untuk ' . $resident['nama'];
require __DIR__ . '/../layout/header.php';
?>

<section class="wisma-card" style="max-width: 720px;">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h2 class="wisma-section-title">Edit Penghuni #<?= (int) $resident['penghuni_id'] ?></h2>
      <p class="wisma-section-sub">Ubah profil penghuni, layanan laundry, maupun masa sewa kamar.</p>
    </div>
    <a href="<?= e(ws_url('penghuni/index.php')) ?>" class="wisma-btn-outline">Kembali</a>
  </div>

  <?php if ($errorMsg): ?>
    <div class="wisma-alert-error mb-4" role="alert"><?= e($errorMsg) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(ws_url('penghuni/edit.php')) ?>" class="flex flex-col gap-3">
    <input type="hidden" name="penghuni_id" value="<?= (int) $resident['penghuni_id'] ?>" />

    <div class="cinema-form-grid" style="margin-bottom: 0;">
      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Nama Lengkap *
        <input type="text" name="nama" required maxlength="100" value="<?= e($nama) ?>" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Asal Kota *
        <input type="text" name="asal_kota" required maxlength="80" value="<?= e($asalKota) ?>" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        No. Telepon Penghuni *
        <input type="text" name="no_telfon" required maxlength="15" value="<?= e($noTelfon) ?>" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        No. Telepon Orang Tua / Wali *
        <input type="text" name="no_telfon_orang_tua" required maxlength="15" value="<?= e($noOrtu) ?>" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Email *
        <input type="email" name="email" required maxlength="120" value="<?= e($email) ?>" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Kata Sandi *
        <input type="text" name="password" required maxlength="120" value="<?= e($password) ?>" class="wisma-select" />
      </label>
    </div>

    <label class="cinema-laundry-check" style="margin-top: 4px;">
      <input type="checkbox" name="laundry" value="1" <?= $laundry === 'Laundry' ? 'checked' : '' ?> />
      <span>Layanan Laundry Bulanan</span>
    </label>

    <div style="border-top: 1px solid var(--border); padding-top: 12px;">
      <div class="text-[13px] font-bold mb-2">Kamar &amp; Masa Sewa</div>
      <div class="cinema-form-grid" style="margin-bottom: 0;">
        <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
          Kamar Ditempati
          <select name="kamar_id" class="wisma-select">
            <option value="0">-- Kosongkan / Tanpa Kamar --</option>
            <?php foreach ($availableRooms as $ar): ?>
              <option value="<?= (int) $ar['kamar_id'] ?>" <?= $kamarId === (int) $ar['kamar_id'] ? 'selected' : '' ?>>
                <?= e($ar['nama_kamar']) ?> · <?= e($ar['jenis_kamar']) ?> (<?= e(format_rupiah($ar['tarif_bulanan'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
          Durasi Sewa
          <select name="waktu_sewa" class="wisma-select">
            <?php foreach (['1 Bulan', '3 Bulan', '6 Bulan', '1 Tahun'] as $d): ?>
              <option value="<?= e($d) ?>" <?= $waktuSewa === $d ? 'selected' : '' ?>><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
          Tanggal Mulai Sewa
          <input type="date" name="tanggal_mulai" value="<?= e($tanggalMulai) ?>" class="wisma-select" />
        </label>
      </div>
    </div>

    <div class="flex justify-end gap-2 mt-4">
      <a href="<?= e(ws_url('penghuni/index.php')) ?>" class="wisma-btn-outline">Batal</a>
      <button type="submit" class="wisma-btn-primary">Simpan Perubahan</button>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>