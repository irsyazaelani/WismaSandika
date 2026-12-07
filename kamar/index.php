<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirectGedung = (int) ($_POST['redirect_gedung'] ?? 1);
    $redirectKamar = (int) ($_POST['redirect_kamar'] ?? 1);
    $redirectFilter = (string) ($_POST['redirect_filter'] ?? 'semua');

    if ($action === 'toggle_fasil') {
        $kamarId = (int) ($_POST['kamar_id'] ?? 0);
        $newFasilId = (int) ($_POST['fasil_kamar_id'] ?? 1);
        $fk = db_fetch_one($conn, 'SELECT * FROM fasilitas_kamar WHERE fasil_kamar_id = ?', 'i', [$newFasilId]);
        $kmTarget = db_fetch_one($conn, 'SELECT nama_kamar FROM kamar WHERE kamar_id = ?', 'i', [$kamarId]);
        if ($kamarId > 0 && $fk && $kmTarget) {
            $conn->begin_transaction();
            try {
                db_exec($conn, 'UPDATE kamar_fasil SET fasil_kamar_id = ? WHERE kamar_id = ?', 'ii', [$newFasilId, $kamarId]);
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
                $conn->commit();
                ws_set_flash('Tipe fasilitas ' . $kmTarget['nama_kamar'] . ' diperbarui ke ' . $fk['jenis_kamar']);
            } catch (Throwable $ex) {
                $conn->rollback();
                ws_set_flash('Gagal mengubah tipe kamar: ' . $ex->getMessage(), 'warn');
            }
        }
        $customRedirect = trim((string) ($_POST['redirect'] ?? ''));
        if ($customRedirect !== '' && strpos($customRedirect, '/') === 0 && strpos($customRedirect, '//') !== 0) {
            header('Location: ' . $customRedirect);
            exit;
        }
        header('Location: ' . ws_url("kamar/index.php?gedung={$redirectGedung}&filter={$redirectFilter}&kamar_id={$kamarId}"));
        exit;
    }

    if ($action === 'assign_resident') {
        $kamarId = (int) ($_POST['kamar_id'] ?? 0);
        $assignMode = ($_POST['assign_mode'] ?? 'new') === 'existing' ? 'existing' : 'new';
        $waktuSewa = (string) ($_POST['waktu_sewa'] ?? '1 Bulan');
        $jenisBayar = ($_POST['jenis_bayar'] ?? 'Cicilan') === 'Lunas' ? 'Lunas' : 'Cicilan';
        $customBiaya = (float) ($_POST['besar_biaya'] ?? 0);
        $cicilanAwal = (float) ($_POST['besar_angsuran_awal'] ?? 0);
        $tenggatBayar = trim((string) ($_POST['tenggat_pembayaran'] ?? '2026-12-10'));
        $laundry = isset($_POST['laundry']) ? 'Laundry' : null;

        $allowedDurasi = ['1 Bulan', '3 Bulan', '6 Bulan', '1 Tahun'];
        if (!in_array($waktuSewa, $allowedDurasi, true)) {
            $waktuSewa = '1 Bulan';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tenggatBayar)) {
            $tenggatBayar = date('Y-m-d', strtotime('+10 days'));
        }

        $targetKamar = db_fetch_one(
            $conn,
            'SELECT k.*, fk.jenis_kamar, fk.tarif_bulanan
             FROM kamar k
             JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
             JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
             WHERE k.kamar_id = ?',
            'i',
            [$kamarId]
        );

        if (!$targetKamar) {
            ws_set_flash('Kamar tidak ditemukan.', 'warn');
            header('Location: ' . ws_url("kamar/index.php?gedung={$redirectGedung}"));
            exit;
        }

        $bulanSewa = ws_durasi_bulan($waktuSewa);
        $tarif = $customBiaya > 0 ? $customBiaya : ((float) $targetKamar['tarif_bulanan'] * $bulanSewa);
        $startIso = date('Y-m-d');
        $endIso = hitung_tanggal_berakhir($startIso, $waktuSewa);

        if ($assignMode === 'new') {
            $newNama = trim((string) ($_POST['new_nama'] ?? ''));
            $newAsal = trim((string) ($_POST['new_asal'] ?? 'Bogor')) ?: 'Bogor';
            $newHp = trim((string) ($_POST['new_hp'] ?? '')) ?: '0821000099';
            $newOrtu = trim((string) ($_POST['new_ortu'] ?? '')) ?: '0811000099';

            if (strlen($newNama) < 2) {
                ws_set_flash('Masukkan nama lengkap pengisi kost baru.', 'warn');
                header('Location: ' . ws_url("kamar/index.php?gedung={$redirectGedung}&filter={$redirectFilter}&kamar_id={$kamarId}"));
                exit;
            }

            $occ = db_fetch_one($conn, 'SELECT penyewaan_id FROM penyewaan WHERE kamar_id = ?', 'i', [$kamarId]);
            if ($occ) {
                ws_set_flash("Kamar {$targetKamar['nama_kamar']} sudah terisi.", 'warn');
                header('Location: ' . ws_url("kamar/index.php?gedung={$redirectGedung}&filter={$redirectFilter}&kamar_id={$kamarId}"));
                exit;
            }

            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $newNama) ?: 'penghuni');
            $slug = substr($slug, 0, 14) . random_int(100, 999);
            $email = $slug . '@wismasandika.id';

            $conn->begin_transaction();
            try {
                $phRes = db_exec(
                    $conn,
                    'INSERT INTO penghuni (nama, asal_kota, no_telfon_orang_tua, no_telfon, email, password)
                     VALUES (?, ?, ?, ?, ?, \'password123\')',
                    'sssss',
                    [$newNama, $newAsal, $newOrtu, $newHp, $email]
                );
                $penghuniId = $phRes['insert_id'];
                db_exec($conn, 'INSERT INTO layanan_tambahan (penghuni_id, laundry) VALUES (?, ?)', 'is', [$penghuniId, $laundry]);

                $sewaRes = db_exec(
                    $conn,
                    'INSERT INTO penyewaan (penghuni_id, kamar_id, waktu_sewa, tanggal_mulai, tanggal_berakhir)
                     VALUES (?, ?, ?, ?, ?)',
                    'iisss',
                    [$penghuniId, $kamarId, $waktuSewa, $startIso, $endIso]
                );
                $sewaId = $sewaRes['insert_id'];

                $dp = max(0.0, min($tarif, $cicilanAwal));
                $effJenis = ($jenisBayar === 'Lunas' || $dp >= $tarif) ? 'Lunas' : 'Cicilan';

                $payRes = db_exec(
                    $conn,
                    'INSERT INTO pembayaran (penyewaan_id, alamat_pembayaran, besar_biaya)
                     VALUES (?, \'Transfer Rekening Bu Novi\', ?)',
                    'id',
                    [$sewaId, $tarif]
                );
                $payId = $payRes['insert_id'];

                if ($effJenis === 'Lunas') {
                    db_exec($conn, 'INSERT INTO lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES (?, ?)', 'id', [$payId, $tarif]);
                } else {
                    db_exec($conn, 'INSERT INTO cicilan (pembayaran_id, besar_angsuran) VALUES (?, ?)', 'id', [$payId, $dp]);
                }
                db_exec($conn, 'INSERT INTO notifikasi (pembayaran_id, tenggat_pembayaran, besar_biaya) VALUES (?, ?, ?)', 'isd', [$payId, $tenggatBayar, $tarif]);

                $conn->commit();
                ws_set_flash("{$newNama} ditambahkan ke kamar {$targetKamar['nama_kamar']} ({$effJenis})");
            } catch (Throwable $ex) {
                $conn->rollback();
                ws_set_flash('Gagal menempatkan penghuni: ' . $ex->getMessage(), 'warn');
            }
        } else {
            $penghuniId = (int) ($_POST['penghuni_id'] ?? 0);
            $occ = db_fetch_one($conn, 'SELECT penyewaan_id FROM penyewaan WHERE kamar_id = ? AND penghuni_id <> ?', 'ii', [$kamarId, $penghuniId]);
            if ($occ) {
                ws_set_flash("Kamar {$targetKamar['nama_kamar']} sudah terisi.", 'warn');
                header('Location: ' . ws_url("kamar/index.php?gedung={$redirectGedung}&filter={$redirectFilter}&kamar_id={$kamarId}"));
                exit;
            }

            $conn->begin_transaction();
            try {
                $existingLay = db_fetch_one($conn, 'SELECT layananplus_id FROM layanan_tambahan WHERE penghuni_id = ?', 'i', [$penghuniId]);
                if ($existingLay) {
                    db_exec($conn, 'UPDATE layanan_tambahan SET laundry = ? WHERE penghuni_id = ?', 'si', [$laundry, $penghuniId]);
                } else {
                    db_exec($conn, 'INSERT INTO layanan_tambahan (penghuni_id, laundry) VALUES (?, ?)', 'is', [$penghuniId, $laundry]);
                }

                db_exec($conn, 'DELETE FROM penyewaan WHERE penghuni_id = ?', 'i', [$penghuniId]);

                $sewaRes = db_exec(
                    $conn,
                    'INSERT INTO penyewaan (penghuni_id, kamar_id, waktu_sewa, tanggal_mulai, tanggal_berakhir)
                     VALUES (?, ?, ?, ?, ?)',
                    'iisss',
                    [$penghuniId, $kamarId, $waktuSewa, $startIso, $endIso]
                );
                $sewaId = $sewaRes['insert_id'];

                $dp = max(0.0, min($tarif, $cicilanAwal));
                $effJenis = ($jenisBayar === 'Lunas' || $dp >= $tarif) ? 'Lunas' : 'Cicilan';

                $payRes = db_exec(
                    $conn,
                    'INSERT INTO pembayaran (penyewaan_id, alamat_pembayaran, besar_biaya)
                     VALUES (?, \'Transfer Rekening Bu Novi\', ?)',
                    'id',
                    [$sewaId, $tarif]
                );
                $payId = $payRes['insert_id'];

                if ($effJenis === 'Lunas') {
                    db_exec($conn, 'INSERT INTO lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES (?, ?)', 'id', [$payId, $tarif]);
                } else {
                    db_exec($conn, 'INSERT INTO cicilan (pembayaran_id, besar_angsuran) VALUES (?, ?)', 'id', [$payId, $dp]);
                }
                db_exec($conn, 'INSERT INTO notifikasi (pembayaran_id, tenggat_pembayaran, besar_biaya) VALUES (?, ?, ?)', 'isd', [$payId, $tenggatBayar, $tarif]);

                $conn->commit();
                ws_set_flash("Kamar {$targetKamar['nama_kamar']} ({$targetKamar['jenis_kamar']}) berhasil disewakan ({$waktuSewa})");
            } catch (Throwable $ex) {
                $conn->rollback();
                ws_set_flash('Gagal menempatkan penghuni: ' . $ex->getMessage(), 'warn');
            }
        }

        header('Location: ' . ws_url("kamar/index.php?gedung={$redirectGedung}&filter={$redirectFilter}&kamar_id={$kamarId}"));
        exit;
    }
}

