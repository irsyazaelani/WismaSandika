<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_pengelola();

$ctx = ws_get_global_context($conn);

$filter = $_GET['filter'] ?? 'semua';
if (!in_array($filter, ['semua', 'Cicilan', 'Lunas'], true)) {
    $filter = 'semua';
}
$viewMode = ($_GET['view'] ?? 'kartu') === 'tabel' ? 'tabel' : 'kartu';

$sortOptions = [
    'default' => 'Default (#ID)',
    'gedung' => 'Gedung (G1 - G4)',
    'nama_asc' => 'Nama (A - Z)',
    'nama_desc' => 'Nama (Z - A)',
    'cicilan' => 'Cicilan Dulu',
    'lunas' => 'Lunas Dulu',
    'tenggat' => 'Tenggat Terdekat',
];
$sort = (string) ($_GET['sort'] ?? 'default');
if (!array_key_exists($sort, $sortOptions)) {
    $sort = 'default';
}

switch ($sort) {
    case 'gedung':
        $orderSql = 'b.bangunan_id ASC, k.lantai_kamar DESC, k.nomor_kamar ASC, ph.nama ASC, pm.pembayaran_id ASC';
        break;
    case 'nama_asc':
        $orderSql = 'ph.nama ASC, pm.pembayaran_id ASC';
        break;
    case 'nama_desc':
        $orderSql = 'ph.nama DESC, pm.pembayaran_id ASC';
        break;
    case 'cicilan':
        $orderSql = "(c.pembayaran_id IS NOT NULL AND l.pembayaran_id IS NULL) DESC, COALESCE(n.tenggat_pembayaran, '9999-12-31') ASC, ph.nama ASC, pm.pembayaran_id ASC";
        break;
    case 'lunas':
        $orderSql = '(c.pembayaran_id IS NOT NULL AND l.pembayaran_id IS NULL) ASC, ph.nama ASC, pm.pembayaran_id ASC';
        break;
    case 'tenggat':
        $orderSql = "COALESCE(n.tenggat_pembayaran, '9999-12-31') ASC, pm.pembayaran_id ASC";
        break;
    default:
        $orderSql = 'pm.pembayaran_id ASC';
        break;
}

$bills = db_fetch_all(
    $conn,
    "SELECT pm.*, s.waktu_sewa, s.tanggal_berakhir, ph.nama AS nama_penghuni, ph.no_telfon AS telp_penghuni,
            k.nama_kamar, b.bangunan_id, b.nama_bangunan,
            c.besar_angsuran, l.jumlah_lunas_bulanan, n.tenggat_pembayaran,
            CASE WHEN c.pembayaran_id IS NOT NULL AND l.pembayaran_id IS NULL THEN 'Cicilan' ELSE 'Lunas' END AS jenis
     FROM pembayaran pm
     JOIN penyewaan s ON s.penyewaan_id = pm.penyewaan_id
     JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
     JOIN kamar k ON k.kamar_id = s.kamar_id
     JOIN bangunan b ON b.bangunan_id = k.bangunan_id
     LEFT JOIN cicilan c ON c.pembayaran_id = pm.pembayaran_id
     LEFT JOIN lunas l ON l.pembayaran_id = pm.pembayaran_id
     LEFT JOIN notifikasi n ON n.pembayaran_id = pm.pembayaran_id
     ORDER BY {$orderSql}"
);

$buildBillWaUrl = function (array $pm): ?string {
    $tenggat = $pm['tenggat_pembayaran'] ?? '2026-12-01';
    $pmSisa = hitung_sisa_hari($tenggat);
    $sewaSisa = !empty($pm['tanggal_berakhir']) ? hitung_sisa_hari($pm['tanggal_berakhir']) : 9999;
    if (min($pmSisa, $sewaSisa) > 3) {
        return null;
    }

    $biaya = (float) $pm['besar_biaya'];
    $angsuran = (float) ($pm['besar_angsuran'] ?? 0);
    $sisa = max(0.0, $biaya - $angsuran);

    if ($pmSisa <= 3) {
        $tglIndo = format_tanggal_indo($tenggat);
        $statusTxt = $pmSisa < 0
            ? 'sudah lewat ' . abs($pmSisa) . " hari ({$tglIndo})"
            : ($pmSisa === 0 ? "jatuh tempo hari ini ({$tglIndo})" : "akan jatuh tempo {$pmSisa} hari lagi ({$tglIndo})");
        $msg = "Halo {$pm['nama_penghuni']}, pengingat pembayaran cicilan kamar {$pm['nama_kamar']} sebesar " . format_rupiah($sisa) . " {$statusTxt}. Mohon segera diselesaikan ke {$pm['alamat_pembayaran']}.";
    } else {
        $tglSewaIndo = format_tanggal_indo($pm['tanggal_berakhir']);
        $statusSewa = $sewaSisa < 0
            ? 'sudah berakhir ' . abs($sewaSisa) . " hari lalu ({$tglSewaIndo})"
            : ($sewaSisa === 0 ? "berakhir hari ini ({$tglSewaIndo})" : "akan berakhir dalam {$sewaSisa} hari ({$tglSewaIndo})");
        $msg = "Halo {$pm['nama_penghuni']}, masa sewa kamar {$pm['nama_kamar']} {$statusSewa} dan masih terdapat sisa cicilan sebesar " . format_rupiah($sisa) . ". Mohon konfirmasi ke {$pm['alamat_pembayaran']}.";
    }

    return ws_wa_link($pm['telp_penghuni'] ?? '', $msg);
};

