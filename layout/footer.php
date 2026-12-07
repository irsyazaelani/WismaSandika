<?php

declare(strict_types=1);

$isPengelola = $ctx['is_pengelola'];
$activeNav = $activeNav ?? 'home';
$flash = ws_pop_flash();
?>
        </main>
      </div>
    </div>

    <?php if (!$isPengelola): ?>
      <nav aria-label="Navigasi Mobile"
           class="fixed inset-x-3 bottom-2.5 z-50 grid grid-cols-3 rounded-[22px] border border-[var(--border)] bg-[var(--card)]/95 p-1.5 shadow-[var(--fy-pop)] backdrop-blur-md lg:hidden">
        <a href="<?= e(ws_url('index.php')) ?>"
           class="fy-focus relative flex cursor-pointer flex-col items-center justify-center gap-0.5 rounded-2xl border-0 py-1.5 text-[10.5px] font-semibold transition-colors <?= $activeNav !== 'akun' ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
          <?= ws_icon('bed', 'h-[18px] w-[18px]') ?>
          <span>Kamar Saya</span>
        </a>
        <a href="<?= e(ws_url('pengaturan/index.php')) ?>"
           class="fy-focus relative flex cursor-pointer flex-col items-center justify-center gap-0.5 rounded-2xl border-0 py-1.5 text-[10.5px] font-semibold transition-colors <?= $activeNav === 'akun' ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
          <?= ws_icon('settings', 'h-[18px] w-[18px]') ?>
          <span>Pengaturan</span>
        </a>
        <a href="<?= e(ws_url('logout.php')) ?>"
           class="fy-focus relative flex cursor-pointer flex-col items-center justify-center gap-0.5 rounded-2xl border-0 bg-transparent py-1.5 text-[10.5px] font-semibold text-[var(--fy-rose)] transition-colors">
          <?= ws_icon('logout', 'h-[18px] w-[18px]') ?>
          <span>Keluar</span>
        </a>
      </nav>
    <?php else: ?>
      <?php
      $mobileItems = [
          ['id' => 'home', 'label' => 'Home', 'icon' => 'dashboard', 'href' => ws_url('index.php')],
          ['id' => 'denah', 'label' => 'Kamar', 'icon' => 'building', 'href' => ws_url('kamar/index.php')],
          ['id' => 'tagihan', 'label' => 'Bayar', 'icon' => 'receipt', 'href' => ws_url('pembayaran/index.php')],
          ['id' => 'fasilitas', 'label' => 'Fasilitas', 'icon' => 'bed', 'href' => ws_url('fasilitas/index.php')],
          ['id' => 'akun', 'label' => 'Atur', 'icon' => 'settings', 'href' => ws_url('pengaturan/index.php')],
      ];
      ?>
      <nav aria-label="Navigasi Mobile"
           class="fixed inset-x-3 bottom-2.5 z-50 grid grid-cols-5 rounded-[22px] border border-[var(--border)] bg-[var(--card)]/95 p-1.5 shadow-[var(--fy-pop)] backdrop-blur-md lg:hidden">
        <?php foreach ($mobileItems as $mItem):
          $mActive = ($activeNav === $mItem['id']);
        ?>
          <a href="<?= e($mItem['href']) ?>"
             class="fy-focus relative flex cursor-pointer flex-col items-center justify-center gap-0.5 rounded-2xl border-0 py-1.5 text-[10.5px] font-semibold transition-colors <?= $mActive ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
            <?= ws_icon($mItem['icon'], 'h-[18px] w-[18px]') ?>
            <span><?= e($mItem['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <?php if ($isPengelola):
      $modalCurrentUri = $_SERVER['REQUEST_URI'] ?? ws_url('index.php');
    ?>
      <div id="ws-add-kamar-modal" style="display: none;"
           class="ws-modal-backdrop fixed inset-0 z-[70] place-items-center bg-black/45 p-4 backdrop-blur-sm">
        <form method="post" action="<?= e(ws_url('kamar/index.php')) ?>"
              class="w-full max-w-[420px] rounded-[22px] border border-[var(--border)] bg-[var(--card)] p-5 shadow-[var(--fy-pop)]">
          <input type="hidden" name="action" value="toggle_fasil" />
          <input type="hidden" name="redirect" value="<?= e($modalCurrentUri) ?>" />
          <div class="flex items-center justify-between">
            <div>
              <h3 class="m-0 text-[16px] font-bold">Ubah Tipe Kamar</h3>
              <p class="mt-0.5 mb-0 text-[11.5px] text-[var(--muted-foreground)]">Ubah AC / Non-AC &amp; sinkronkan tarif tagihan aktif</p>
            </div>
            <button type="button" data-modal-close class="cursor-pointer border-0 bg-transparent p-1 text-[var(--muted-foreground)]">
              <?= ws_icon('x', 'h-4 w-4') ?>
            </button>
          </div>

          <div class="mt-4 flex flex-col gap-3">
            <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
              Gedung
              <select id="ws-ubah-gedung"
                      class="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13px] text-[var(--foreground)]">
                <?php foreach ($ctx['bangunan_list'] as $b): ?>
                  <option value="<?= (int) $b['bangunan_id'] ?>">
                    <?= e($b['nama_bangunan']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>

            <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
              Pilih Kamar
              <select id="ws-ubah-kamar" name="kamar_id" required
                      class="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13px] text-[var(--foreground)]">
                <?php foreach ($ctx['search_rooms'] as $sr): ?>
                  <option value="<?= (int) $sr['kamar_id'] ?>"
                          data-bangunan="<?= (int) $sr['bangunan_id'] ?>"
                          data-fasil="<?= (int) $sr['fasil_kamar_id'] ?>">
                    <?= e($sr['nama_kamar']) ?> · <?= e($sr['jenis_kamar']) ?> (<?= !empty($sr['nama_penghuni']) ? e($sr['nama_penghuni']) : 'Kosong' ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </label>

            <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
              Tipe Fasilitas
              <select id="ws-ubah-fasil" name="fasil_kamar_id" required
                      class="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13px] text-[var(--foreground)]">
                <?php foreach ($ctx['fasilitas_kamar_list'] as $f): ?>
                  <option value="<?= (int) $f['fasil_kamar_id'] ?>">
                    <?= e($f['jenis_kamar']) ?> (<?= e(format_rupiah($f['tarif_bulanan'])) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>

          <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-modal-close class="fy-focus fy-ghost cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold">
              Batal
            </button>
            <button type="submit" class="fy-focus fy-primary cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold">
              Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($flash): ?>
      <div id="ws-toast" class="toast-banner" role="status"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <?php if (!in_array($_GET['step'] ?? '', ['pembayaran', 'sukses'], true)): ?>
      <div id="ws-splash" data-splash-on-reload="1" class="wisma-splash-stage" style="display: none;" role="button" tabindex="0" aria-label="Wisma Sandika">
        <div class="wisma-splash-canvas">
          <div class="wisma-splash-center">
            <h1 class="wisma-splash-title">
              <span class="wisma-splash-mask"><span class="inline-block">Wisma</span></span>
              <span class="wisma-splash-mask"><span class="inline-block font-semibold text-[#cdeedb]">Sandika</span></span>
            </h1>
            <div class="wisma-splash-line-track" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
              <div id="ws-splash-fill" class="wisma-splash-line-fill" style="transform: scaleX(0);"></div>
            </div>
          </div>
        </div>
      </div>
      <script>
        (function () {
          const el = document.getElementById('ws-splash');
          if (!el) return;
          const nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
          const isReload = nav ? nav.type === 'reload' : (performance.navigation && performance.navigation.type === 1);
          if (isReload) {
            el.style.display = 'flex';
          } else {
            el.remove();
          }
        })();
      </script>
    <?php endif; ?>
  </div>

  <?php if ($isPengelola): ?>
    <script>
      window.WS_KAMAR_URL = <?= json_encode(ws_url('kamar/index.php')) ?>;
      window.WS_SEARCH_ROOMS = <?= json_encode($ctx['search_rooms'], JSON_UNESCAPED_UNICODE) ?>;
    </script>
  <?php endif; ?>
  <script src="<?= e(ws_url('assets/js/app.js')) ?>"></script>
  <script type="module" src="<?= e(ws_url('assets/js/denah-3d.js')) ?>"></script>
</body>
</html>