$ctx = ws_get_global_context($conn);

$allKamar = db_fetch_all(
    $conn,
    'SELECT k.*, b.nama_bangunan, b.alamat,
            fk.fasil_kamar_id, fk.furnitur, fk.jenis_kamar, fk.kamar_mandi, fk.tarif_bulanan,
            s.penyewaan_id, s.penghuni_id, s.waktu_sewa, s.tanggal_mulai, s.tanggal_berakhir,
            ph.nama AS nama_penghuni, ph.no_telfon AS telp_penghuni
     FROM kamar k
     JOIN bangunan b ON b.bangunan_id = k.bangunan_id
     JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
     JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
     LEFT JOIN penyewaan s ON s.kamar_id = k.kamar_id
     LEFT JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
     ORDER BY k.bangunan_id ASC, k.lantai_kamar DESC, k.nomor_kamar ASC'
);

$kamarById = [];
foreach ($allKamar as $km) {
    $kamarById[(int) $km['kamar_id']] = $km;
}

$requestedKamarId = isset($_GET['kamar_id']) ? (int) $_GET['kamar_id'] : 0;
if ($requestedKamarId > 0 && isset($kamarById[$requestedKamarId])) {
    $selectedKamar = $kamarById[$requestedKamarId];
    $selectedBangunanId = isset($_GET['gedung']) ? (int) $_GET['gedung'] : (int) $selectedKamar['bangunan_id'];
} else {
    $selectedBangunanId = isset($_GET['gedung']) ? (int) $_GET['gedung'] : 1;
    $selectedKamar = null;
    foreach ($allKamar as $km) {
        if ((int) $km['bangunan_id'] === $selectedBangunanId && empty($km['penyewaan_id'])) {
            $selectedKamar = $km;
            break;
        }
    }
    if (!$selectedKamar) {
        foreach ($allKamar as $km) {
            if ((int) $km['bangunan_id'] === $selectedBangunanId) {
                $selectedKamar = $km;
                break;
            }
        }
    }
    if (!$selectedKamar && !empty($allKamar)) {
        $selectedKamar = $allKamar[0];
        $selectedBangunanId = (int) $selectedKamar['bangunan_id'];
    }
}

