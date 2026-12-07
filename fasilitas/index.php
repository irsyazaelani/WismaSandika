<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    if ($postAction === 'toggle_laundry') {
        $penghuniId = (int) ($_POST['penghuni_id'] ?? 0);
        if ($penghuniId > 0) {
            $cur = db_fetch_one($conn, 'SELECT layananplus_id, laundry FROM layanan_tambahan WHERE penghuni_id = ?', 'i', [$penghuniId]);
            $next = ($cur && $cur['laundry'] === 'Laundry') ? null : 'Laundry';
            if ($cur) {
                db_exec($conn, 'UPDATE layanan_tambahan SET laundry = ? WHERE penghuni_id = ?', 'si', [$next, $penghuniId]);
            } else {
                db_exec($conn, 'INSERT INTO layanan_tambahan (penghuni_id, laundry) VALUES (?, ?)', 'is', [$penghuniId, $next]);
            }
            ws_set_flash('Status layanan Laundry diperbarui');
        }
        header('Location: ' . ws_url('fasilitas/index.php'));
        exit;
    }

    if ($postAction === 'update_petugas_telp') {
        $petugasId = (int) ($_POST['petugas_id'] ?? 0);
        $telp = trim((string) ($_POST['no_telfon'] ?? ''));
        if ($petugasId > 0 && $telp !== '') {
            db_exec($conn, 'UPDATE petugas SET no_telfon = ? WHERE petugas_id = ?', 'si', [$telp, $petugasId]);
            ws_set_flash('Nomor telepon petugas kost berhasil diperbarui');
        } else {
            ws_set_flash('Nomor telepon petugas tidak boleh kosong', 'warn');
        }
        header('Location: ' . ws_url('fasilitas/index.php'));
        exit;
    }
}

$ctx = ws_get_global_context($conn);

$fasilKamarRows = db_fetch_all(
    $conn,
    'SELECT fk.*, (
        SELECT kf.kamar_id FROM kamar_fasil kf WHERE kf.fasil_kamar_id = fk.fasil_kamar_id ORDER BY kf.kamar_id LIMIT 1
     ) AS sample_kamar_id
     FROM fasilitas_kamar fk
     ORDER BY fk.fasil_kamar_id ASC'
);

$fasilBersamaRows = db_fetch_all(
    $conn,
    'SELECT fb.*, b.nama_bangunan
     FROM fasilitas_bersama fb
     JOIN bangunan b ON b.bangunan_id = fb.bangunan_id
     ORDER BY fb.fasil_bersama_id ASC'
);

$penghuniLaundryRows = db_fetch_all(
    $conn,
    'SELECT p.penghuni_id, p.nama, lt.laundry
     FROM penghuni p
     LEFT JOIN layanan_tambahan lt ON lt.penghuni_id = p.penghuni_id
     ORDER BY p.penghuni_id ASC'
);

