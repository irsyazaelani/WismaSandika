<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

$ctx = ws_get_global_context($conn);

$filter = $_GET['filter'] ?? 'semua';
if (!in_array($filter, ['semua', 'menyewa', 'belum'], true)) {
    $filter = 'semua';
}
$q = trim((string) ($_GET['q'] ?? ''));

$rows = db_fetch_all(
    $conn,
    'SELECT p.*, lt.laundry,
            s.penyewaan_id, s.kamar_id, s.waktu_sewa, s.tanggal_mulai, s.tanggal_berakhir,
            k.nama_kamar,
            CASE
              WHEN s.penyewaan_id IS NULL OR NOT EXISTS (
                SELECT 1 FROM pembayaran pm0 WHERE pm0.penyewaan_id = s.penyewaan_id
              ) THEN NULL
              WHEN EXISTS (
                SELECT 1 FROM pembayaran pm2
                JOIN cicilan c2 ON c2.pembayaran_id = pm2.pembayaran_id
                LEFT JOIN lunas l2 ON l2.pembayaran_id = pm2.pembayaran_id
                WHERE pm2.penyewaan_id = s.penyewaan_id AND l2.pembayaran_id IS NULL
              ) THEN \'Cicilan\'
              ELSE \'Lunas\'
            END AS status_bayar
     FROM penghuni p
     LEFT JOIN layanan_tambahan lt ON lt.penghuni_id = p.penghuni_id
     LEFT JOIN penyewaan s ON s.penghuni_id = p.penghuni_id
     LEFT JOIN kamar k ON k.kamar_id = s.kamar_id
     ORDER BY p.penghuni_id ASC'
);

$filteredRows = array_values(array_filter($rows, function ($r) use ($filter, $q) {
    $hasRoom = !empty($r['penyewaan_id']);
    if ($filter === 'menyewa' && !$hasRoom) return false;
    if ($filter === 'belum' && $hasRoom) return false;
    if ($q !== '') {
        $needle = strtolower($q);
        $hay = strtolower($r['nama'] . ' ' . $r['asal_kota'] . ' ' . $r['email'] . ' ' . ($r['nama_kamar'] ?? ''));
        if (strpos($hay, $needle) === false) return false;
    }
    return true;
}));

$activeNav = 'home';
$pageTitle = 'Data Penghuni & Penyewaan';
$pageSub = 'Kelola data penghuni, kamar sewa & layanan laundry (CRUD)';
require __DIR__ . '/../layout/header.php';
?>

<div class="flex flex-wrap items-center justify-between gap-2">
  <div class="flex flex-wrap items-center gap-2">
    <?php foreach (['semua' => 'Semua (' . count($rows) . ')', 'menyewa' => 'Aktif Menyewa', 'belum' => 'Belum Ada Kamar'] as $fKey => $fLabel): ?>
      <a href="<?= e(ws_url("penghuni/index.php?filter={$fKey}" . ($q !== '' ? '&q=' . urlencode($q) : ''))) ?>"
         class="fy-focus cursor-pointer rounded-full border px-3.5 py-1.5 text-[12.5px] font-semibold transition-colors <?= $filter === $fKey ? 'border-transparent bg-[var(--fy-700)] text-white' : 'border-[var(--border)] bg-[var(--card)] text-[var(--foreground)] hover:bg-[var(--fy-soft)]' ?>">
        <?= e($fLabel) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="flex flex-wrap items-center gap-2">
    <form method="get" action="<?= e(ws_url('penghuni/index.php')) ?>" class="flex items-center gap-2">
      <input type="hidden" name="filter" value="<?= e($filter) ?>" />
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama / kota / kamar..."
             class="wisma-select" style="width: 210px;" />
      <button type="submit" class="wisma-btn-outline">Cari</button>
    </form>
    <a href="<?= e(ws_url('penghuni/create.php')) ?>"
       class="fy-focus fy-primary inline-flex cursor-pointer items-center gap-1.5 rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold">
      <?= ws_icon('plus', 'h-4 w-4') ?>
      Tambah Penghuni
    </a>
  </div>
</div>