$filterTipe = $_GET['filter'] ?? 'semua';
if (!in_array($filterTipe, ['semua', 'kosong', 'AC', 'Non-AC'], true)) {
    $filterTipe = 'semua';
}
$viewMode = ($_GET['view'] ?? 'denah') === 'tabel' ? 'tabel' : 'denah';
$tableSearch = trim((string) ($_GET['q'] ?? ''));

$okupansiGedung = db_fetch_all($conn, 'SELECT * FROM v_ringkasan_okupansi_gedung');
$fasilitasBersamaAll = db_fetch_all($conn, 'SELECT * FROM fasilitas_bersama');
$fasilBersamaByBangunan = [];
foreach ($fasilitasBersamaAll as $fb) {
    $fasilBersamaByBangunan[(int) $fb['bangunan_id']] = $fb;
}

$pengelolaanRows = db_fetch_all(
    $conn,
    'SELECT pg.bangunan_id, pt.nama, pt.no_telfon
     FROM pengelolaan pg
     JOIN petugas pt ON pt.petugas_id = pg.petugas_id
     ORDER BY pg.bangunan_id ASC, pt.petugas_id ASC'
);
$petugasByBangunan = [];
foreach ($pengelolaanRows as $pr) {
    $petugasByBangunan[(int) $pr['bangunan_id']][] = $pr['nama'] . ' (' . $pr['no_telfon'] . ')';
}

$allPenghuniList = db_fetch_all(
    $conn,
    'SELECT p.penghuni_id, p.nama, k.nama_kamar
     FROM penghuni p
     LEFT JOIN penyewaan s ON s.penghuni_id = p.penghuni_id
     LEFT JOIN kamar k ON k.kamar_id = s.kamar_id
     ORDER BY p.penghuni_id ASC'
);

$activeNav = 'denah';
$pageTitle = $ctx['total_kamar'] . ' Kamar';
$pageSub = 'Pilih kamar per gedung';

require __DIR__ . '/../layout/header.php';
?>

<div class="flex flex-wrap items-center justify-between gap-2">
  <div class="flex items-center gap-1 rounded-full border border-[var(--border)] bg-[var(--card)] p-1">
    <a href="<?= e(ws_url("kamar/index.php?view=denah&gedung={$selectedBangunanId}&filter={$filterTipe}&kamar_id=" . (int) ($selectedKamar['kamar_id'] ?? 1))) ?>"
       class="cursor-pointer rounded-full border-0 px-3.5 py-1.5 text-[12px] font-semibold transition-colors <?= $viewMode === 'denah' ? 'bg-[var(--fy-700)] text-white' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
      Denah Kursi
    </a>
    <a href="<?= e(ws_url("kamar/index.php?view=tabel&gedung={$selectedBangunanId}&filter={$filterTipe}")) ?>"
       class="cursor-pointer rounded-full border-0 px-3.5 py-1.5 text-[12px] font-semibold transition-colors <?= $viewMode === 'tabel' ? 'bg-[var(--fy-700)] text-white' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
      Tabel Data (CRUD)
    </a>
  </div>

  <?php if ($viewMode === 'tabel'): ?>
    <a href="<?= e(ws_url('kamar/create.php')) ?>"
       class="fy-focus fy-primary inline-flex cursor-pointer items-center gap-1.5 rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold">
      <?= ws_icon('plus', 'h-4 w-4') ?>
      Tambah Kamar (Form)
    </a>
  <?php endif; ?>
</div>

<?php if ($viewMode === 'tabel'):
  $filteredTableRooms = array_values(array_filter($allKamar, function ($km) use ($selectedBangunanId, $filterTipe, $tableSearch) {
      if (isset($_GET['gedung']) && (int) $_GET['gedung'] > 0 && (int) $km['bangunan_id'] !== $selectedBangunanId) {
          return false;
      }
      $isOcc = !empty($km['penyewaan_id']);
      $isAC = ($km['jenis_kamar'] === 'AC');
      if ($filterTipe === 'kosong' && $isOcc) return false;
      if ($filterTipe === 'AC' && !$isAC) return false;
      if ($filterTipe === 'Non-AC' && $isAC) return false;
      if ($tableSearch !== '') {
          $q = strtolower($tableSearch);
          $hay = strtolower($km['nama_kamar'] . ' ' . $km['nama_bangunan'] . ' ' . ($km['nama_penghuni'] ?? ''));
          if (strpos($hay, $q) === false) return false;
      }
      return true;
  }));
