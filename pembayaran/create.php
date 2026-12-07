<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

$ctx = ws_get_global_context($conn);
$errorMsg = null;

$residentsWithLease = db_fetch_all(
    $conn,
    'SELECT ph.penghuni_id, ph.nama AS nama_penghuni, ph.no_telfon, ph.email,
            s.penyewaan_id, s.waktu_sewa, s.tanggal_mulai, s.tanggal_berakhir,
            k.nama_kamar, fk.jenis_kamar, fk.tarif_bulanan
     FROM penghuni ph
     LEFT JOIN penyewaan s ON s.penghuni_id = ph.penghuni_id
     LEFT JOIN kamar k ON k.kamar_id = s.kamar_id
     LEFT JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
     LEFT JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
     ORDER BY (s.penyewaan_id IS NULL) ASC, ph.penghuni_id ASC'
);

$activeLeases = array_values(array_filter($residentsWithLease, fn($r) => !empty($r['penyewaan_id'])));

$requestedSewaId = (int) ($_POST['penyewaan_id'] ?? $_GET['penyewaan_id'] ?? 0);
if ($requestedSewaId <= 0 && isset($_GET['penghuni_id'])) {
    $reqPid = (int) $_GET['penghuni_id'];
    foreach ($activeLeases as $ls) {
        if ((int) $ls['penghuni_id'] === $reqPid) {
            $requestedSewaId = (int) $ls['penyewaan_id'];
            break;
        }
    }
}

$selectedLease = null;
foreach ($activeLeases as $ls) {
    if ((int) $ls['penyewaan_id'] === $requestedSewaId) {
        $selectedLease = $ls;
        break;
    }
}
if (!$selectedLease && !empty($activeLeases)) {
    $selectedLease = $activeLeases[0];
}

$penyewaanId = (int) ($selectedLease['penyewaan_id'] ?? 0);
$alamatPembayaran = trim((string) ($_POST['alamat_pembayaran'] ?? 'Transfer Rekening Bu Novi'));
$besarBiaya = (float) ($_POST['besar_biaya'] ?? ($selectedLease['tarif_bulanan'] ?? 1000000));
$jenis = ($_POST['jenis'] ?? 'Cicilan') === 'Lunas' ? 'Lunas' : 'Cicilan';
$besarAngsuran = (float) ($_POST['besar_angsuran'] ?? round($besarBiaya / 2));
$tenggatPembayaran = trim((string) ($_POST['tenggat_pembayaran'] ?? ($selectedLease['tanggal_berakhir'] ?? date('Y-m-d', strtotime('+10 days')))));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($penyewaanId <= 0) {
        $errorMsg = 'Pilih penghuni yang sudah memiliki kamar aktif (penyewaan).';
    } elseif ($alamatPembayaran === '') {
        $errorMsg = 'Metode / alamat pembayaran wajib diisi.';
    } elseif ($besarBiaya < 0) {
        $errorMsg = 'Besar biaya tidak boleh negatif.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tenggatPembayaran)) {
        $errorMsg = 'Format tenggat pembayaran tidak valid.';
    } else {
        $validLease = db_fetch_one(
            $conn,
            'SELECT s.penyewaan_id, ph.nama AS nama_penghuni, k.nama_kamar
             FROM penyewaan s
             JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
             JOIN kamar k ON k.kamar_id = s.kamar_id
             WHERE s.penyewaan_id = ?',
            'i',
            [$penyewaanId]
        );
        if (!$validLease) {
            $errorMsg = 'Transaksi penyewaan untuk penghuni tersebut tidak ditemukan.';
        }
    }

    if ($errorMsg === null) {
        $conn->begin_transaction();
        try {
            $payRes = db_exec(
                $conn,
                'INSERT INTO pembayaran (penyewaan_id, alamat_pembayaran, besar_biaya) VALUES (?, ?, ?)',
                'isd',
                [$penyewaanId, $alamatPembayaran, $besarBiaya]
            );
            $newPayId = $payRes['insert_id'];

            if ($jenis === 'Lunas') {
                db_exec($conn, 'INSERT INTO lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES (?, ?)', 'id', [$newPayId, $besarBiaya]);
            } else {
                $angsuranVal = max(0.0, min($besarBiaya, $besarAngsuran));
                db_exec($conn, 'INSERT INTO cicilan (pembayaran_id, besar_angsuran) VALUES (?, ?)', 'id', [$newPayId, $angsuranVal]);
            }

            db_exec(
                $conn,
                'INSERT INTO notifikasi (pembayaran_id, tenggat_pembayaran, besar_biaya) VALUES (?, ?, ?)',
                'isd',
                [$newPayId, $tenggatPembayaran, $besarBiaya]
            );

            $conn->commit();
            ws_set_flash("Tagihan #{$newPayId} untuk {$validLease['nama_penghuni']} ({$validLease['nama_kamar']}) berhasil ditambahkan");
            header('Location: ' . ws_url('pembayaran/index.php'));
            exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $errorMsg = 'Gagal menambahkan tagihan: ' . $ex->getMessage();
        }
    }
}