<section class="wisma-card p-0 overflow-hidden">
  <div class="wisma-table-wrap">
    <table class="wisma-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Penghuni</th>
          <th>Asal Kota</th>
          <th>No. HP &amp; Wali</th>
          <th>Kamar &amp; Masa Sewa</th>
          <th>Laundry</th>
          <th>Tagihan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($filteredRows)): ?>
          <tr>
            <td colspan="8" class="p-8 text-center text-[var(--muted-foreground)]">Tidak ada data penghuni sesuai filter.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($filteredRows as $r):
            $hasRoom = !empty($r['penyewaan_id']);
            $isCicilan = ($r['status_bayar'] === 'Cicilan');
          ?>
            <tr>
              <td class="tabular-nums font-semibold">#<?= (int) $r['penghuni_id'] ?></td>
              <td>
                <div class="flex items-center gap-2.5">
                  <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[var(--fy-soft)] text-[11px] font-bold text-[var(--fy-text)]">
                    <?= e(ws_initials($r['nama'])) ?>
                  </span>
                  <div class="min-w-0">
                    <div class="font-bold"><?= e($r['nama']) ?></div>
                    <div class="text-[11.5px] text-[var(--muted-foreground)]"><?= e($r['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= e($r['asal_kota']) ?></td>
              <td>
                <div class="font-semibold tabular-nums"><?= e($r['no_telfon']) ?></div>
                <div class="text-[11.5px] text-[var(--muted-foreground)] tabular-nums">Wali: <?= e($r['no_telfon_orang_tua']) ?></div>
              </td>
              <td>
                <?php if ($hasRoom):
                  $phSisaHari = hitung_sisa_hari($r['tanggal_berakhir']);
                ?>
                  <div class="font-semibold"><?= e($r['nama_kamar']) ?></div>
                  <div class="text-[11.5px] text-[var(--muted-foreground)]">
                    <?= e($r['waktu_sewa']) ?> · s/d <?= e(format_tanggal_indo($r['tanggal_berakhir'])) ?>
                  </div>
                  <?php if ($phSisaHari < 0): ?>
                    <span class="mt-1 inline-flex items-center whitespace-nowrap rounded-full px-2 py-[2px] text-[10.5px] font-semibold bg-[var(--fy-rose-bg)] text-[var(--fy-rose)]">
                      Lewat <?= abs($phSisaHari) ?> hari
                    </span>
                  <?php elseif ($phSisaHari <= 7): ?>
                    <span class="mt-1 inline-flex items-center whitespace-nowrap rounded-full px-2 py-[2px] text-[10.5px] font-semibold bg-[var(--fy-amber-bg)] text-[var(--fy-amber)]">
                      Habis dlm <?= $phSisaHari ?> hari
                    </span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-[12px] text-[var(--muted-foreground)]">Belum ada kamar</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold <?= $r['laundry'] === 'Laundry' ? 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]' : 'bg-[var(--muted)] text-[var(--muted-foreground)]' ?>">
                  <?= $r['laundry'] === 'Laundry' ? 'Laundry' : 'Nonaktif' ?>
                </span>
              </td>
              <td>
                <?php if ($r['status_bayar']): ?>
                  <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold <?= $isCicilan ? 'bg-[var(--fy-amber-bg)] text-[var(--fy-amber)]' : 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]' ?>">
                    <?= e($r['status_bayar']) ?>
                  </span>
                <?php else: ?>
                  <span class="text-[12px] text-[var(--muted-foreground)]">-</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="wisma-action-group">
                  <?php
                  if ($hasRoom && $phSisaHari <= 3) {
                      $tglPhIndo = format_tanggal_indo($r['tanggal_berakhir']);
                      $msgPh = $phSisaHari < 0
                          ? "Halo {$r['nama']}, masa sewa kamar {$r['nama_kamar']} di Wisma Sandika sudah berakhir pada {$tglPhIndo} (" . abs($phSisaHari) . " hari lewat). Mohon konfirmasi ke pengelola."
                          : ($phSisaHari === 0
                              ? "Halo {$r['nama']}, masa sewa kamar {$r['nama_kamar']} berakhir hari ini ({$tglPhIndo}). Mohon konfirmasi perpanjangan ke Bu Novi."
                              : "Halo {$r['nama']}, masa sewa kamar {$r['nama_kamar']} akan habis dalam {$phSisaHari} hari ({$tglPhIndo}). Mohon konfirmasi perpanjangan ke Bu Novi.");
                      $phWaUrl = ws_wa_link($r['no_telfon'], $msgPh);
                      if ($phWaUrl):
                  ?>
                    <a href="<?= e($phWaUrl) ?>" target="_blank" rel="noreferrer" class="wisma-btn-sm is-primary">
                      Kirim WA
                    </a>
                  <?php
                      endif;
                  }
                  ?>
                  <a href="<?= e(ws_url('penghuni/edit.php?id=' . (int) $r['penghuni_id'])) ?>" class="wisma-btn-sm is-primary">
                    <?= ws_icon('edit', 'h-3 w-3') ?> Edit
                  </a>
                  <form method="post" action="<?= e(ws_url('penghuni/delete.php')) ?>" style="margin:0;"
                        onsubmit="return confirm('Yakin ingin menghapus data penghuni <?= e($r['nama']) ?>? Data penyewaan dan pembayaran terkait juga akan dihapus.');">
                    <input type="hidden" name="penghuni_id" value="<?= (int) $r['penghuni_id'] ?>" />
                    <button type="submit" class="wisma-btn-sm is-danger">
                      <?= ws_icon('trash', 'h-3 w-3') ?> <?= ($hasRoom && hitung_sisa_hari($r['tanggal_berakhir']) < 0) ? 'Kosongkan &amp; Hapus' : 'Hapus' ?>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>