?>
  <section class="wisma-card flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="wisma-section-title">Daftar Data Kamar (<?= count($filteredTableRooms) ?>)</h2>
        <p class="wisma-section-sub">Menampilkan data kamar dalam tabel dengan aksi Tambah, Edit, dan Hapus</p>
      </div>
      <form method="get" action="<?= e(ws_url('kamar/index.php')) ?>" class="flex flex-wrap items-center gap-2">
        <input type="hidden" name="view" value="tabel" />
        <select name="gedung" class="wisma-select" style="width: auto;">
          <option value="0" <?= !isset($_GET['gedung']) || (int) $_GET['gedung'] === 0 ? 'selected' : '' ?>>Semua Gedung</option>
          <?php foreach ($okupansiGedung as $g): ?>
            <option value="<?= (int) $g['bangunan_id'] ?>" <?= (isset($_GET['gedung']) && (int) $_GET['gedung'] === (int) $g['bangunan_id']) ? 'selected' : '' ?>>
              <?= e($g['nama_bangunan']) ?> (<?= (int) $g['kosong'] ?> kosong)
            </option>
          <?php endforeach; ?>
        </select>
        <select name="filter" class="wisma-select" style="width: auto;">
          <option value="semua" <?= $filterTipe === 'semua' ? 'selected' : '' ?>>Semua Tipe</option>
          <option value="kosong" <?= $filterTipe === 'kosong' ? 'selected' : '' ?>>Hanya Kosong</option>
          <option value="AC" <?= $filterTipe === 'AC' ? 'selected' : '' ?>>AC</option>
          <option value="Non-AC" <?= $filterTipe === 'Non-AC' ? 'selected' : '' ?>>Non-AC</option>
        </select>
        <input type="text" name="q" value="<?= e($tableSearch) ?>" placeholder="Cari kamar / penghuni..." class="wisma-select" style="width: 180px;" />
        <button type="submit" class="wisma-btn-outline">Filter</button>
      </form>
    </div>

    <div class="wisma-table-wrap rounded-[16px] border border-[var(--border)]">
      <table class="wisma-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Nama Kamar</th>
            <th>Gedung</th>
            <th>Lantai</th>
            <th>Tipe &amp; Tarif</th>
            <th>Status</th>
            <th>Penghuni</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($filteredTableRooms)): ?>
            <tr>
              <td colspan="8" class="text-center text-[var(--muted-foreground)] p-8">Tidak ada data kamar sesuai filter.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($filteredTableRooms as $km):
              $isOcc = !empty($km['penyewaan_id']);
            ?>
              <tr>
                <td class="tabular-nums font-semibold">#<?= (int) $km['kamar_id'] ?></td>
                <td class="font-bold"><?= e($km['nama_kamar']) ?></td>
                <td><?= e($km['nama_bangunan']) ?></td>
                <td>Lantai <?= (int) $km['lantai_kamar'] ?> (<?= (int) $km['lantai_kamar'] >= 2 ? 'Atas' : 'Bawah' ?>)</td>
                <td>
                  <span class="font-semibold"><?= e($km['jenis_kamar']) ?></span>
                  <span class="text-[11.5px] text-[var(--muted-foreground)]"> · <?= e(format_rupiah($km['tarif_bulanan'])) ?></span>
                </td>
                <td>
                  <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold <?= $isOcc ? 'bg-[var(--muted)] text-[var(--muted-foreground)]' : 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]' ?>">
                    <?= $isOcc ? 'Terisi' : 'Kosong' ?>
                  </span>
                </td>
                <td>
                  <?php if ($isOcc):
                    $tblSisa = hitung_sisa_hari($km['tanggal_berakhir']);
                  ?>
                    <?= e($km['nama_penghuni']) ?> (<?= e($km['waktu_sewa']) ?>)
                    <?php if ($tblSisa < 0): ?>
                      <div class="text-[11px] font-semibold text-[var(--fy-rose)]">Lewat <?= abs($tblSisa) ?> hari</div>
                    <?php elseif ($tblSisa <= 7): ?>
                      <div class="text-[11px] font-semibold text-[var(--fy-amber)]">Habis dalam <?= $tblSisa ?> hari</div>
                    <?php endif; ?>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td>
                  <div class="wisma-action-group">
                    <a href="<?= e(ws_url('kamar/index.php?kamar_id=' . (int) $km['kamar_id'])) ?>" class="wisma-btn-sm">
                      Denah 3D
                    </a>
                    <a href="<?= e(ws_url('kamar/edit.php?id=' . (int) $km['kamar_id'])) ?>" class="wisma-btn-sm is-primary">
                      <?= ws_icon('edit', 'h-3 w-3') ?> Edit
                    </a>
                    <?php if ($isOcc):
                      $tblSisa = hitung_sisa_hari($km['tanggal_berakhir']);
                      $tblWaUrl = null;
                      if ($tblSisa <= 3) {
                          $tglTblIndo = format_tanggal_indo($km['tanggal_berakhir']);
                          $msgTbl = $tblSisa < 0
                              ? "Halo {$km['nama_penghuni']}, masa sewa kamar {$km['nama_kamar']} sudah berakhir pada {$tglTblIndo} (" . abs($tblSisa) . " hari lewat). Mohon konfirmasi ke Bu Novi."
                              : ($tblSisa === 0
                                  ? "Halo {$km['nama_penghuni']}, masa sewa kamar {$km['nama_kamar']} berakhir hari ini ({$tglTblIndo}). Mohon konfirmasi perpanjangan."
                                  : "Halo {$km['nama_penghuni']}, masa sewa kamar {$km['nama_kamar']} akan habis dalam {$tblSisa} hari ({$tglTblIndo}). Mohon konfirmasi perpanjangan.");
                          $tblWaUrl = ws_wa_link($km['telp_penghuni'] ?? '', $msgTbl);
                      }
                    ?>
                      <?php if ($tblWaUrl): ?>
                        <a href="<?= e($tblWaUrl) ?>" target="_blank" rel="noreferrer" class="wisma-btn-sm is-primary">
                          Kirim WA
                        </a>
                      <?php endif; ?>
                      <form method="post" action="<?= e(ws_url('kamar/delete.php')) ?>" style="margin:0;"
                            onsubmit="return confirm('Kosongkan kamar <?= e($km['nama_kamar']) ?>? Data penyewaan dan pembayaran penghuni pada kamar ini akan ikut dihapus.');">
                        <input type="hidden" name="action" value="empty_kamar" />
                        <input type="hidden" name="kamar_id" value="<?= (int) $km['kamar_id'] ?>" />
                        <input type="hidden" name="redirect" value="<?= e(ws_url('kamar/index.php?view=tabel&gedung=' . (int) ($_GET['gedung'] ?? 0) . '&filter=' . $filterTipe)) ?>" />
                        <button type="submit" class="wisma-btn-sm is-danger">Kosongkan</button>
                      </form>
                      <?php if (hitung_sisa_hari($km['tanggal_berakhir']) < 0): ?>
                        <form method="post" action="<?= e(ws_url('kamar/delete.php')) ?>" style="margin:0;"
                              onsubmit="return confirm('Masa sewa sudah lewat. Kosongkan kamar <?= e($km['nama_kamar']) ?> DAN hapus data penghuni <?= e($km['nama_penghuni']) ?> secara permanen?');">
                          <input type="hidden" name="action" value="empty_and_delete_user" />
                          <input type="hidden" name="kamar_id" value="<?= (int) $km['kamar_id'] ?>" />
                          <input type="hidden" name="redirect" value="<?= e(ws_url('kamar/index.php?view=tabel&gedung=' . (int) ($_GET['gedung'] ?? 0) . '&filter=' . $filterTipe)) ?>" />
                          <button type="submit" class="wisma-btn-sm is-danger">Kosongkan &amp; Hapus User</button>
                        </form>
                      <?php endif; ?>
                    <?php else: ?>
                      <form method="post" action="<?= e(ws_url('kamar/delete.php')) ?>" style="margin:0;"
                            onsubmit="return confirm('Yakin ingin menghapus kamar <?= e($km['nama_kamar']) ?> secara permanen?');">
                        <input type="hidden" name="action" value="delete_kamar" />
                        <input type="hidden" name="kamar_id" value="<?= (int) $km['kamar_id'] ?>" />
                        <input type="hidden" name="redirect" value="<?= e(ws_url('kamar/index.php?view=tabel&gedung=' . (int) ($_GET['gedung'] ?? 0) . '&filter=' . $filterTipe)) ?>" />
                        <button type="submit" class="wisma-btn-sm is-danger">
                          <?= ws_icon('trash', 'h-3 w-3') ?> Hapus
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php else:

  $gedungRooms = array_values(array_filter($allKamar, fn($k) => (int) $k['bangunan_id'] === $selectedBangunanId));
  $lantai2Rooms = array_values(array_filter($gedungRooms, fn($k) => (int) $k['lantai_kamar'] >= 2));
  $lantai1Rooms = array_values(array_filter($gedungRooms, fn($k) => (int) $k['lantai_kamar'] < 2));

  $isFrontBuilding = ($selectedBangunanId % 2 === 1);
  $floorRowsDef = $isFrontBuilding
      ? [
          ['left' => ['F', 'G'], 'right' => ['H', 'I', 'J']],
          ['left' => ['A', 'B'], 'right' => ['C', 'D', 'E']],
      ]
      : [
          ['left' => ['P', 'Q'], 'right' => ['R', 'S', 'T']],
          ['left' => ['K', 'L'], 'right' => ['M', 'N', 'O']],
      ];
  $standardLetters = array_merge($floorRowsDef[0]['left'], $floorRowsDef[0]['right'], $floorRowsDef[1]['left'], $floorRowsDef[1]['right']);

  $matchesFilter = function (?array $room) use ($filterTipe): bool {
      if (!$room) return false;
      $isOcc = !empty($room['penyewaan_id']);
      $isAC = ((int) $room['fasil_kamar_id'] === 2);
      if ($filterTipe === 'kosong' && $isOcc) return false;
      if ($filterTipe === 'AC' && !$isAC) return false;
      if ($filterTipe === 'Non-AC' && $isAC) return false;
      return true;
  };

  $renderSeat = function (?array $room, string $fallbackLetter) use ($selectedKamar, $selectedBangunanId, $filterTipe, $matchesFilter): string {
      if (!$room) {
          return '<div class="cinema-seat is-missing">' . e($fallbackLetter) . '</div>';
      }
      $isOccupied = !empty($room['penyewaan_id']);
      $isSelected = ($selectedKamar && (int) $room['kamar_id'] === (int) $selectedKamar['kamar_id']);
      $isAC = ((int) $room['fasil_kamar_id'] === 2);
      $dimmed = !$matchesFilter($room);
      $statusClass = $isOccupied ? 'is-occupied' : 'is-available';
      $title = $isOccupied
          ? "{$room['nama_kamar']} · " . ($isAC ? 'AC' : 'Non-AC') . " · Terisi ({$room['nama_penghuni']})"
          : "{$room['nama_kamar']} · " . ($isAC ? 'AC Rp 1,1 Jt' : 'Non-AC Rp 1 Jt') . ' · Kosong';
      $href = ws_url("kamar/index.php?gedung={$selectedBangunanId}&filter={$filterTipe}&kamar_id=" . (int) $room['kamar_id'] . '#detail-kamar');
      return '<a href="' . e($href) . '" title="' . e($title) . '" class="cinema-seat ' . $statusClass . ($isSelected ? ' is-selected' : '') . ($dimmed ? ' is-dimmed' : '') . '">'
           . '<span class="cinema-seat-code">' . e($room['nomor_kamar']) . '</span>'
           . '<span class="cinema-seat-tag">' . ($isAC ? 'AC' : 'Non') . '</span>'
           . '</a>';
  };
