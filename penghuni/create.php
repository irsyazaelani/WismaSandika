<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

$ctx = ws_get_global_context($conn);
$errorMsg = null;

$vacantRooms = db_fetch_all(
    $conn,
    'SELECT k.kamar_id, k.nama_kamar, fk.jenis_kamar, fk.tarif_bulanan
     FROM kamar k
     JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
     JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
     LEFT JOIN penyewaan s ON s.kamar_id = k.kamar_id
     WHERE s.penyewaan_id IS NULL
     ORDER BY k.bangunan_id, k.lantai_kamar, k.nomor_kamar'
);

$nama = trim((string) ($_POST['nama'] ?? ''));
$asalKota = trim((string) ($_POST['asal_kota'] ?? 'Bogor'));
$noTelfon = trim((string) ($_POST['no_telfon'] ?? ''));
$noOrtu = trim((string) ($_POST['no_telfon_orang_tua'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? 'password123');
$laundry = isset($_POST['laundry']) ? 'Laundry' : null;

$kamarId = (int) ($_POST['kamar_id'] ?? 0);
$waktuSewa = (string) ($_POST['waktu_sewa'] ?? '6 Bulan');
$jenisBayar = ($_POST['jenis_bayar'] ?? 'Cicilan') === 'Lunas' ? 'Lunas' : 'Cicilan';
$alamatPembayaran = trim((string) ($_POST['alamat_pembayaran'] ?? 'Transfer Rekening Bu Novi'));
$tenggatPembayaran = trim((string) ($_POST['tenggat_pembayaran'] ?? '2026-12-10'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($nama === '' || strlen($nama) < 2) {
        $errorMsg = 'Nama lengkap penghuni wajib diisi minimal 2 karakter.';
    } elseif ($noTelfon === '') {
        $errorMsg = 'Nomor telepon penghuni wajib diisi.';
    } elseif ($noOrtu === '') {
        $errorMsg = 'Nomor telepon orang tua / wali wajib diisi.';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Email valid wajib diisi.';
    } elseif (strlen($password) < 4) {
        $errorMsg = 'Kata sandi minimal 4 karakter.';
    } else {
        $dupEmail = db_fetch_one($conn, 'SELECT penghuni_id FROM penghuni WHERE LOWER(email) = LOWER(?)', 's', [$email]);
        if ($dupEmail) {
            $errorMsg = "Email {$email} sudah digunakan penghuni lain.";
        }
        if ($kamarId > 0) {
            $occ = db_fetch_one($conn, 'SELECT penyewaan_id FROM penyewaan WHERE kamar_id = ?', 'i', [$kamarId]);
            if ($occ) {
                $errorMsg = 'Kamar yang dipilih sudah terisi.';
            }
        }
    }

    if ($errorMsg === null) {
        $allowedDurasi = ['1 Bulan', '3 Bulan', '6 Bulan', '1 Tahun'];
        if (!in_array($waktuSewa, $allowedDurasi, true)) {
            $waktuSewa = '6 Bulan';
        }
        if ($asalKota === '') $asalKota = 'Bogor';
        if ($alamatPembayaran === '') $alamatPembayaran = 'Transfer Rekening Bu Novi';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tenggatPembayaran)) {
            $tenggatPembayaran = date('Y-m-d', strtotime('+10 days'));
        }

        $conn->begin_transaction();
        try {
            $res = db_exec(
                $conn,
                'INSERT INTO penghuni (nama, asal_kota, no_telfon_orang_tua, no_telfon, email, password)
                 VALUES (?, ?, ?, ?, ?, ?)',
                'ssssss',
                [$nama, $asalKota, $noOrtu, $noTelfon, $email, $password]
            );
            $newPid = $res['insert_id'];

            db_exec(
                $conn,
                'INSERT INTO layanan_tambahan (penghuni_id, laundry) VALUES (?, ?)',
                'is',
                [$newPid, $laundry]
            );

            if ($kamarId > 0) {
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
                if ($km) {
                    $tarifBulanan = (float) $km['tarif_bulanan'];
                    $bulanSewa = ws_durasi_bulan($waktuSewa);
                    $tarif = $tarifBulanan * $bulanSewa;
                    $dp = ($bulanSewa === 1) ? round($tarifBulanan / 2) : $tarifBulanan;
                    $startIso = date('Y-m-d');
                    $endIso = hitung_tanggal_berakhir($startIso, $waktuSewa);

                    $sewaRes = db_exec(
                        $conn,
                        'INSERT INTO penyewaan (penghuni_id, kamar_id, waktu_sewa, tanggal_mulai, tanggal_berakhir)
                         VALUES (?, ?, ?, ?, ?)',
                        'iisss',
                        [$newPid, $kamarId, $waktuSewa, $startIso, $endIso]
                    );
                    $sewaId = $sewaRes['insert_id'];

                    $payRes = db_exec(
                        $conn,
                        'INSERT INTO pembayaran (penyewaan_id, alamat_pembayaran, besar_biaya) VALUES (?, ?, ?)',
                        'isd',
                        [$sewaId, $alamatPembayaran, $tarif]
                    );
                    $payId = $payRes['insert_id'];

                    if ($jenisBayar === 'Lunas') {
                        db_exec($conn, 'INSERT INTO lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES (?, ?)', 'id', [$payId, $tarif]);
                    } else {
                        db_exec($conn, 'INSERT INTO cicilan (pembayaran_id, besar_angsuran) VALUES (?, ?)', 'id', [$payId, $dp]);
                    }
                    db_exec($conn, 'INSERT INTO notifikasi (pembayaran_id, tenggat_pembayaran, besar_biaya) VALUES (?, ?, ?)', 'isd', [$payId, $tenggatPembayaran, $tarif]);
                }
            }

            $conn->commit();
            ws_set_flash("Penghuni {$nama} berhasil ditambahkan");
            header('Location: ' . ws_url('penghuni/index.php'));
            exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $errorMsg = 'Gagal menyimpan data penghuni: ' . $ex->getMessage();
        }
    }
}

$activeNav = 'home';
$pageTitle = 'Tambah Penghuni Baru';
$pageSub = 'Form tambah penghuni dan penempatan kamar sewa';
require __DIR__ . '/../layout/header.php';
?>

<section class="wisma-card" style="max-width: 720px;">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h2 class="wisma-section-title">Form Tambah Penghuni</h2>
      <p class="wisma-section-sub">Semua kolom bertanda (*) wajib diisi.</p>
    </div>
    <a href="<?= e(ws_url('penghuni/index.php')) ?>" class="wisma-btn-outline">Kembali</a>
  </div>

  <?php if ($errorMsg): ?>
    <div class="wisma-alert-error mb-4" role="alert"><?= e($errorMsg) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(ws_url('penghuni/create.php')) ?>" class="flex flex-col gap-3">
    <div class="cinema-form-grid" style="margin-bottom: 0;">
      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Nama Lengkap *
        <input type="text" name="nama" required maxlength="100" value="<?= e($nama) ?>"
               placeholder="Masukkan nama lengkap" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Asal Kota *
        <input type="text" name="asal_kota" required maxlength="80" value="<?= e($asalKota) ?>"
               placeholder="Bogor" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        No. Telepon Penghuni *
        <input type="text" name="no_telfon" required maxlength="15" value="<?= e($noTelfon) ?>"
               placeholder="0821..." class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        No. Telepon Orang Tua / Wali *
        <input type="text" name="no_telfon_orang_tua" required maxlength="15" value="<?= e($noOrtu) ?>"
               placeholder="0811..." class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Email *
        <input type="email" name="email" required maxlength="120" value="<?= e($email) ?>"
               placeholder="nama@wismasandika.id" class="wisma-select" />
      </label>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Kata Sandi *
        <input type="text" name="password" required maxlength="120" value="<?= e($password) ?>"
               class="wisma-select" />
      </label>
    </div>

    <label class="cinema-laundry-check" style="margin-top: 4px;">
      <input type="checkbox" name="laundry" value="1" <?= $laundry === 'Laundry' ? 'checked' : '' ?> />
      <span>Aktifkan Layanan Laundry Bulanan</span>
    </label>

    <div style="border-top: 1px solid var(--border); padding-top: 12px;">
      <div class="text-[13px] font-bold mb-2">Penempatan Kamar &amp; Tagihan (Opsional)</div>
      <div class="cinema-form-grid" style="margin-bottom: 0;">
        <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
          Pilih Kamar Kosong
          <select name="kamar_id" class="wisma-select">
            <option value="0">-- Belum Menempati Kamar --</option>
            <?php foreach ($vacantRooms as $vr): ?>
              <option value="<?= (int) $vr['kamar_id'] ?>" <?= $kamarId === (int) $vr['kamar_id'] ? 'selected' : '' ?>>
                <?= e($vr['nama_kamar']) ?> · <?= e($vr['jenis_kamar']) ?> (<?= e(format_rupiah($vr['tarif_bulanan'])) ?>)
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
          Skema Pembayaran
          <select name="jenis_bayar" class="wisma-select">
            <option value="Cicilan" <?= $jenisBayar === 'Cicilan' ? 'selected' : '' ?>>Cicilan</option>
            <option value="Lunas" <?= $jenisBayar === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
          </select>
        </label>

        <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
          Tenggat Pembayaran
          <input type="date" name="tenggat_pembayaran" value="<?= e($tenggatPembayaran) ?>" class="wisma-select" />
        </label>
      </div>
    </div>

    <div class="flex justify-end gap-2 mt-4">
      <a href="<?= e(ws_url('penghuni/index.php')) ?>" class="wisma-btn-outline">Batal</a>
      <button type="submit" class="wisma-btn-primary">Simpan Penghuni</button>
    </div>
  </form>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>