$activeNav = 'tagihan';
$pageTitle = 'Tambah Tagihan Pembayaran';
$pageSub = 'Buat tagihan pembayaran sewa baru tersinkronisasi dengan penghuni';
require __DIR__ . '/../layout/header.php';
?>

<section class="wisma-card" style="max-width: 660px;">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h2 class="wisma-section-title">Form Tambah Tagihan</h2>
      <p class="wisma-section-sub">Pilih penghuni yang menyewa kamar — nominal biaya &amp; detail otomatis tersinkron.</p>
    </div>
    <a href="<?= e(ws_url('pembayaran/index.php')) ?>" class="wisma-btn-outline">Kembali</a>
  </div>

  <?php if ($errorMsg): ?>
    <div class="wisma-alert-error mb-4" role="alert"><?= e($errorMsg) ?></div>
  <?php endif; ?>

  <?php if (empty($activeLeases)): ?>
    <div class="wisma-alert-error mb-4">
      Belum ada penghuni yang menempati kamar. Silakan tempatkan penghuni ke kamar terlebih dahulu di menu <a href="<?= e(ws_url('kamar/index.php')) ?>" style="text-decoration: underline;">80 Kamar</a>.
    </div>
  <?php else: ?>
    <form method="post" action="<?= e(ws_url('pembayaran/create.php')) ?>" class="flex flex-col gap-3">
      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Penghuni (User) &amp; Kamar *
        <select id="pay-create-sewa" name="penyewaan_id" required class="wisma-select">
          <?php foreach ($residentsWithLease as $r):
            $hasLease = !empty($r['penyewaan_id']);
            if ($hasLease):
          ?>
              <option value="<?= (int) $r['penyewaan_id'] ?>"
                      data-nama="<?= e($r['nama_penghuni']) ?>"
                      data-telp="<?= e($r['no_telfon']) ?>"
                      data-kamar="<?= e($r['nama_kamar']) ?>"
                      data-jenis="<?= e($r['jenis_kamar']) ?>"
                      data-tarif="<?= (int) $r['tarif_bulanan'] ?>"
                      data-durasi="<?= e($r['waktu_sewa']) ?>"
                      data-berakhir="<?= e($r['tanggal_berakhir']) ?>"
                      data-berakhir-indo="<?= e(format_tanggal_indo($r['tanggal_berakhir'])) ?>"
                      <?= $penyewaanId === (int) $r['penyewaan_id'] ? 'selected' : '' ?>>
                <?= e($r['nama_penghuni']) ?> — <?= e($r['nama_kamar']) ?> (<?= e($r['jenis_kamar']) ?> · <?= e(format_rupiah($r['tarif_bulanan'])) ?>)
              </option>
            <?php else: ?>
              <option value="" disabled>
                <?= e($r['nama_penghuni']) ?> — (Belum menempati kamar)
              </option>
            <?php endif; ?>
          <?php endforeach; ?>
        </select>
      </label>

      <?php if ($selectedLease): ?>
        <div id="pay-sync-box" class="rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3.5 py-2.5 text-[12px]">
          <div class="font-bold text-[var(--foreground)]">
            User: <span id="sync-nama"><?= e($selectedLease['nama_penghuni']) ?></span>
            (<span id="sync-telp"><?= e($selectedLease['no_telfon']) ?></span>)
          </div>
          <div class="mt-0.5 text-[var(--muted-foreground)]">
            Kamar: <span id="sync-kamar"><?= e($selectedLease['nama_kamar']) ?></span> (<span id="sync-jenis"><?= e($selectedLease['jenis_kamar']) ?></span>) ·
            Sewa <span id="sync-durasi"><?= e($selectedLease['waktu_sewa']) ?></span> ·
            Habis <span id="sync-berakhir"><?= e(format_tanggal_indo($selectedLease['tanggal_berakhir'])) ?></span>
          </div>
        </div>
      <?php endif; ?>

      <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
        Tujuan / Alamat Pembayaran *
        <input type="text" name="alamat_pembayaran" required maxlength="100" value="<?= e($alamatPembayaran) ?>" class="wisma-select" />
      </label>

      <div class="cinema-form-grid" style="margin-bottom: 0;">
        <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
          Besar Biaya (Rp) *
          <input id="pay-create-biaya" type="number" name="besar_biaya" required min="0" step="50000" value="<?= (int) $besarBiaya ?>" class="wisma-select" />
        </label>

        <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
          Tenggat Pembayaran *
          <input id="pay-create-tenggat" type="date" name="tenggat_pembayaran" required value="<?= e($tenggatPembayaran) ?>" class="wisma-select" />
        </label>

        <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
          Status Pembayaran *
          <select id="pay-create-status" name="jenis" class="wisma-select">
            <option value="Cicilan" <?= $jenis === 'Cicilan' ? 'selected' : '' ?>>Cicilan</option>
            <option value="Lunas" <?= $jenis === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
          </select>
        </label>

        <label id="pay-create-angsuran-wrap" class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
          Nominal Angsuran Awal (jika Cicilan)
          <input id="pay-create-angsuran" type="number" name="besar_angsuran" min="0" step="50000" value="<?= (int) $besarAngsuran ?>" class="wisma-select" />
        </label>
      </div>

      <div class="flex justify-end gap-2 mt-4">
        <a href="<?= e(ws_url('pembayaran/index.php')) ?>" class="wisma-btn-outline">Batal</a>
        <button type="submit" class="wisma-btn-primary">Simpan Tagihan</button>
      </div>
    </form>

    <script>
      (function () {
        const sewaSel = document.getElementById('pay-create-sewa');
        const biayaEl = document.getElementById('pay-create-biaya');
        const angsuranEl = document.getElementById('pay-create-angsuran');
        const tenggatEl = document.getElementById('pay-create-tenggat');
        const statusSel = document.getElementById('pay-create-status');
        const angsuranWrap = document.getElementById('pay-create-angsuran-wrap');

        const syncFromSelectedUser = () => {
          if (!sewaSel) return;
          const opt = sewaSel.options[sewaSel.selectedIndex];
          if (!opt || !opt.value) return;
          const tarif = Number(opt.dataset.tarif || 1000000);
          if (biayaEl) biayaEl.value = String(tarif);
          if (angsuranEl) angsuranEl.value = String(Math.round(tarif / 2));
          if (tenggatEl && opt.dataset.berakhir) tenggatEl.value = opt.dataset.berakhir;

          const setTxt = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val || '-';
          };
          setTxt('sync-nama', opt.dataset.nama);
          setTxt('sync-telp', opt.dataset.telp);
          setTxt('sync-kamar', opt.dataset.kamar);
          setTxt('sync-jenis', opt.dataset.jenis);
          setTxt('sync-durasi', opt.dataset.durasi);
          setTxt('sync-berakhir', opt.dataset.berakhirIndo);
        };

        const toggleStatus = () => {
          if (!statusSel || !angsuranWrap) return;
          angsuranWrap.style.display = statusSel.value === 'Cicilan' ? 'flex' : 'none';
        };

        if (sewaSel) sewaSel.addEventListener('change', syncFromSelectedUser);
        if (statusSel) statusSel.addEventListener('change', toggleStatus);
        toggleStatus();
      })();
    </script>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>