?>
  <div class="cinema-workspace">

    <section class="wisma-card cinema-map-card">
      <div class="cinema-head-row">
        <div>
          <h2 class="wisma-section-title" style="margin-bottom: 2px;">Denah Kamar</h2>
          <p class="wisma-section-sub" style="margin-bottom: 0;">Pilih kamar untuk melihat detail dan statusnya.</p>
        </div>
        <div class="cinema-stats-pill"><?= (int) $ctx['kosong_count'] ?>/<?= (int) $ctx['total_kamar'] ?> Kosong</div>
      </div>

      <div class="cinema-gedung-tabs" role="tablist" aria-label="Pilih Gedung">
        <?php foreach ($okupansiGedung as $b):
          $bId = (int) $b['bangunan_id'];
          $isTabActive = ($selectedBangunanId === $bId);
        ?>
          <a href="<?= e(ws_url("kamar/index.php?gedung={$bId}&filter={$filterTipe}")) ?>"
             role="tab" aria-selected="<?= $isTabActive ? 'true' : 'false' ?>"
             class="cinema-gedung-tab <?= $isTabActive ? 'is-active' : '' ?>">
            <span class="cinema-gedung-name">Gedung <?= e($b['nama_bangunan']) ?></span>
            <span class="cinema-gedung-count"><?= (int) $b['kosong'] ?>/<?= (int) $b['total_kamar'] ?> Kosong</span>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="wisma-chips-row" style="margin-top: 10px;">
        <?php
        $chips = [
            'semua' => 'Semua Tipe',
            'kosong' => 'Hanya Kosong',
            'AC' => 'AC (Rp 1,1 Jt)',
            'Non-AC' => 'Non-AC (Rp 1 Jt)',
        ];
        foreach ($chips as $cKey => $cLabel):
          $kamarParam = $selectedKamar ? '&kamar_id=' . (int) $selectedKamar['kamar_id'] : '';
        ?>
          <a href="<?= e(ws_url("kamar/index.php?gedung={$selectedBangunanId}&filter={$cKey}{$kamarParam}")) ?>"
             class="wisma-chip-btn <?= $filterTipe === $cKey ? 'is-active' : '' ?>">
            <?= e($cLabel) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <?php foreach ([['num' => 2, 'label' => 'Lantai 2 (Atas)', 'rooms' => $lantai2Rooms], ['num' => 1, 'label' => 'Lantai 1 (Bawah)', 'rooms' => $lantai1Rooms]] as $fl):
        $byLetter = [];
        $extraRooms = [];
        foreach ($fl['rooms'] as $r) {
            if (in_array($r['nomor_kamar'], $standardLetters, true)) {
                $byLetter[$r['nomor_kamar']] = $r;
            } else {
                $extraRooms[] = $r;
            }
        }
      ?>
        <div class="cinema-floor-block">
          <div class="cinema-floor-label">
            <span><?= e($fl['label']) ?> — <?= count($fl['rooms']) ?> Kamar</span>
            <span class="cinema-floor-hint">Pilih kamar</span>
          </div>
          <div style="display: flex; flex-direction: column; gap: 8px;">
            <?php foreach ($floorRowsDef as $rowDef): ?>
              <div class="cinema-row-grid">
                <div class="cinema-wing-group is-two-left">
                  <?php foreach ($rowDef['left'] as $ltr): ?>
                    <?= $renderSeat($byLetter[$ltr] ?? null, $ltr) ?>
                  <?php endforeach; ?>
                </div>
                <div class="cinema-aisle">LORONG</div>
                <div class="cinema-wing-group">
                  <?php foreach ($rowDef['right'] as $ltr): ?>
                    <?= $renderSeat($byLetter[$ltr] ?? null, $ltr) ?>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>

            <?php if (!empty($extraRooms)): ?>
              <div style="display: flex; flex-wrap: wrap; gap: 6px; padding-top: 4px; border-top: 1px dashed var(--border);">
                <?php foreach ($extraRooms as $exRoom): ?>
                  <div style="width: 56px;"><?= $renderSeat($exRoom, $exRoom['nomor_kamar']) ?></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <div class="cinema-legend">
        <span class="cinema-legend-item"><i class="cinema-dot is-available"></i> Kosong (Bisa Booking)</span>
        <span class="cinema-legend-item"><i class="cinema-dot is-selected"></i> Dipilih</span>
        <span class="cinema-legend-item"><i class="cinema-dot is-occupied"></i> Terisi Penghuni</span>
      </div>
    </section>

    <?php if ($selectedKamar):
      $selOcc = !empty($selectedKamar['penyewaan_id']);
      $selFb = $fasilBersamaByBangunan[(int) $selectedKamar['bangunan_id']] ?? null;
      $selFasilId = (int) $selectedKamar['fasil_kamar_id'];
      $toggleToFasilId = ($selFasilId === 2) ? 1 : 2;
    ?>
      <section id="detail-kamar" class="wisma-card cinema-detail-card">
        <div class="cinema-detail-header">
          <div>
            <span class="cinema-detail-badge">
              <?= e($selectedKamar['nama_bangunan']) ?> · Lantai <?= (int) $selectedKamar['lantai_kamar'] ?> (<?= (int) $selectedKamar['lantai_kamar'] >= 2 ? 'Atas' : 'Bawah' ?>)
            </span>
            <h3 class="wisma-section-title" style="margin-top: 4px; margin-bottom: 2px;">
              <?= e($selectedKamar['nama_kamar']) ?>
            </h3>
            <p class="wisma-section-sub" style="margin-bottom: 0;">
              <?= e($selectedKamar['jenis_kamar']) ?> · <?= e($selectedKamar['furnitur']) ?> · <?= e($selectedKamar['kamar_mandi']) ?>
            </p>
          </div>
          <div class="cinema-price-tag">
            <span><?= e(format_rupiah($selectedKamar['tarif_bulanan'])) ?></span>
            <small>/bulan</small>
          </div>
        </div>

        <?php
        $d3_room_name = $selectedKamar['nama_kamar'];
        $d3_jenis = $selectedKamar['jenis_kamar'];
        $d3_tarif_label = format_rupiah($selectedKamar['tarif_bulanan']) . '/bln';
        $d3_status_label = $selOcc ? "Terisi ({$selectedKamar['nama_penghuni']})" : 'Kosong · Siap Huni';
        $d3_height = 0;
        require __DIR__ . '/../layout/denah_3d_widget.php';
        ?>

        <?php if ($selFb): ?>
          <div class="cinema-shared-strip" style="margin-top: 12px;">
            <strong><?= e($selectedKamar['nama_bangunan']) ?>:</strong>
            <?= e($selFb['wi_fi']) ?>, <?= e($selFb['dapur']) ?>, <?= e($selFb['kulkas']) ?>, <?= e($selFb['layanan_keamanan']) ?>
            <?php if (!empty($petugasByBangunan[(int) $selectedKamar['bangunan_id']])): ?>
              <div style="margin-top: 4px;">
                <strong>Penjaga &amp; Kebersihan:</strong>
                <?= e(implode(', ', $petugasByBangunan[(int) $selectedKamar['bangunan_id']])) ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="cinema-role-box is-admin">
          <div class="cinema-role-title">Pengelolaan Kamar · <?= e($ctx['pengelola']['nama'] ?? 'Bu Novi') ?></div>

          <?php if ($selOcc):
            $occSisaHari = hitung_sisa_hari($selectedKamar['tanggal_berakhir']);
            $occWaUrl = null;
            if ($occSisaHari <= 3) {
                $tglOccIndo = format_tanggal_indo($selectedKamar['tanggal_berakhir']);
                $msgOcc = $occSisaHari < 0
                    ? "Halo {$selectedKamar['nama_penghuni']}, masa sewa kamar {$selectedKamar['nama_kamar']} di Wisma Sandika sudah berakhir pada {$tglOccIndo} (" . abs($occSisaHari) . " hari lewat). Mohon konfirmasi perpanjangan atau pengosongan kamar ke Bu Novi."
                    : ($occSisaHari === 0
                        ? "Halo {$selectedKamar['nama_penghuni']}, masa sewa kamar {$selectedKamar['nama_kamar']} berakhir hari ini ({$tglOccIndo}). Mohon konfirmasi perpanjangan sewa ke Bu Novi."
                        : "Halo {$selectedKamar['nama_penghuni']}, masa sewa kamar {$selectedKamar['nama_kamar']} akan habis dalam {$occSisaHari} hari ({$tglOccIndo}). Silakan hubungi Bu Novi untuk perpanjangan.");
                $occWaUrl = ws_wa_link($selectedKamar['telp_penghuni'] ?? '', $msgOcc);
            }
          ?>
            <div class="cinema-admin-occ">
              <p>
                Ditempati oleh <strong><?= e($selectedKamar['nama_penghuni']) ?></strong> · Sewa
                <strong><?= e($selectedKamar['waktu_sewa']) ?></strong> (habis <?= e(format_tanggal_indo($selectedKamar['tanggal_berakhir'])) ?>)
                <?php if ($occSisaHari < 0): ?>
                  <br><strong style="color: var(--fy-rose);">Masa sewa sudah lewat <?= abs($occSisaHari) ?> hari — Admin berhak mengosongkan kamar &amp; menghapus data user.</strong>
                <?php elseif ($occSisaHari <= 7): ?>
                  <br><strong style="color: var(--fy-amber);">Akan habis dalam <?= $occSisaHari ?> hari.</strong>
                <?php endif; ?>
              </p>
              <div class="cinema-btn-row">
                <?php if ($occWaUrl): ?>
                  <a href="<?= e($occWaUrl) ?>" target="_blank" rel="noreferrer" class="wisma-btn-primary" style="padding: 8px 15px; font-size: 12.5px;">
                    Kirim WA (H-3)
                  </a>
                <?php endif; ?>
                <form method="post" action="<?= e(ws_url('kamar/index.php')) ?>" style="margin:0;">
                  <input type="hidden" name="action" value="toggle_fasil" />
                  <input type="hidden" name="kamar_id" value="<?= (int) $selectedKamar['kamar_id'] ?>" />
                  <input type="hidden" name="fasil_kamar_id" value="<?= $toggleToFasilId ?>" />
                  <input type="hidden" name="redirect_gedung" value="<?= $selectedBangunanId ?>" />
                  <input type="hidden" name="redirect_filter" value="<?= e($filterTipe) ?>" />
                  <button type="submit" class="wisma-btn-outline">
                    Ubah ke <?= $selFasilId === 2 ? 'Non-AC' : 'AC' ?>
                  </button>
                </form>

                <a href="<?= e(ws_url('kamar/edit.php?id=' . (int) $selectedKamar['kamar_id'])) ?>" class="wisma-btn-outline">
                  Edit Kamar
                </a>

                <form method="post" action="<?= e(ws_url('kamar/delete.php')) ?>" style="margin:0;"
                      onsubmit="return confirm('Kosongkan kamar <?= e($selectedKamar['nama_kamar']) ?>? Data penyewaan dan tagihan kamar ini akan dihapus.');">
                  <input type="hidden" name="action" value="empty_kamar" />
                  <input type="hidden" name="kamar_id" value="<?= (int) $selectedKamar['kamar_id'] ?>" />
                  <input type="hidden" name="redirect" value="<?= e(ws_url("kamar/index.php?gedung={$selectedBangunanId}&filter={$filterTipe}&kamar_id=" . (int) $selectedKamar['kamar_id'])) ?>" />
                  <button type="submit" class="wisma-btn-danger">Kosongkan Kamar</button>
                </form>

                <?php if ($occSisaHari < 0): ?>
                  <form method="post" action="<?= e(ws_url('kamar/delete.php')) ?>" style="margin:0;"
                        onsubmit="return confirm('Masa sewa sudah lewat. Kosongkan kamar <?= e($selectedKamar['nama_kamar']) ?> DAN hapus data penghuni <?= e($selectedKamar['nama_penghuni']) ?> secara permanen?');">
                    <input type="hidden" name="action" value="empty_and_delete_user" />
                    <input type="hidden" name="kamar_id" value="<?= (int) $selectedKamar['kamar_id'] ?>" />
                    <input type="hidden" name="redirect" value="<?= e(ws_url("kamar/index.php?gedung={$selectedBangunanId}&filter={$filterTipe}&kamar_id=" . (int) $selectedKamar['kamar_id'])) ?>" />
                    <button type="submit" class="wisma-btn-danger">Kosongkan &amp; Hapus User</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>

          <?php else: ?>
            <div class="cinema-admin-occ" style="display: flex; flex-direction: column; gap: 12px;">
              <p style="margin: 0;">Status kamar saat ini <strong>Kosong (Siap Sewa)</strong>.</p>
              <div class="cinema-btn-row">
                <form method="post" action="<?= e(ws_url('kamar/index.php')) ?>" style="margin:0;">
                  <input type="hidden" name="action" value="toggle_fasil" />
                  <input type="hidden" name="kamar_id" value="<?= (int) $selectedKamar['kamar_id'] ?>" />
                  <input type="hidden" name="fasil_kamar_id" value="<?= $toggleToFasilId ?>" />
                  <input type="hidden" name="redirect_gedung" value="<?= $selectedBangunanId ?>" />
                  <input type="hidden" name="redirect_filter" value="<?= e($filterTipe) ?>" />
                  <button type="submit" class="wisma-btn-outline">
                    Ubah Tipe ke <?= $selFasilId === 2 ? 'Non-AC (1 Jt)' : 'AC (1,1 Jt)' ?>
                  </button>
                </form>

                <a href="<?= e(ws_url('kamar/edit.php?id=' . (int) $selectedKamar['kamar_id'])) ?>" class="wisma-btn-outline">
                  Edit Kamar
                </a>

                <form method="post" action="<?= e(ws_url('kamar/delete.php')) ?>" style="margin:0;"
                      onsubmit="return confirm('Yakin ingin menghapus kamar <?= e($selectedKamar['nama_kamar']) ?> secara permanen?');">
                  <input type="hidden" name="action" value="delete_kamar" />
                  <input type="hidden" name="kamar_id" value="<?= (int) $selectedKamar['kamar_id'] ?>" />
                  <input type="hidden" name="redirect" value="<?= e(ws_url("kamar/index.php?gedung={$selectedBangunanId}&filter={$filterTipe}")) ?>" />
                  <button type="submit" class="wisma-btn-danger">Hapus Kamar</button>
                </form>
              </div>

              <form method="post" action="<?= e(ws_url('kamar/index.php')) ?>" style="border-top: 1px solid var(--border); padding-top: 10px;">
                <input type="hidden" name="action" value="assign_resident" />
                <input type="hidden" name="kamar_id" value="<?= (int) $selectedKamar['kamar_id'] ?>" />
                <input type="hidden" name="redirect_gedung" value="<?= $selectedBangunanId ?>" />
                <input type="hidden" name="redirect_filter" value="<?= e($filterTipe) ?>" />
                <input type="hidden" id="ws-assign-mode" name="assign_mode" value="new" />

                <div class="cinema-role-title">Tempatkan Penghuni di <?= e($selectedKamar['nama_kamar']) ?></div>

                <div class="wisma-chips-row" style="margin-bottom: 10px;">
                  <button type="button" data-assign-tab="new" class="wisma-chip-btn is-active">+ Pengisi Baru</button>
                  <button type="button" data-assign-tab="existing" class="wisma-chip-btn">Penghuni Ada</button>
                </div>

                <div id="ws-assign-new-box" class="cinema-form-grid">
                  <div>
                    <label class="wisma-label" for="new-resident-name">Nama Pengisi Kost</label>
                    <input id="new-resident-name" name="new_nama" type="text" required placeholder="Nama lengkap" class="wisma-select" />
                  </div>
                  <div>
                    <label class="wisma-label" for="new-resident-hp">No. HP Aktif</label>
                    <input id="new-resident-hp" name="new_hp" type="text" placeholder="0821..." class="wisma-select" />
                  </div>
                  <div>
                    <label class="wisma-label" for="new-resident-asal">Asal Kota</label>
                    <input id="new-resident-asal" name="new_asal" type="text" value="Bogor" placeholder="Bogor" class="wisma-select" />
                  </div>
                  <div>
                    <label class="wisma-label" for="new-resident-ortu">No. HP Wali / Ortu</label>
                    <input id="new-resident-ortu" name="new_ortu" type="text" placeholder="0811..." class="wisma-select" />
                  </div>
                </div>

                <div id="ws-assign-existing-box" style="display: none; margin-bottom: 10px;">
                  <label class="wisma-label" for="assign-penghuni">Pilih Penghuni</label>
                  <select id="assign-penghuni" name="penghuni_id" class="wisma-select">
                    <?php foreach ($allPenghuniList as $ph): ?>
                      <option value="<?= (int) $ph['penghuni_id'] ?>">
                        <?= e($ph['nama']) ?> (<?= $ph['nama_kamar'] ? e($ph['nama_kamar']) : 'Belum ada kamar' ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="cinema-form-grid">
                  <div>
                    <label class="wisma-label" for="book-durasi">Durasi Sewa</label>
                    <select id="book-durasi" name="waktu_sewa" class="wisma-select">
                      <option value="1 Bulan">1 Bulan (Bulanan)</option>
                      <option value="3 Bulan">3 Bulan</option>
                      <option value="6 Bulan">6 Bulan</option>
                      <option value="1 Tahun">1 Tahun</option>
                    </select>
                  </div>
                  <div>
                    <label class="wisma-label" for="book-bayar">Skema Pembayaran</label>
                    <select id="book-bayar" name="jenis_bayar" class="wisma-select">
                      <option value="Cicilan" selected>Cicil Bulanan / Bebas</option>
                      <option value="Lunas">Lunas Penuh</option>
                    </select>
                  </div>
                </div>

                <div class="cinema-form-grid">
                  <div>
                    <label class="wisma-label" for="book-total-biaya">Total Tagihan (Rp)</label>
                    <input id="book-total-biaya" name="besar_biaya" type="number" min="0" step="50000"
                           data-tarif="<?= (int) $selectedKamar['tarif_bulanan'] ?>"
                           value="<?= (int) $selectedKamar['tarif_bulanan'] ?>" class="wisma-select" />
                  </div>
                  <div>
                    <label class="wisma-label" for="book-tenggat">Tenggat Pembayaran</label>
                    <input id="book-tenggat" name="tenggat_pembayaran" type="date"
                           value="2026-12-10" class="wisma-select" />
                  </div>
                </div>

                <div id="ws-cicilan-awal-wrap" style="margin-bottom: 10px;">
                  <label class="wisma-label" for="book-cicilan-awal">Cicilan Awal / DP Bebas (Rp)</label>
                  <div style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                    <input id="book-cicilan-awal" name="besar_angsuran_awal" type="number" min="0" step="50000"
                           value="<?= (int) round((int) $selectedKamar['tarif_bulanan'] / 2) ?>"
                           class="wisma-select" style="flex: 1 1 140px;" />
                    <button type="button" data-dp-preset="0" class="wisma-chip-btn">DP 0</button>
                    <button type="button" data-dp-preset="300000" class="wisma-chip-btn">300rb</button>
                    <button type="button" data-dp-preset="half" class="wisma-chip-btn">50%</button>
                  </div>
                </div>

                <label class="cinema-laundry-check">
                  <input type="checkbox" name="laundry" value="1" />
                  <span>Layanan Laundry bulanan</span>
                </label>

                <button id="ws-assign-submit-btn" type="submit"
                        data-room-name="<?= e($selectedKamar['nama_kamar']) ?>"
                        class="wisma-btn-primary" style="width: 100%;">
                  Tambah &amp; Tempatkan di <?= e($selectedKamar['nama_kamar']) ?>
                </button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>