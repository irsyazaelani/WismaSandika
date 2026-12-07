<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
ws_require_auth();

$accents = [
    ['name' => 'Forest', 'value' => '#1d7347'],
    ['name' => 'Cobalt', 'value' => '#1f4fa8'],
    ['name' => 'Teal', 'value' => '#0f766e'],
    ['name' => 'Terracotta', 'value' => '#b1491d'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_theme') {
        $next = ws_get_theme() === 'dark' ? 'light' : 'dark';
        $_SESSION['ws_theme'] = $next;
        setcookie('ws_theme', $next, time() + 86400 * 30, '/');
        $redir = (string) ($_POST['redirect'] ?? ws_url('pengaturan/index.php'));
        if (strpos($redir, '/') !== 0) {
            $redir = ws_url('pengaturan/index.php');
        }
        header('Location: ' . $redir);
        exit;
    }

    if ($action === 'set_theme') {
        $themeVal = ($_POST['theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
        $_SESSION['ws_theme'] = $themeVal;
        setcookie('ws_theme', $themeVal, time() + 86400 * 30, '/');
        header('Location: ' . ws_url('pengaturan/index.php?sec=tampilan'));
        exit;
    }

    if ($action === 'set_accent') {
        $accentVal = (string) ($_POST['accent'] ?? '#1d7347');
        $allowed = array_column($accents, 'value');
        if (in_array($accentVal, $allowed, true)) {
            $_SESSION['ws_accent'] = $accentVal;
            setcookie('ws_accent', $accentVal, time() + 86400 * 30, '/');
        }
        header('Location: ' . ws_url('pengaturan/index.php?sec=tampilan'));
        exit;
    }

    if ($action === 'toggle_reminder' && ws_is_pengelola()) {
        $_SESSION['ws_reminder_h3'] = !ws_get_reminder_h3();
        ws_set_flash('Pengaturan pengingat H-3 diperbarui');
        header('Location: ' . ws_url('pengaturan/index.php?sec=notifikasi'));
        exit;
    }

    if ($action === 'update_admin_telp' && ws_is_pengelola()) {
        $clean = trim((string) ($_POST['no_telfon'] ?? ''));
        if ($clean !== '') {
            $pgId = (int) ($_SESSION['ws_user']['pengelola_id'] ?? 1);
            db_exec($conn, 'UPDATE pengelola SET no_telfon = ? WHERE pengelola_id = ?', 'si', [$clean, $pgId]);
            ws_set_flash('Nomor telepon pengelola diperbarui');
        } else {
            ws_set_flash('Nomor telepon tidak boleh kosong', 'warn');
        }
        header('Location: ' . ws_url('pengaturan/index.php?sec=profil'));
        exit;
    }

    if ($action === 'update_penghuni_telp' && !ws_is_pengelola()) {
        $pid = (int) ($_SESSION['ws_user']['penghuni_id'] ?? 0);
        $telp = trim((string) ($_POST['no_telfon'] ?? ''));
        $ortu = trim((string) ($_POST['no_telfon_orang_tua'] ?? ''));
        if ($pid > 0 && $telp !== '' && $ortu !== '') {
            db_exec(
                $conn,
                'UPDATE penghuni SET no_telfon = ?, no_telfon_orang_tua = ? WHERE penghuni_id = ?',
                'ssi',
                [$telp, $ortu, $pid]
            );
            ws_set_flash('Kontak penghuni & wali berhasil disimpan');
        } else {
            ws_set_flash('Nomor telepon penghuni dan wali wajib diisi', 'warn');
        }
        header('Location: ' . ws_url('pengaturan/index.php?sec=profil'));
        exit;
    }
}

$ctx = ws_get_global_context($conn);
$isPengelola = $ctx['is_pengelola'];
$myKamar = $ctx['my_kamar'];
$activePenghuni = $ctx['active_penghuni'];
$activePengelola = $ctx['pengelola'];
$activeUserName = $ctx['active_user_name'];

$sec = $_GET['sec'] ?? 'profil';
if (!in_array($sec, ['profil', 'notifikasi', 'tampilan'], true)) {
    $sec = 'profil';
}
if (!$isPengelola && $sec === 'notifikasi') {
    $sec = 'profil';
}

$theme = ws_get_theme();
$accent = ws_get_accent();
$reminderOn = ws_get_reminder_h3();

$sections = $isPengelola
    ? [['profil', 'Profil'], ['notifikasi', 'Notifikasi'], ['tampilan', 'Tampilan']]
    : [['profil', 'Profil'], ['tampilan', 'Tampilan']];

$activeNav = 'akun';
$pageTitle = 'Pengaturan';
$pageSub = $isPengelola ? 'Profil, pengingat, tema tampilan' : 'Profil pribadi & tema tampilan';
require __DIR__ . '/../layout/header.php';
?>

<div class="fy-set">
  <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-2.5 shadow-[var(--fy-shadow)] flex flex-col gap-1 self-start">
    <?php foreach ($sections as [$sId, $sLabel]):
      $activeSec = ($sec === $sId);
    ?>
      <a href="<?= e(ws_url("pengaturan/index.php?sec={$sId}")) ?>"
         class="fy-focus w-full cursor-pointer rounded-xl border-0 px-3 py-2 text-left text-[13px] font-semibold transition-colors <?= $activeSec ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'bg-transparent text-[var(--muted-foreground)] hover:bg-[var(--muted)]' ?>">
        <?= e($sLabel) ?>
      </a>
    <?php endforeach; ?>
  </section>

  <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col gap-4">
    <?php if ($sec === 'profil'): ?>
      <div class="flex items-center justify-between gap-3 border-b border-[var(--border)] pb-3">
        <div class="flex items-center gap-3">
          <span class="grid h-11 w-11 place-items-center rounded-full bg-[var(--fy-700)] text-[14px] font-bold text-white">
            <?= e(ws_initials($activeUserName)) ?>
          </span>
          <div>
            <div class="text-[15px] font-bold"><?= e($activeUserName) ?></div>
            <div class="text-[12px] text-[var(--muted-foreground)]">
              <?= $isPengelola
                ? 'Admin Kost · Pemilik'
                : ($myKamar ? 'Penghuni · ' . e($myKamar['nama_kamar']) : 'Penghuni') ?>
            </div>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
          <?php if ($isPengelola): ?>
            <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]">
              DB: MySQL (XAMPP)
            </span>
          <?php endif; ?>
          <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]">
            <?= $isPengelola ? 'Admin' : 'Aktif' ?>
          </span>
        </div>
      </div>

      <?php if ($isPengelola): ?>
        <div class="flex items-center justify-between gap-2 rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3.5 py-2.5 text-[12px]">
          <span class="font-medium text-[var(--muted-foreground)]">
            Terhubung ke Database MySQL XAMPP (<code>wisma_sandika</code>)
          </span>
          <a href="<?= e(ws_url('penghuni/index.php')) ?>"
             class="fy-focus cursor-pointer rounded-full border-0 bg-[var(--fy-mark-bg)] px-3 py-1 text-[11.5px] font-semibold text-[var(--fy-strong)]">
            Kelola Data
          </a>
        </div>

        <form method="post" action="<?= e(ws_url('pengaturan/index.php')) ?>" class="flex flex-col gap-3">
          <input type="hidden" name="action" value="update_admin_telp" />
          <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
            No. Telepon Pengelola
            <input type="text" name="no_telfon" required maxlength="15"
                   value="<?= e($activePengelola['no_telfon'] ?? '') ?>"
                   class="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13.5px] text-[var(--foreground)]" />
          </label>
          <div class="flex flex-wrap items-center gap-2 pt-1">
            <button type="submit" class="fy-focus fy-primary cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold">
              Simpan Kontak
            </button>
            <a href="<?= e(ws_url('logout.php')) ?>"
               class="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--fy-rose-bg)] px-4 py-2 text-[12.5px] font-semibold text-[var(--fy-rose)]">
              Keluar
            </a>
          </div>
        </form>

      <?php elseif ($activePenghuni): ?>
        <form method="post" action="<?= e(ws_url('pengaturan/index.php')) ?>" class="flex flex-col gap-3">
          <input type="hidden" name="action" value="update_penghuni_telp" />
          <div class="grid gap-3 sm:grid-cols-2">
            <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
              No. Telepon Penghuni
              <input type="text" name="no_telfon" required maxlength="15"
                     value="<?= e($activePenghuni['no_telfon']) ?>"
                     class="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13.5px] text-[var(--foreground)]" />
            </label>
            <label class="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
              No. Telepon Wali / Ortu
              <input type="text" name="no_telfon_orang_tua" required maxlength="15"
                     value="<?= e($activePenghuni['no_telfon_orang_tua']) ?>"
                     class="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13.5px] text-[var(--foreground)]" />
            </label>
          </div>
          <div class="flex flex-wrap items-center gap-2 pt-1">
            <button type="submit" class="fy-focus fy-primary cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold">
              Simpan
            </button>
            <a href="<?= e(ws_url('logout.php')) ?>"
               class="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--fy-rose-bg)] px-4 py-2 text-[12.5px] font-semibold text-[var(--fy-rose)]">
              Keluar
            </a>
          </div>
        </form>
      <?php endif; ?>

    <?php elseif ($sec === 'notifikasi'): ?>
      <div class="flex flex-col gap-3">
        <h2 class="m-0 text-[15px] font-bold">Pengingat Tagihan</h2>
        <div class="flex items-center justify-between gap-3 rounded-2xl border border-[var(--border)] bg-[var(--muted)] p-3.5">
          <div>
            <div class="text-[13.5px] font-semibold">Pengingat H-3 Tenggat</div>
            <div class="text-[12px] text-[var(--muted-foreground)]">Tampilkan status jatuh tempo</div>
          </div>
          <form method="post" action="<?= e(ws_url('pengaturan/index.php')) ?>" style="margin:0;">
            <input type="hidden" name="action" value="toggle_reminder" />
            <button type="submit" role="switch" aria-checked="<?= $reminderOn ? 'true' : 'false' ?>" aria-label="Pengingat H-3"
                    class="fy-focus relative inline-flex h-[26px] w-[46px] shrink-0 cursor-pointer items-center rounded-full border-0 p-[3px] transition-colors duration-200 <?= $reminderOn ? 'bg-[var(--fy-700)]' : 'bg-[var(--border)]' ?>">
              <span class="ws-switch-thumb <?= $reminderOn ? 'is-on' : '' ?>"></span>
            </button>
          </form>
        </div>
      </div>

    <?php elseif ($sec === 'tampilan'): ?>
      <div class="flex flex-col gap-4">
        <div>
          <h2 class="m-0 text-[15px] font-bold">Tema</h2>
          <div class="mt-2.5 grid grid-cols-2 gap-2.5">
            <?php foreach ([['light', 'Terang', 'sun'], ['dark', 'Gelap', 'moon']] as [$tId, $tLabel, $tIcon]):
              $tActive = ($theme === $tId);
            ?>
              <form method="post" action="<?= e(ws_url('pengaturan/index.php')) ?>" style="margin:0;">
                <input type="hidden" name="action" value="set_theme" />
                <input type="hidden" name="theme" value="<?= e($tId) ?>" />
                <button type="submit"
                        class="fy-focus flex w-full cursor-pointer items-center justify-center gap-2 rounded-2xl border p-3 text-[13px] font-semibold transition-colors <?= $tActive ? 'border-[var(--fy-700)] bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'border-[var(--border)] bg-[var(--muted)] text-[var(--foreground)]' ?>">
                  <?= ws_icon($tIcon, 'h-4 w-4') ?>
                  <?= e($tLabel) ?>
                </button>
              </form>
            <?php endforeach; ?>
          </div>
        </div>

        <div>
          <h2 class="m-0 text-[15px] font-bold">Aksen Warna</h2>
          <div class="mt-2.5 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            <?php foreach ($accents as $accItem):
              $accActive = ($accent === $accItem['value']);
            ?>
              <form method="post" action="<?= e(ws_url('pengaturan/index.php')) ?>" style="margin:0;">
                <input type="hidden" name="action" value="set_accent" />
                <input type="hidden" name="accent" value="<?= e($accItem['value']) ?>" />
                <button type="submit"
                        class="fy-focus flex w-full cursor-pointer items-center gap-2 rounded-2xl border px-3 py-2.5 text-[12.5px] font-semibold transition-colors <?= $accActive ? 'border-[var(--fy-700)] bg-[var(--fy-soft)]' : 'border-[var(--border)] bg-[var(--muted)]' ?>">
                  <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full text-white" style="background: <?= e($accItem['value']) ?>;">
                    <?= $accActive ? ws_icon('check', 'h-3 w-3') : '' ?>
                  </span>
                  <span class="truncate"><?= e($accItem['name']) ?></span>
                </button>
              </form>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>