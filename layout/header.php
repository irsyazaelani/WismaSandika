<?php

declare(strict_types=1);

$activeNav = $activeNav ?? 'home';
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSub = $pageSub ?? '';

$isPengelola = $ctx['is_pengelola'];
$totalKamar = $ctx['total_kamar'];
$terisiCount = $ctx['terisi_count'];
$kosongCount = $ctx['kosong_count'];
$cicilanCount = $ctx['cicilan_count'];
$myKamar = $ctx['my_kamar'];
$activeUserName = $ctx['active_user_name'];
$notifications = $ctx['notifications'];
$hasWarnNotif = false;
foreach ($notifications as $nItem) {
    if (!empty($nItem['warn'])) {
        $hasWarnNotif = true;
        break;
    }
}

$theme = ws_get_theme();
$accent = ws_get_accent();
$currentUri = $_SERVER['REQUEST_URI'] ?? ws_url('index.php');

$menuItems = $isPengelola
    ? [
        ['id' => 'home', 'label' => 'Dashboard', 'icon' => 'dashboard', 'href' => ws_url('index.php'), 'badge' => null],
        ['id' => 'denah', 'label' => "{$totalKamar} Kamar", 'icon' => 'building', 'href' => ws_url('kamar/index.php'), 'badge' => $kosongCount],
        ['id' => 'tagihan', 'label' => 'Pembayaran', 'icon' => 'receipt', 'href' => ws_url('pembayaran/index.php'), 'badge' => $cicilanCount > 0 ? $cicilanCount : null],
        ['id' => 'fasilitas', 'label' => 'Fasilitas', 'icon' => 'bed', 'href' => ws_url('fasilitas/index.php'), 'badge' => null],
    ]
    : [
        ['id' => 'home', 'label' => 'Kamar Saya', 'icon' => 'bed', 'href' => ws_url('index.php'), 'badge' => null],
    ];

$sidebarCardTitle = $isPengelola ? 'Okupansi' : 'Kamar Saya';
$sidebarCardText = $isPengelola
    ? "{$terisiCount} / {$totalKamar} terisi"
    : ($myKamar ? ($myKamar['nama_kamar'] . ' · ' . $myKamar['jenis_kamar']) : 'Belum Ada Kamar');