$petugasRows = db_fetch_all(
    $conn,
    'SELECT pt.*, pl.nama AS nama_pengelola,
            GROUP_CONCAT(b.nama_bangunan ORDER BY b.bangunan_id SEPARATOR \', \') AS gedung_tugas
     FROM petugas pt
     JOIN pengelola pl ON pl.pengelola_id = pt.pengelola_id
     LEFT JOIN pengelolaan pg ON pg.petugas_id = pt.petugas_id
     LEFT JOIN bangunan b ON b.bangunan_id = pg.bangunan_id
     GROUP BY pt.petugas_id, pt.pengelola_id, pt.nama, pt.no_telfon, pl.nama
     ORDER BY pt.petugas_id ASC'
);

$activeNav = 'fasilitas';
$pageTitle = 'Fasilitas';
$pageSub = 'Tipe kamar, gedung, petugas kost & layanan laundry';
require __DIR__ . '/../layout/header.php';
?>

<div class="grid gap-4 md:grid-cols-2">
  <div class="flex flex-col gap-4">

    <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col gap-3">
      <div class="flex items-center justify-between">
        <h2 class="m-0 text-[15.5px] font-bold tracking-tight">Tipe Kamar</h2>
      </div>
      <div class="flex flex-col gap-2.5">
        <?php foreach ($fasilKamarRows as $fk):
          $isAC = ($fk['jenis_kamar'] === 'AC');
        ?>
          <div class="flex items-center justify-between gap-3 rounded-2xl border border-[var(--border)] bg-[var(--muted)] p-3.5">
            <div class="min-w-0">
              <div class="flex items-center gap-2">
                <span class="text-[14px] font-bold"><?= e($fk['jenis_kamar']) ?></span>
                <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold <?= $isAC ? 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]' : 'bg-[var(--muted)] text-[var(--muted-foreground)]' ?>">
                  <?= e(format_rupiah($fk['tarif_bulanan'])) ?>/bln
                </span>
              </div>
              <div class="mt-1 truncate text-[12px] text-[var(--muted-foreground)]">
                <?= e($fk['furnitur']) ?> · <?= e($fk['kamar_mandi']) ?>
              </div>
            </div>
            <?php if (!empty($fk['sample_kamar_id'])): ?>
              <a href="<?= e(ws_url('kamar/index.php?kamar_id=' . (int) $fk['sample_kamar_id'])) ?>"
                 class="fy-focus fy-ghost shrink-0 cursor-pointer rounded-full border-0 px-3 py-1.5 text-[11.5px] font-semibold">
                3D
              </a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col gap-3">
      <div class="flex items-center justify-between">
        <h2 class="m-0 text-[15.5px] font-bold tracking-tight">Petugas &amp; Kebersihan Kost</h2>
        <span class="text-[11.5px] font-semibold text-[var(--muted-foreground)]"><?= count($petugasRows) ?> Petugas</span>
      </div>
      <div class="flex flex-col gap-2.5">
        <?php foreach ($petugasRows as $pt):
          $ptWa = ws_wa_link($pt['no_telfon'], "Halo {$pt['nama']}, koordinasi tugas penjagaan & kebersihan Wisma Sandika.");
        ?>
          <div class="flex flex-col gap-2 rounded-2xl border border-[var(--border)] bg-[var(--muted)] p-3.5">
            <div class="flex items-center justify-between gap-2.5">
              <div class="flex min-w-0 items-center gap-2.5">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[var(--fy-soft)] text-[11px] font-bold text-[var(--fy-text)]">
                  <?= e(ws_initials($pt['nama'])) ?>
                </span>
                <div class="min-w-0">
                  <div class="truncate text-[13.5px] font-bold"><?= e($pt['nama']) ?></div>
                  <div class="truncate text-[11.5px] text-[var(--muted-foreground)]">
                    Penjaga &amp; Kebersihan · Pengelola: <?= e($pt['nama_pengelola']) ?>
                  </div>
                </div>
              </div>
              <?php if ($ptWa): ?>
                <a href="<?= e($ptWa) ?>" target="_blank" rel="noreferrer" class="wisma-btn-sm is-primary shrink-0">
                  Chat WA
                </a>
              <?php endif; ?>
            </div>
            <div class="text-[11.5px] text-[var(--muted-foreground)]">
              Gedung tugas: <span class="font-semibold text-[var(--foreground)]"><?= e($pt['gedung_tugas'] ?: '-') ?></span>
            </div>
            <form method="post" action="<?= e(ws_url('fasilitas/index.php')) ?>" class="flex items-center gap-2" style="margin:0;">
              <input type="hidden" name="action" value="update_petugas_telp" />
              <input type="hidden" name="petugas_id" value="<?= (int) $pt['petugas_id'] ?>" />
              <input type="text" name="no_telfon" required maxlength="15" value="<?= e($pt['no_telfon']) ?>"
                     aria-label="No. HP <?= e($pt['nama']) ?>"
                     class="fy-focus flex-1 rounded-full border border-[var(--border)] bg-[var(--card)] px-3 py-1 text-[12px] font-semibold tabular-nums text-[var(--foreground)]" />
              <button type="submit" class="wisma-btn-sm">Simpan HP</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

  <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col gap-3">
    <div class="flex items-center justify-between">
      <h2 class="m-0 text-[15.5px] font-bold tracking-tight">Fasilitas Gedung</h2>
    </div>
    <div class="flex flex-col gap-2">
      <?php foreach ($fasilBersamaRows as $fb): ?>
        <div class="flex items-center justify-between gap-2 rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3.5 py-2.5">
          <div class="min-w-0">
            <div class="text-[13px] font-bold"><?= e($fb['nama_bangunan']) ?></div>
            <div class="truncate text-[11.5px] text-[var(--muted-foreground)]">
              <?= e($fb['wi_fi']) ?> · <?= e($fb['dapur']) ?> · <?= e($fb['layanan_keamanan']) ?>
            </div>
          </div>
          <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]">
            <?= e($fb['air']) ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="border-t border-[var(--border)] pt-3">
      <div class="mb-2 text-[13px] font-bold">Layanan Laundry Penghuni</div>
      <div class="flex flex-col gap-2">
        <?php foreach ($penghuniLaundryRows as $ph):
          $isOn = ($ph['laundry'] === 'Laundry');
        ?>
          <div class="flex items-center justify-between rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3.5 py-2">
            <span class="text-[12.5px] font-semibold"><?= e($ph['nama']) ?></span>
            <form method="post" action="<?= e(ws_url('fasilitas/index.php')) ?>" style="margin:0;">
              <input type="hidden" name="action" value="toggle_laundry" />
              <input type="hidden" name="penghuni_id" value="<?= (int) $ph['penghuni_id'] ?>" />
              <button type="submit" role="switch" aria-checked="<?= $isOn ? 'true' : 'false' ?>"
                      aria-label="Laundry <?= e($ph['nama']) ?>"
                      class="fy-focus relative inline-flex h-[26px] w-[46px] shrink-0 cursor-pointer items-center rounded-full border-0 p-[3px] transition-colors duration-200 <?= $isOn ? 'bg-[var(--fy-700)]' : 'bg-[var(--border)]' ?>">
                <span class="ws-switch-thumb <?= $isOn ? 'is-on' : '' ?>"></span>
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>