$visibleBills = array_values(array_filter($bills, function ($pm) use ($filter) {
    return $filter === 'semua' ? true : ($pm['jenis'] === $filter);
}));

$activeNav = 'tagihan';
$pageTitle = 'Pembayaran';
$pageSub = 'Pembayaran sewa · Rekening ' . ($ctx['pengelola']['nama'] ?? 'Bu Novi');
require __DIR__ . '/../layout/header.php';
?>

<div class="flex flex-col gap-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <div class="flex flex-wrap items-center gap-2">
      <?php foreach (['semua', 'Cicilan', 'Lunas'] as $f): ?>
        <a href="<?= e(ws_url("pembayaran/index.php?filter={$f}&view={$viewMode}&sort={$sort}")) ?>"
           class="fy-focus cursor-pointer rounded-full border px-3.5 py-1.5 text-[12.5px] font-semibold capitalize transition-colors <?= $filter === $f ? 'border-transparent bg-[var(--fy-700)] text-white' : 'border-[var(--border)] bg-[var(--card)] text-[var(--foreground)] hover:bg-[var(--fy-soft)]' ?>">
          <?= e($f) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <form method="get" action="<?= e(ws_url('pembayaran/index.php')) ?>" class="flex items-center gap-1.5" style="margin:0;">
        <input type="hidden" name="filter" value="<?= e($filter) ?>" />
        <input type="hidden" name="view" value="<?= e($viewMode) ?>" />
        <select name="sort" aria-label="Urutkan pembayaran" onchange="this.form.submit()"
                class="wisma-select" style="width: auto; border-radius: 9999px; padding: 6px 12px; font-size: 12px; font-weight: 600;">
          <?php foreach ($sortOptions as $sKey => $sLabel): ?>
            <option value="<?= e($sKey) ?>" <?= $sort === $sKey ? 'selected' : '' ?>>
              Urutkan: <?= e($sLabel) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <div class="flex items-center gap-1 rounded-full border border-[var(--border)] bg-[var(--card)] p-1">
        <a href="<?= e(ws_url("pembayaran/index.php?filter={$filter}&view=kartu&sort={$sort}")) ?>"
           class="cursor-pointer rounded-full border-0 px-3 py-1 text-[11.5px] font-semibold transition-colors <?= $viewMode === 'kartu' ? 'bg-[var(--fy-700)] text-white' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
          Kartu
        </a>
        <a href="<?= e(ws_url("pembayaran/index.php?filter={$filter}&view=tabel&sort={$sort}")) ?>"
           class="cursor-pointer rounded-full border-0 px-3 py-1 text-[11.5px] font-semibold transition-colors <?= $viewMode === 'tabel' ? 'bg-[var(--fy-700)] text-white' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
          Tabel CRUD
        </a>
      </div>
      <a href="<?= e(ws_url('pembayaran/create.php')) ?>"
         class="fy-focus fy-primary inline-flex cursor-pointer items-center gap-1.5 rounded-full border-0 px-3.5 py-1.5 text-[12px] font-semibold">
        <?= ws_icon('plus', 'h-3.5 w-3.5') ?>
        Tambah Tagihan
      </a>
    </div>
  </div>

  <?php if ($viewMode === 'tabel'): ?>
    <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-0 overflow-hidden shadow-[var(--fy-shadow)]">
      <div class="wisma-table-wrap">
        <table class="wisma-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Penghuni &amp; Kamar</th>
              <th>Tujuan Pembayaran</th>
              <th>Total Tagihan</th>
              <th>Terbayar / Sisa</th>
              <th>Tenggat</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($visibleBills)): ?>
              <tr>
                <td colspan="8" class="p-8 text-center text-[var(--muted-foreground)]">Belum ada tagihan pada filter ini</td>
              </tr>
            <?php else: ?>
              <?php foreach ($visibleBills as $pm):
                $biaya = (float) $pm['besar_biaya'];
                $angsuran = (float) ($pm['besar_angsuran'] ?? 0);
                $sisa = max(0.0, $biaya - $angsuran);
                $isLunas = ($pm['jenis'] === 'Lunas');
              ?>
                <tr>
                  <td class="tabular-nums font-semibold">#<?= (int) $pm['pembayaran_id'] ?></td>
                  <td>
                    <div class="font-bold"><?= e($pm['nama_penghuni']) ?></div>
                    <div class="text-[11.5px] text-[var(--muted-foreground)]"><?= e($pm['nama_kamar']) ?></div>
                  </td>
                  <td><?= e($pm['alamat_pembayaran']) ?></td>
                  <td class="font-bold tabular-nums"><?= e(format_rupiah($biaya)) ?></td>
                  <td class="text-[12px] tabular-nums">
                    <?= $isLunas ? 'Lunas Penuh' : 'Masuk ' . e(format_rupiah($angsuran)) . '<br><span class="text-[var(--muted-foreground)]">Sisa ' . e(format_rupiah($sisa)) . '</span>' ?>
                  </td>
                  <td><?= e(format_tanggal_indo($pm['tenggat_pembayaran'] ?? '2026-12-01')) ?></td>
                  <td>
                    <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold <?= $isLunas ? 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]' : 'bg-[var(--fy-amber-bg)] text-[var(--fy-amber)]' ?>">
                      <?= e($pm['jenis']) ?>
                    </span>
                  </td>
                  <td>
                    <div class="wisma-action-group">
                      <?php if (!$isLunas):
                        $pmWaUrl = $buildBillWaUrl($pm);
                        if ($pmWaUrl):
                      ?>
                        <a href="<?= e($pmWaUrl) ?>" target="_blank" rel="noreferrer" class="wisma-btn-sm is-primary">Kirim WA</a>
                      <?php endif; ?>
                        <form method="post" action="<?= e(ws_url('pembayaran/pay.php')) ?>" style="margin:0;">
                          <input type="hidden" name="pembayaran_id" value="<?= (int) $pm['pembayaran_id'] ?>" />
                          <input type="hidden" name="pay_action" value="lunasi" />
                          <input type="hidden" name="redirect" value="<?= e(ws_url("pembayaran/index.php?filter={$filter}&view=tabel&sort={$sort}")) ?>" />
                          <button type="submit" class="wisma-btn-sm is-primary">Lunasi</button>
                        </form>
                      <?php endif; ?>
                      <a href="<?= e(ws_url('pembayaran/edit.php?id=' . (int) $pm['pembayaran_id'])) ?>" class="wisma-btn-sm">
                        <?= ws_icon('edit', 'h-3 w-3') ?> Edit
                      </a>
                      <form method="post" action="<?= e(ws_url('pembayaran/delete.php')) ?>" style="margin:0;"
                            onsubmit="return confirm('Yakin ingin menghapus tagihan #<?= (int) $pm['pembayaran_id'] ?> (<?= e($pm['nama_penghuni']) ?>)?');">
                        <input type="hidden" name="pembayaran_id" value="<?= (int) $pm['pembayaran_id'] ?>" />
                        <input type="hidden" name="redirect" value="<?= e(ws_url("pembayaran/index.php?filter={$filter}&view=tabel&sort={$sort}")) ?>" />
                        <button type="submit" class="wisma-btn-sm is-danger">
                          <?= ws_icon('trash', 'h-3 w-3') ?> Hapus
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

  <?php else: ?>
    <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-0 overflow-hidden shadow-[var(--fy-shadow)]">
      <?php if (empty($visibleBills)): ?>
        <div class="p-8 text-center text-[13px] text-[var(--muted-foreground)]">
          Belum ada tagihan pada filter ini
        </div>
      <?php else: ?>
        <div class="divide-y divide-[var(--border)]">
          <?php foreach ($visibleBills as $pm):
            $biaya = (float) $pm['besar_biaya'];
            $angsuran = (float) ($pm['besar_angsuran'] ?? 0);
            $sisa = max(0.0, $biaya - $angsuran);
            $defaultStep = min($sisa, round($biaya / 2));
            $isLunas = ($pm['jenis'] === 'Lunas');
          ?>
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
              <div class="flex min-w-0 items-center gap-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[var(--fy-soft)] text-[12px] font-bold text-[var(--fy-text)]">
                  <?= e(ws_initials($pm['nama_penghuni'])) ?>
                </span>
                <div class="min-w-0">
                  <div class="truncate text-[13.5px] font-bold">
                    <?= e($pm['nama_penghuni']) ?> · <?= e($pm['nama_kamar']) ?>
                  </div>
                  <div class="truncate text-[12px] text-[var(--muted-foreground)]">
                    <?= e($pm['alamat_pembayaran']) ?> · Tenggat <?= e(format_tanggal_indo($pm['tenggat_pembayaran'] ?? '2026-12-01')) ?>
                  </div>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-2.5">
                <div class="text-right">
                  <div class="text-[14px] font-bold tabular-nums"><?= e(format_rupiah($biaya)) ?></div>
                  <div class="text-[11px] text-[var(--muted-foreground)]">
                    <?= !$isLunas
                      ? 'Masuk ' . e(format_rupiah($angsuran)) . ' · Sisa ' . e(format_rupiah($sisa))
                      : 'Lunas' ?>
                  </div>
                </div>

                <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold <?= $isLunas ? 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]' : 'bg-[var(--fy-amber-bg)] text-[var(--fy-amber)]' ?>">
                  <?= e($pm['jenis']) ?>
                </span>

                <?php if (!$isLunas): ?>
                  <form method="post" action="<?= e(ws_url('pembayaran/pay.php')) ?>" class="flex flex-wrap items-center gap-1.5" style="margin:0;">
                    <input type="hidden" name="pembayaran_id" value="<?= (int) $pm['pembayaran_id'] ?>" />
                    <input type="hidden" name="pay_action" value="bayar_angsuran" />
                    <input type="hidden" name="redirect" value="<?= e(ws_url("pembayaran/index.php?filter={$filter}&view=kartu&sort={$sort}")) ?>" />
                    <input type="number" name="nominal_bayar" min="10000" step="50000"
                           aria-label="Nominal cicilan <?= e($pm['nama_penghuni']) ?>"
                           placeholder="<?= (int) $defaultStep ?>"
                           class="fy-focus w-[112px] rounded-full border border-[var(--border)] bg-[var(--muted)] px-3 py-1 text-[12px] font-semibold tabular-nums text-[var(--foreground)]" />
                    <button type="submit" class="fy-focus fy-chip cursor-pointer rounded-full border-0 bg-[var(--card)] px-3 py-1.5 text-[11.5px] font-semibold">
                      Bayar Cicilan
                    </button>
                  </form>

                  <form method="post" action="<?= e(ws_url('pembayaran/pay.php')) ?>" style="margin:0;">
                    <input type="hidden" name="pembayaran_id" value="<?= (int) $pm['pembayaran_id'] ?>" />
                    <input type="hidden" name="pay_action" value="lunasi" />
                    <input type="hidden" name="redirect" value="<?= e(ws_url("pembayaran/index.php?filter={$filter}&view=kartu&sort={$sort}")) ?>" />
                    <button type="submit" class="fy-focus fy-primary cursor-pointer rounded-full border-0 px-3 py-1.5 text-[11.5px] font-semibold">
                      Lunasi
                    </button>
                  </form>
                  <?php
                  $cardWaUrl = $buildBillWaUrl($pm);
                  if ($cardWaUrl):
                  ?>
                    <a href="<?= e($cardWaUrl) ?>" target="_blank" rel="noreferrer" class="wisma-btn-sm is-primary">Kirim WA</a>
                  <?php endif; ?>
                <?php endif; ?>

                <a href="<?= e(ws_url('pembayaran/edit.php?id=' . (int) $pm['pembayaran_id'])) ?>" class="wisma-btn-sm">
                  <?= ws_icon('edit', 'h-3 w-3') ?> Edit
                </a>

                <form method="post" action="<?= e(ws_url('pembayaran/delete.php')) ?>" style="margin:0;"
                      onsubmit="return confirm('Yakin ingin menghapus data tagihan <?= e($pm['nama_penghuni']) ?>?');">
                  <input type="hidden" name="pembayaran_id" value="<?= (int) $pm['pembayaran_id'] ?>" />
                  <input type="hidden" name="redirect" value="<?= e(ws_url("pembayaran/index.php?filter={$filter}&view=kartu&sort={$sort}")) ?>" />
                  <button type="submit" class="wisma-btn-sm is-danger">
                    <?= ws_icon('trash', 'h-3 w-3') ?>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>