$sidebarCardAction = $isPengelola ? 'Ubah Tipe Kamar' : 'Pengaturan';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?> · Wisma Sandika</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(ws_url('assets/css/tailwind-compat.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ws_url('assets/css/wisma.css')) ?>" />
  <script type="importmap">
  {
    "imports": {
      "three": "https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js",
      "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/"
    }
  }
  </script>
</head>
<body>
  <div class="fy-root min-h-screen w-full overflow-x-clip <?= $theme === 'dark' ? 'fy-dark' : '' ?>" style="--fy-a: <?= e($accent) ?>;">
    <div class="flex min-h-screen w-full gap-4 p-3 pb-24 sm:p-4 sm:pb-24 lg:p-5 lg:pb-5">

      <aside class="hidden lg:flex lg:w-[228px] lg:shrink-0 lg:flex-col lg:gap-4 lg:rounded-[22px] lg:border lg:border-[var(--border)] lg:bg-[var(--muted)] lg:p-4">
        <div class="px-2.5 pt-0.5">
          <div class="truncate text-[15px] font-bold tracking-tight text-[var(--foreground)]">Wisma Sandika</div>
          <div class="truncate text-[11px] font-medium text-[var(--muted-foreground)]">
            <?= $isPengelola ? 'Admin · ' . e($ctx['pengelola']['nama'] ?? 'Bu Novi') : 'Penghuni Kost' ?>
          </div>
        </div>

        <div class="flex flex-col gap-1">
          <div class="px-2.5 pb-1 text-[10.5px] font-bold tracking-[0.08em] text-[var(--fy-faint)] uppercase">Menu</div>
          <?php foreach ($menuItems as $item):
            $isActive = ($activeNav === $item['id']);
          ?>
            <a href="<?= e($item['href']) ?>"
               <?= $isActive ? 'aria-current="page"' : '' ?>
               class="fy-focus relative flex w-full cursor-pointer items-center gap-3 rounded-xl border-0 px-3 py-2.5 text-left text-[13.5px] transition-colors <?= $isActive ? 'bg-[var(--card)] font-semibold text-[var(--foreground)] shadow-sm' : 'bg-transparent font-medium text-[var(--muted-foreground)] hover:bg-[color-mix(in_srgb,var(--card)_60%,transparent)] hover:text-[var(--foreground)]' ?>">
              <?php if ($isActive): ?>
                <span class="absolute left-0 top-2 bottom-2 w-[3.5px] rounded-r-full bg-[var(--fy-700)]"></span>
              <?php endif; ?>
              <?= ws_icon($item['icon'], 'h-[18px] w-[18px] shrink-0 ' . ($isActive ? 'text-[var(--fy-700)]' : '')) ?>
              <span class="flex-1 truncate"><?= e($item['label']) ?></span>
              <?php if ($item['badge'] !== null): ?>
                <span class="rounded-full bg-[var(--fy-950)] px-2 py-0.5 text-[11px] font-semibold tabular-nums text-[#f1f8f3]">
                  <?= e((string) $item['badge']) ?>
                </span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>

        <div class="flex flex-col gap-1">
          <div class="px-2.5 pb-1 text-[10.5px] font-bold tracking-[0.08em] text-[var(--fy-faint)] uppercase">Lainnya</div>
          <?php $isAkunActive = ($activeNav === 'akun'); ?>
          <a href="<?= e(ws_url('pengaturan/index.php')) ?>"
             <?= $isAkunActive ? 'aria-current="page"' : '' ?>
             class="fy-focus relative flex w-full cursor-pointer items-center gap-3 rounded-xl border-0 px-3 py-2.5 text-left text-[13.5px] transition-colors <?= $isAkunActive ? 'bg-[var(--card)] font-semibold text-[var(--foreground)] shadow-sm' : 'bg-transparent font-medium text-[var(--muted-foreground)] hover:bg-[color-mix(in_srgb,var(--card)_60%,transparent)] hover:text-[var(--foreground)]' ?>">
            <?php if ($isAkunActive): ?>
              <span class="absolute left-0 top-2 bottom-2 w-[3.5px] rounded-r-full bg-[var(--fy-700)]"></span>
            <?php endif; ?>
            <?= ws_icon('settings', 'h-[18px] w-[18px] shrink-0 ' . ($isAkunActive ? 'text-[var(--fy-700)]' : '')) ?>
            <span class="flex-1 truncate">Pengaturan</span>
          </a>
          <a href="<?= e(ws_url('logout.php')) ?>"
             class="fy-focus flex w-full cursor-pointer items-center gap-3 rounded-xl border-0 bg-transparent px-3 py-2.5 text-left text-[13.5px] font-medium text-[var(--muted-foreground)] transition-colors hover:bg-[var(--fy-rose-bg)] hover:text-[var(--fy-rose)]">
            <?= ws_icon('logout', 'h-[18px] w-[18px] shrink-0') ?>
            <span>Keluar</span>
          </a>
        </div>

        <div class="fy-swirl mt-auto rounded-[18px] p-4">
          <div class="text-[11px] font-semibold uppercase tracking-[0.06em] text-white/75"><?= e($sidebarCardTitle) ?></div>
          <div class="mt-1 text-[15px] font-bold leading-snug text-white"><?= e($sidebarCardText) ?></div>
          <?php if ($isPengelola): ?>
            <button type="button" data-open-add-kamar
                    class="fy-focus mt-3.5 inline-flex w-full cursor-pointer items-center justify-center rounded-full border-0 bg-white/15 px-3 py-2 text-[12.5px] font-semibold text-white backdrop-blur-sm transition-colors hover:bg-white/25">
              <?= e($sidebarCardAction) ?>
            </button>
          <?php else: ?>
            <a href="<?= e(ws_url('pengaturan/index.php')) ?>"
               class="fy-focus mt-3.5 inline-flex w-full cursor-pointer items-center justify-center rounded-full border-0 bg-white/15 px-3 py-2 text-[12.5px] font-semibold text-white backdrop-blur-sm transition-colors hover:bg-white/25">
              <?= e($sidebarCardAction) ?>
            </a>
          <?php endif; ?>
        </div>
      </aside>

      <div class="flex min-w-0 flex-1 flex-col gap-4">
        <header class="relative z-30 flex items-center justify-between gap-2.5 rounded-[20px] border border-[var(--border)] bg-[var(--muted)] px-3.5 py-2.5 sm:px-[18px]">
          <?php if ($isPengelola): ?>
            <div class="relative flex flex-1 max-w-[440px] items-center">
              <?= ws_icon('search', 'pointer-events-none absolute left-3.5 h-4 w-4 text-[var(--muted-foreground)]') ?>
              <input id="ws-search-input"
                     type="text"
                     placeholder="Cari kamar, gedung, penghuni..."
                     class="fy-focus w-full rounded-full border border-[var(--border)] bg-[var(--card)] py-2 pr-14 pl-10 text-[13px] font-medium text-[var(--foreground)] placeholder:text-[var(--muted-foreground)]" />
              <button id="ws-search-clear" type="button" aria-label="Hapus pencarian" style="display: none;"
                      class="absolute right-3 cursor-pointer rounded-full border-0 bg-transparent p-1 text-[var(--muted-foreground)] hover:text-[var(--foreground)]">
                <?= ws_icon('x', 'h-3.5 w-3.5') ?>
              </button>
              <div id="ws-search-dropdown" style="display: none;"
                   class="absolute left-0 right-0 top-[calc(100%+8px)] z-50 overflow-hidden rounded-[18px] border border-[var(--border)] bg-[var(--card)] p-1.5 shadow-[var(--fy-pop)]"></div>
            </div>
          <?php else: ?>
            <div class="flex items-center gap-2 min-w-0">
              <span class="hidden h-8 w-8 shrink-0 place-items-center rounded-xl bg-[var(--fy-soft)] text-[var(--fy-text)] lg:hidden">
                <?= ws_icon('bed', 'h-4 w-4') ?>
              </span>
              <div class="min-w-0">
                <div class="truncate text-[13px] font-bold text-[var(--foreground)]">
                  <?= e($myKamar ? $myKamar['nama_kamar'] : 'Wisma Sandika') ?>
                </div>
                <div class="truncate text-[11px] text-[var(--muted-foreground)]">
                  Akses Penghuni · Kamar Pribadi
                </div>
              </div>
            </div>
          <?php endif; ?>

          <div class="flex items-center gap-2">
            <form method="post" action="<?= e(ws_url('pengaturan/index.php')) ?>" style="margin:0;">
              <input type="hidden" name="action" value="toggle_theme" />
              <input type="hidden" name="redirect" value="<?= e($currentUri) ?>" />
              <button type="submit" aria-label="Ganti Tema"
                      class="fy-focus grid h-9 w-9 cursor-pointer place-items-center rounded-full border border-[var(--border)] bg-[var(--card)] text-[var(--foreground)] transition-colors hover:bg-[var(--fy-soft)]">
                <?= ws_icon($theme === 'dark' ? 'sun' : 'moon', 'h-4 w-4') ?>
              </button>
            </form>

            <div class="relative">
              <button id="ws-notif-trigger" type="button" aria-label="Notifikasi"
                      class="fy-focus relative grid h-9 w-9 cursor-pointer place-items-center rounded-full border border-[var(--border)] bg-[var(--card)] text-[var(--foreground)] transition-colors hover:bg-[var(--fy-soft)]">
                <?= ws_icon('bell', 'h-4 w-4') ?>
                <?php if ($hasWarnNotif): ?>
                  <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-[var(--fy-amber)] ring-2 ring-[var(--card)]"></span>
                <?php endif; ?>
              </button>

              <div id="ws-notif-menu" style="display: none;"
                   class="absolute right-0 top-[calc(100%+8px)] z-50 w-[280px] rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-3 shadow-[var(--fy-pop)]">
                <div class="mb-2 flex items-center justify-between px-1">
                  <span class="text-[13px] font-bold">Notifikasi</span>
                  <button id="ws-notif-close" type="button" class="cursor-pointer border-0 bg-transparent p-1 text-[var(--muted-foreground)]">
                    <?= ws_icon('x', 'h-3.5 w-3.5') ?>
                  </button>
                </div>
                <div class="flex flex-col gap-1.5">
                  <?php if (empty($notifications)): ?>
                    <div class="rounded-xl bg-[var(--muted)] px-3 py-2 text-[12px] text-[var(--muted-foreground)]">
                      Tidak ada notifikasi baru
                    </div>
                  <?php else: ?>
                    <?php foreach ($notifications as $nItem): ?>
                      <div class="flex w-full items-center justify-between gap-2 rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-left transition-colors hover:bg-[var(--fy-soft)]">
                        <a href="<?= e($nItem['href']) ?>" class="min-w-0 flex-1">
                          <div class="truncate text-[12.5px] font-semibold text-[var(--foreground)]"><?= e($nItem['title']) ?></div>
                          <div class="truncate text-[11px] text-[var(--muted-foreground)]"><?= e($nItem['sub']) ?></div>
                        </a>
                        <div class="flex items-center gap-1.5 shrink-0">
                          <?php if (!empty($nItem['wa_url'])): ?>
                            <a href="<?= e($nItem['wa_url']) ?>" target="_blank" rel="noreferrer"
                               title="Kirim Pengingat WhatsApp (H-3)"
                               class="rounded-full bg-[var(--fy-mark-bg)] px-2 py-0.5 text-[10.5px] font-semibold text-[var(--fy-strong)]">
                              WA
                            </a>
                          <?php endif; ?>
                          <a href="<?= e($nItem['href']) ?>" aria-label="Buka">
                            <?= ws_icon('chevron-right', 'h-3.5 w-3.5 shrink-0 text-[var(--muted-foreground)]') ?>
                          </a>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <a href="<?= e(ws_url('pengaturan/index.php')) ?>"
               class="fy-focus flex cursor-pointer items-center gap-2.5 rounded-full border border-[var(--border)] bg-[var(--card)] py-1 pr-3 pl-1 transition-colors hover:bg-[var(--fy-soft)]">
              <span class="grid h-7 w-7 place-items-center rounded-full bg-[var(--fy-700)] text-[11px] font-bold text-white">
                <?= e(ws_initials($activeUserName)) ?>
              </span>
              <div class="hidden text-left sm:block">
                <div class="text-[12.5px] font-semibold leading-tight text-[var(--foreground)]"><?= e($activeUserName) ?></div>
                <div class="text-[10.5px] font-medium leading-tight text-[var(--muted-foreground)]">
                  <?= $isPengelola ? 'Admin Kost' : e($myKamar['nama_kamar'] ?? 'Penghuni') ?>
                </div>
              </div>
            </a>
          </div>
        </header>

        <main class="flex flex-1 flex-col gap-4 rounded-[22px] border border-[var(--border)] bg-[var(--muted)] p-4 sm:p-5">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h1 class="m-0 text-[22px] font-bold leading-tight tracking-[-0.025em] text-[var(--foreground)] sm:text-[26px]">
                <?= e($pageTitle) ?>
              </h1>
              <p class="mt-0.5 text-[13px] font-medium text-[var(--muted-foreground)]">
                <?= e($pageSub) ?>
              </p>
            </div>

            <?php if ($isPengelola): ?>
              <div class="flex flex-wrap items-center gap-2">
                <?php if ($activeNav !== 'denah'): ?>
                  <a href="<?= e(ws_url('kamar/index.php')) ?>"
                     class="fy-focus fy-ghost cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold transition-colors">
                    <?= e((string) $totalKamar) ?> Kamar
                  </a>
                <?php endif; ?>
                <button type="button" data-open-add-kamar
                        class="fy-focus fy-primary inline-flex cursor-pointer items-center gap-1.5 rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold">
                  <?= ws_icon('edit', 'h-4 w-4') ?>
                  Ubah Tipe Kamar
                </button>
              </div>
            <?php endif; ?>
          </div>