<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

if (!ws_is_authenticated()) {
    $mode = ($_GET['mode'] ?? ($_SESSION['ws_login_mode'] ?? 'signin')) === 'signup' ? 'signup' : 'signin';
    unset($_SESSION['ws_login_mode']);

    $errorMsg = $_SESSION['ws_login_error'] ?? null;
    unset($_SESSION['ws_login_error']);

    $showSplash = ($errorMsg === null && $mode === 'signin');

    $rememberMe = $_SESSION['ws_remember'] ?? true;
    $flash = ws_pop_flash();

    $pengelolaList = db_fetch_all($conn, 'SELECT * FROM pengelola ORDER BY pengelola_id');
    $penghuniModalRows = db_fetch_all(
        $conn,
        'SELECT p.penghuni_id, p.nama, p.asal_kota, p.no_telfon, k.nama_kamar
         FROM penghuni p
         LEFT JOIN penyewaan s ON s.penghuni_id = p.penghuni_id
         LEFT JOIN kamar k ON k.kamar_id = s.kamar_id
         ORDER BY p.penghuni_id'
    );
    $adminPhone = $pengelolaList[0]['no_telfon'] ?? '081210000001';
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Wisma Sandika</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(ws_url('assets/css/tailwind-compat.css')) ?>" />
  <link rel="stylesheet" href="<?= e(ws_url('assets/css/login.css') . '?v=' . (int) (@filemtime(__DIR__ . '/assets/css/login.css') ?: 1)) ?>" />
  <link rel="stylesheet" href="<?= e(ws_url('assets/css/wisma.css') . '?v=' . (int) (@filemtime(__DIR__ . '/assets/css/wisma.css') ?: 1)) ?>" />
</head>
<body>
  <div class="login-shell">
    <div class="login-hero-pane" aria-hidden="true">
      <img src="<?= e(ws_url('assets/images/login-hero.jpg') . '?v=' . (int) (@filemtime(__DIR__ . '/assets/images/login-hero.jpg') ?: 1)) ?>"
           alt="Kost Wisma Sandika Dramaga Bogor"
           class="login-hero-img" />
      <div class="login-hero-credit">
        Kost Wisma Sandika · Dramaga, Bogor
      </div>
    </div>

    <main class="login-form-pane">
      <div class="login-panel-inner">
        <div class="login-brand-row login-brand-desktop-top">
          <span class="login-brand-wordmark">Wisma Sandika</span>
        </div>

        <h1 class="login-heading">
          <?= $mode === 'signin' ? 'Masuk ke Portal Kost' : 'Daftar Penghuni Baru' ?>
        </h1>

        <form class="login-form" method="post" action="<?= e(ws_url('login.php')) ?>" novalidate>
          <input type="hidden" name="action" value="<?= $mode === 'signin' ? 'signin' : 'signup' ?>" />

          <?php if ($mode === 'signup'): ?>
            <div class="login-field-group">
              <label class="login-field-label" for="login-fullname">Nama Lengkap</label>
              <div class="login-input-wrap">
                <input id="login-fullname" name="full_name" type="text" class="login-input"
                       placeholder="Masukkan nama lengkap" required />
              </div>
            </div>
            <div class="login-field-group">
              <label class="login-field-label" for="login-hp">Nomor HP Aktif</label>
              <div class="login-input-wrap">
                <input id="login-hp" name="no_hp" type="text" class="login-input"
                       placeholder="Contoh: 0821000008" required />
              </div>
            </div>
            <div class="login-field-group">
              <label class="login-field-label" for="login-ortu">Nomor HP Orang Tua / Wali</label>
              <div class="login-input-wrap">
                <input id="login-ortu" name="no_ortu" type="text" class="login-input"
                       placeholder="Contoh: 0811000008" />
              </div>
            </div>
          <?php else: ?>
            <div class="login-field-group">
              <label class="login-field-label" for="login-identifier">Nama, Email, atau Nomor HP</label>
              <div class="login-input-wrap">
                <input id="login-identifier" name="identifier" type="text" class="login-input"
                       placeholder="Nama penghuni, email, atau nomor HP" autocomplete="username" required />
              </div>
            </div>
          <?php endif; ?>

          <div class="login-field-group">
            <label class="login-field-label" for="login-password">Kata Sandi</label>
            <div class="login-input-wrap">
              <input id="login-password" name="password" type="password" class="login-input has-icon-right"
                     placeholder="Masukkan kata sandi"
                     autocomplete="<?= $mode === 'signin' ? 'current-password' : 'new-password' ?>" required />
              <button id="login-eye-btn" type="button" class="login-eye-btn" aria-label="Lihat sandi">
                <span id="login-eye-show"><?= ws_icon('eye', 'login-eye-icon') ?></span>
                <span id="login-eye-hide" style="display:none;"><?= ws_icon('eye-off', 'login-eye-icon') ?></span>
              </button>
            </div>
          </div>

          <div class="login-options-row">
            <label class="login-remember-label">
              <input id="login-remember-cb" type="checkbox" name="remember_me" <?= $rememberMe ? 'checked' : '' ?>
                     style="position: absolute; opacity: 0; pointer-events: none;" />
              <span id="login-remember-switch" class="login-switch <?= $rememberMe ? 'is-checked' : '' ?>" aria-hidden="true">
                <span class="login-switch-thumb"></span>
              </span>
              <span>Ingat saya</span>
            </label>

            <button type="button" class="login-link-btn" data-modal-open="ws-forgot-modal">
              Lupa kata sandi?
            </button>
          </div>

          <?php if ($errorMsg): ?>
            <div class="login-error-box" role="alert"><?= e($errorMsg) ?></div>
          <?php endif; ?>

          <button type="submit" class="login-primary-btn">
            <?= $mode === 'signin' ? 'Masuk' : 'Daftar & Pilih Kamar' ?>
          </button>
        </form>

        <div class="login-divider"></div>

        <button type="button" class="login-google-btn" data-modal-open="ws-account-modal">
          <?= ws_icon('people', 'login-google-icon') ?>
          <span>Pilih Akun Penghuni / Pengelola</span>
        </button>

        <div class="login-switch-auth-row">
          <span>
            <?= $mode === 'signin'
              ? 'Belum punya kamar?'
              : 'Sudah memiliki akun?' ?>
          </span>
          <a href="<?= e(ws_url('index.php' . ($mode === 'signin' ? '?mode=signup' : ''))) ?>" class="login-link-btn">
            <?= $mode === 'signin' ? 'Daftar sekarang' : 'Masuk' ?>
          </a>
        </div>

        <div class="login-brand-mobile-center">
          <span class="login-brand-wordmark">Wisma Sandika</span>
        </div>
      </div>

      <footer class="login-footer">
        <span>Wisma Sandika · Dramaga, Bogor</span>
      </footer>
    </main>
  </div>

  <div id="ws-account-modal" class="login-modal-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-label="Pilih Akun Wisma Sandika">
    <div class="login-modal-card" style="max-height: 84vh; overflow-y: auto;">
      <div class="login-modal-head">
        <h2 class="login-modal-title">Pilih Akun Portal</h2>
        <button type="button" class="login-modal-close" data-modal-close aria-label="Tutup">×</button>
      </div>
      <p class="login-modal-sub">
        Masuk sebagai pengelola kost atau salah satu penghuni terdaftar:
      </p>
      <div class="google-account-list">
        <?php foreach ($pengelolaList as $pg): ?>
          <form method="post" action="<?= e(ws_url('login.php')) ?>" style="margin:0;">
            <input type="hidden" name="action" value="quick_login" />
            <input type="hidden" name="kind" value="pengelola" />
            <input type="hidden" name="id" value="<?= (int) $pg['pengelola_id'] ?>" />
            <button type="submit" class="google-account-row">
              <div>
                <div class="google-account-name"><?= e($pg['nama']) ?> · Admin Kost</div>
                <div class="google-account-email">
                  Akses penuh kelola kamar, penghuni &amp; pembayaran
                </div>
              </div>
            </button>
          </form>
        <?php endforeach; ?>

        <?php foreach ($penghuniModalRows as $pRow): ?>
          <form method="post" action="<?= e(ws_url('login.php')) ?>" style="margin:0;">
            <input type="hidden" name="action" value="quick_login" />
            <input type="hidden" name="kind" value="penghuni" />
            <input type="hidden" name="id" value="<?= (int) $pRow['penghuni_id'] ?>" />
            <button type="submit" class="google-account-row">
              <div>
                <div class="google-account-name"><?= e($pRow['nama']) ?> (<?= e($pRow['asal_kota']) ?>)</div>
                <div class="google-account-email">
                  <?= $pRow['nama_kamar'] ? e($pRow['nama_kamar']) . ' · Kamar Pribadi' : 'Belum ada kamar' ?> · <?= e($pRow['no_telfon']) ?>
                </div>
              </div>
            </button>
          </form>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div id="ws-forgot-modal" class="login-modal-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-label="Lupa Kata Sandi">
    <div class="login-modal-card">
      <div class="login-modal-head">
        <h2 class="login-modal-title">Pemulihan Kata Sandi</h2>
        <button type="button" class="login-modal-close" data-modal-close aria-label="Tutup">×</button>
      </div>
      <p class="login-modal-sub">
        Masukkan nama atau nomor HP Anda untuk meminta reset kata sandi kepada Bu Novi (<?= e($adminPhone) ?>).
      </p>
      <form method="post" action="<?= e(ws_url('login.php')) ?>">
        <input type="hidden" name="action" value="forgot_password" />
        <input type="text" name="reset_identifier" class="login-input" placeholder="Nama atau No. HP" required />
        <button type="submit" class="login-primary-btn" style="margin-top: 14px;">Kirim Permintaan</button>
      </form>
    </div>
  </div>

  <?php if ($showSplash): ?>
    <div id="ws-splash" class="wisma-splash-stage" role="button" tabindex="0" aria-label="Wisma Sandika">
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
  <?php endif; ?>

  <?php if ($flash): ?>
    <div id="ws-toast" class="toast-banner" role="status"><?= e($flash['msg']) ?></div>
  <?php endif; ?>

  <script src="<?= e(ws_url('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'complete_onboarding') {
    if (ws_is_pengelola()) {
        header('Location: ' . ws_url('index.php'));
        exit;
    }

    $user = ws_session_user();
    $penghuniId = (int) ($user['penghuni_id'] ?? 0);
    $kamarId = (int) ($_POST['kamar_id'] ?? 0);
    $waktuSewa = (string) ($_POST['waktu_sewa'] ?? '6 Bulan');
    $jenisBayar = ($_POST['jenis_bayar'] ?? 'Cicilan') === 'Lunas' ? 'Lunas' : 'Cicilan';
    $metode = (string) ($_POST['metode'] ?? 'transfer');
    $laundry = isset($_POST['laundry']) ? 'Laundry' : null;

    $allowedDurasi = ['1 Bulan', '3 Bulan', '6 Bulan', '1 Tahun'];
    if (!in_array($waktuSewa, $allowedDurasi, true)) {
        $waktuSewa = '6 Bulan';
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
        header('Location: ' . ws_url('index.php'));
        exit;
    }

    $occupied = db_fetch_one(
        $conn,
        'SELECT penyewaan_id FROM penyewaan WHERE kamar_id = ? AND penghuni_id <> ?',
        'ii',
        [$kamarId, $penghuniId]
    );
    if ($occupied) {
        ws_set_flash('Kamar ' . $targetKamar['nama_kamar'] . ' sudah terisi.', 'warn');
        header('Location: ' . ws_url('index.php'));
        exit;
    }

    $alamatPembayaran = $metode === 'qris'
        ? 'QRIS Bu Novi'
        : ($metode === 'tunai' ? 'Tunai ke Bu Novi' : 'Transfer Rekening Bu Novi');

    $bulanSewa = ws_durasi_bulan($waktuSewa);
    $tarifBulanan = (float) $targetKamar['tarif_bulanan'];
    $totalTagihan = $tarifBulanan * $bulanSewa;
    $nominalBayarSekarang = ($jenisBayar === 'Lunas')
        ? $totalTagihan
        : ($bulanSewa === 1 ? round($tarifBulanan / 2) : $tarifBulanan);

    $startIso = date('Y-m-d');
    $endIso = hitung_tanggal_berakhir($startIso, $waktuSewa);
    $tenggat = $jenisBayar === 'Lunas'
        ? date('Y-m-d', strtotime('+3 days'))
        : date('Y-m-d', strtotime('+12 days'));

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
        $newSewaId = $sewaRes['insert_id'];

        $payRes = db_exec(
            $conn,
            'INSERT INTO pembayaran (penyewaan_id, alamat_pembayaran, besar_biaya) VALUES (?, ?, ?)',
            'isd',
            [$newSewaId, $alamatPembayaran, $totalTagihan]
        );
        $newPayId = $payRes['insert_id'];

        if ($jenisBayar === 'Lunas') {
            db_exec($conn, 'INSERT INTO lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES (?, ?)', 'id', [$newPayId, $totalTagihan]);
        } else {
            db_exec($conn, 'INSERT INTO cicilan (pembayaran_id, besar_angsuran) VALUES (?, ?)', 'id', [$newPayId, $nominalBayarSekarang]);
        }

        db_exec(
            $conn,
            'INSERT INTO notifikasi (pembayaran_id, tenggat_pembayaran, besar_biaya) VALUES (?, ?, ?)',
            'isd',
            [$newPayId, $tenggat, $totalTagihan]
        );

        $conn->commit();
        $_SESSION['ws_booking_payment'] = [
            'pembayaran_id' => $newPayId,
            'nama_kamar' => $targetKamar['nama_kamar'],
            'jenis_kamar' => $targetKamar['jenis_kamar'],
            'waktu_sewa' => $waktuSewa,
            'bulan_sewa' => $bulanSewa,
            'tarif_bulanan' => $tarifBulanan,
            'total_tagihan' => $totalTagihan,
            'nominal_bayar' => $nominalBayarSekarang,
            'jenis_bayar' => $jenisBayar,
            'metode' => $metode,
            'alamat_pembayaran' => $alamatPembayaran,
            'tanggal_mulai' => $startIso,
            'tanggal_berakhir' => $endIso,
        ];
        ws_set_flash("Booking kamar {$targetKamar['nama_kamar']} ({$waktuSewa}) tersimpan · Silakan selesaikan pembayaran");
        header('Location: ' . ws_url('index.php?step=pembayaran'));
        exit;
    } catch (Throwable $ex) {
        $conn->rollback();
        ws_set_flash('Gagal melakukan booking kamar: ' . $ex->getMessage(), 'warn');
        header('Location: ' . ws_url("index.php?step=bayar&kamar_id={$kamarId}"));
        exit;
    }
}

$ctx = ws_get_global_context($conn);
$isPengelola = $ctx['is_pengelola'];
$totalKamar = $ctx['total_kamar'];
$terisiCount = $ctx['terisi_count'];
$kosongCount = $ctx['kosong_count'];
$myKamar = $ctx['my_kamar'];
$mySewa = $ctx['my_sewa'];
$activePenghuni = $ctx['active_penghuni'];

$bookingStep = (string) ($_GET['step'] ?? '');
if (isset($_GET['booking_done']) || (!in_array($bookingStep, ['pembayaran', 'sukses'], true) && isset($_SESSION['ws_booking_payment']))) {
    unset($_SESSION['ws_booking_payment']);
}
$bookingPayData = (!$isPengelola && isset($_SESSION['ws_booking_payment']) && is_array($_SESSION['ws_booking_payment']))
    ? $_SESSION['ws_booking_payment']
    : null;

$activeNav = 'home';
if ($isPengelola) {
    $pageTitle = 'Dashboard';
    $pageSub = "Ringkasan {$totalKamar} kamar, penghuni & pembayaran";
} elseif ($bookingPayData && $bookingStep === 'pembayaran') {
    $pageTitle = 'Pembayaran Booking';
    $pageSub = $bookingPayData['nama_kamar'] . ' · ' . $bookingPayData['waktu_sewa'];
} elseif ($bookingPayData && $bookingStep === 'sukses') {
    $pageTitle = 'Booking Berhasil';
    $pageSub = $bookingPayData['nama_kamar'] . ' · Konfirmasi sewa aktif';
} else {
    $pageTitle = 'Kamar Saya';
    $pageSub = $myKamar
        ? ($myKamar['nama_kamar'] . ' · ' . $myKamar['jenis_kamar'])
        : 'Informasi kamar pribadi';
}

require __DIR__ . '/layout/header.php';

if ($isPengelola):

    $pemasukanRow = db_fetch_one(
        $conn,
        'SELECT COALESCE(SUM(
            CASE
                WHEN l.pembayaran_id IS NOT NULL THEN pm.besar_biaya
                WHEN c.pembayaran_id IS NOT NULL THEN c.besar_angsuran
                ELSE ROUND(pm.besar_biaya / 2)
            END
         ), 0) AS total_pemasukan
         FROM pembayaran pm
         LEFT JOIN lunas l ON l.pembayaran_id = pm.pembayaran_id
         LEFT JOIN cicilan c ON c.pembayaran_id = pm.pembayaran_id'
    );
    $totalPemasukan = (float) ($pemasukanRow['total_pemasukan'] ?? 0);

    $okupansiGedung = db_fetch_all($conn, 'SELECT * FROM v_ringkasan_okupansi_gedung');
    $selectedGedungChart = (int) ($_GET['gedung'] ?? ($okupansiGedung[0]['bangunan_id'] ?? 1));
    $dashPanelMode = ($_GET['panel'] ?? 'chart') === '3d' ? '3d' : 'chart';

    $featuredRoom = db_fetch_one(
        $conn,
        'SELECT k.*, fk.jenis_kamar, fk.tarif_bulanan, ph.nama AS nama_penghuni
         FROM kamar k
         JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
         JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
         LEFT JOIN penyewaan s ON s.kamar_id = k.kamar_id
         LEFT JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
         ORDER BY (s.penyewaan_id IS NOT NULL) ASC, k.kamar_id ASC
         LIMIT 1'
    );

    $cicilanTop = db_fetch_all(
        $conn,
        'SELECT pm.pembayaran_id, pm.besar_biaya, c.besar_angsuran, ph.nama, ph.no_telfon, k.nama_kamar, n.tenggat_pembayaran
         FROM cicilan c
         JOIN pembayaran pm ON pm.pembayaran_id = c.pembayaran_id
         JOIN penyewaan s ON s.penyewaan_id = pm.penyewaan_id
         JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
         JOIN kamar k ON k.kamar_id = s.kamar_id
         LEFT JOIN notifikasi n ON n.pembayaran_id = pm.pembayaran_id
         ORDER BY n.tenggat_pembayaran ASC, pm.pembayaran_id ASC
         LIMIT 3'
    );

    $residentRows = db_fetch_all(
        $conn,
        'SELECT s.penyewaan_id, s.kamar_id, s.waktu_sewa, s.tanggal_berakhir, ph.penghuni_id, ph.nama, ph.no_telfon, k.nama_kamar,
                CASE
                  WHEN EXISTS (
                    SELECT 1 FROM pembayaran pm2
                    JOIN cicilan c2 ON c2.pembayaran_id = pm2.pembayaran_id
                    LEFT JOIN lunas l2 ON l2.pembayaran_id = pm2.pembayaran_id
                    WHERE pm2.penyewaan_id = s.penyewaan_id AND l2.pembayaran_id IS NULL
                  ) THEN \'Cicilan\'
                  ELSE \'Lunas\'
                END AS status_bayar
         FROM penyewaan s
         JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
         JOIN kamar k ON k.kamar_id = s.kamar_id
         ORDER BY s.penyewaan_id ASC'
    );

    $acCountRow = db_fetch_one(
        $conn,
        'SELECT COUNT(*) AS cnt
         FROM kamar_fasil kf
         JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
         WHERE fk.jenis_kamar = \'AC\''
    );
    $acRoomCount = (int) ($acCountRow['cnt'] ?? 0);

    $pctRing = $totalKamar > 0 ? (int) round(($terisiCount / $totalKamar) * 100) : 0;
    $ringR = 68;
    $ringC = 2 * M_PI * $ringR;
    $ringOffset = $ringC - ($pctRing / 100) * $ringC;
?>
  <div class="fy-grid">

    <a href="<?= e(ws_url('kamar/index.php')) ?>" style="grid-area: s1;"
       class="fy-focus group relative flex cursor-pointer flex-col justify-between overflow-hidden rounded-[20px] border p-[18px] text-left transition-colors fy-hero border-transparent">
      <div class="flex w-full items-start justify-between gap-2">
        <span class="text-[13.5px] font-semibold text-white/85">Okupansi</span>
        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full border transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 border-white/20 bg-white/10 text-white">
          <?= ws_icon('arrow-up-right', 'h-3.5 w-3.5') ?>
        </span>
      </div>
      <div class="my-2.5 text-[clamp(24px,2.8vw,34px)] font-bold leading-none tracking-[-0.03em] tabular-nums text-white">
        <span class="tabular-nums"><?= (int) $terisiCount ?>/<?= (int) $totalKamar ?></span>
      </div>
      <div class="text-[12px] font-medium text-white/80"><?= (int) $kosongCount ?> kamar kosong</div>
    </a>

    <a href="<?= e(ws_url('pembayaran/index.php')) ?>" style="grid-area: s2;"
       class="fy-focus group relative flex cursor-pointer flex-col justify-between overflow-hidden rounded-[20px] border p-[18px] text-left transition-colors border-[var(--border)] bg-[var(--card)] text-[var(--card-foreground)] shadow-[var(--fy-shadow)] hover:border-[color-mix(in_srgb,var(--fy-700)_35%,var(--border))]">
      <div class="flex w-full items-start justify-between gap-2">
        <span class="text-[13.5px] font-semibold text-[var(--muted-foreground)]">Terkumpul</span>
        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full border transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 border-[var(--border)] bg-[var(--muted)] text-[var(--foreground)]">
          <?= ws_icon('arrow-up-right', 'h-3.5 w-3.5') ?>
        </span>
      </div>
      <div class="my-2.5 text-[clamp(24px,2.8vw,34px)] font-bold leading-none tracking-[-0.03em] tabular-nums">
        <?= e(format_short_jt($totalPemasukan)) ?>
      </div>
      <div class="text-[12px] font-medium text-[var(--muted-foreground)]">
        <?= (int) $ctx['lunas_count'] ?> lunas · <?= (int) $ctx['cicilan_count'] ?> cicilan
      </div>
    </a>

    <a href="<?= e(ws_url('pembayaran/index.php?filter=Cicilan')) ?>" style="grid-area: s3;"
       class="fy-focus group relative flex cursor-pointer flex-col justify-between overflow-hidden rounded-[20px] border p-[18px] text-left transition-colors border-[var(--border)] bg-[var(--card)] text-[var(--card-foreground)] shadow-[var(--fy-shadow)] hover:border-[color-mix(in_srgb,var(--fy-700)_35%,var(--border))]">
      <div class="flex w-full items-start justify-between gap-2">
        <span class="text-[13.5px] font-semibold text-[var(--muted-foreground)]">Cicilan Aktif</span>
        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full border transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 border-[var(--border)] bg-[var(--muted)] text-[var(--foreground)]">
          <?= ws_icon('arrow-up-right', 'h-3.5 w-3.5') ?>
        </span>
      </div>
      <div class="my-2.5 text-[clamp(24px,2.8vw,34px)] font-bold leading-none tracking-[-0.03em] tabular-nums">
        <?= (int) $ctx['cicilan_count'] ?>
      </div>
      <div class="text-[12px] font-medium text-[var(--muted-foreground)]">Menunggu pelunasan</div>
    </a>

    <a href="<?= e(ws_url('penghuni/index.php')) ?>" style="grid-area: s4;"
       class="fy-focus group relative flex cursor-pointer flex-col justify-between overflow-hidden rounded-[20px] border p-[18px] text-left transition-colors border-[var(--border)] bg-[var(--card)] text-[var(--card-foreground)] shadow-[var(--fy-shadow)] hover:border-[color-mix(in_srgb,var(--fy-700)_35%,var(--border))]">
      <div class="flex w-full items-start justify-between gap-2">
        <span class="text-[13.5px] font-semibold text-[var(--muted-foreground)]">Penghuni</span>
        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full border transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 border-[var(--border)] bg-[var(--muted)] text-[var(--foreground)]">
          <?= ws_icon('arrow-up-right', 'h-3.5 w-3.5') ?>
        </span>
      </div>
      <div class="my-2.5 text-[clamp(24px,2.8vw,34px)] font-bold leading-none tracking-[-0.03em] tabular-nums">
        <?= (int) $terisiCount ?>
      </div>
      <div class="text-[12px] font-medium text-[var(--muted-foreground)]"><?= (int) $ctx['laundry_count'] ?> paket laundry</div>
    </a>

    <section style="grid-area: an;" class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col justify-between">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="m-0 text-[15px] font-bold tracking-tight">
            <?= $dashPanelMode === 'chart' ? 'Okupansi Gedung' : 'Denah 3D · ' . e($featuredRoom['nama_kamar'] ?? 'Kamar') ?>
          </h2>
          <p class="mt-0.5 text-[12px] text-[var(--muted-foreground)]">
            <?= $dashPanelMode === 'chart'
              ? "{$terisiCount} terisi · {$kosongCount} kosong"
              : e(($featuredRoom['jenis_kamar'] ?? 'Non-AC') . ' · ' . format_rupiah($featuredRoom['tarif_bulanan'] ?? 1000000) . '/bln') ?>
          </p>
        </div>

        <div class="flex items-center gap-1 rounded-full border border-[var(--border)] bg-[var(--muted)] p-1">
          <a href="<?= e(ws_url('index.php?panel=chart&gedung=' . $selectedGedungChart)) ?>"
             class="cursor-pointer rounded-full border-0 px-3 py-1 text-[11.5px] font-semibold transition-colors <?= $dashPanelMode === 'chart' ? 'bg-[var(--card)] text-[var(--foreground)] shadow-sm' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
            Semua Gedung
          </a>
          <a href="<?= e(ws_url('index.php?panel=3d')) ?>"
             class="cursor-pointer rounded-full border-0 px-3 py-1 text-[11.5px] font-semibold transition-colors <?= $dashPanelMode === '3d' ? 'bg-[var(--card)] text-[var(--foreground)] shadow-sm' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
            3D Kamar
          </a>
        </div>
      </div>

      <?php if ($dashPanelMode === 'chart'): ?>
        <div class="mx-auto mt-3 grid gap-4 pt-2 sm:gap-6 <?= count($okupansiGedung) <= 2 ? 'max-w-[300px] grid-cols-2' : 'grid-cols-4' ?>">
          <?php foreach ($okupansiGedung as $idx => $g):
            $gTotal = (int) $g['total_kamar'];
            $gTerisi = (int) $g['terisi'];
            $pct = $gTotal > 0 ? (int) round(($gTerisi / $gTotal) * 100) : 0;
            $fillPct = max($pct, $gTerisi > 0 ? 16 : 8);
            $active = ((int) $g['bangunan_id'] === $selectedGedungChart);
            $code = str_replace([' Belakang', ' Depan'], [' Blkg', ' Dpn'], $g['nama_bangunan']);
            $bgBar = $active
              ? 'linear-gradient(180deg,var(--fy-600),var(--fy-950))'
              : ($idx % 2 === 0 ? 'linear-gradient(180deg,var(--fy-700),var(--fy-800))' : 'var(--fy-600)');
          ?>
            <a href="<?= e(ws_url('index.php?panel=chart&gedung=' . (int) $g['bangunan_id'])) ?>"
               class="fy-focus group flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-0 bg-transparent p-1 text-center">
              <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums transition-colors <?= $active ? 'bg-[var(--fy-950)] text-[#f1f8f3]' : 'bg-[var(--muted)] text-[var(--muted-foreground)] group-hover:text-[var(--foreground)]' ?>">
                <?= $gTerisi ?>/<?= $gTotal ?>
              </span>
              <div class="fy-hatch relative flex h-[156px] w-full max-w-[68px] items-end overflow-hidden rounded-[99px] p-1">
                <div class="w-full rounded-[99px]" style="height: <?= $fillPct ?>%; background: <?= $bgBar ?>;"></div>
              </div>
              <div class="text-[12.5px] font-bold tracking-tight text-[var(--foreground)]"><?= e($code) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="mt-3 overflow-hidden rounded-[16px]">
          <?php
          $d3_room_name = $featuredRoom['nama_kamar'] ?? 'Kamar';
          $d3_jenis = $featuredRoom['jenis_kamar'] ?? 'Non-AC';
          $d3_tarif_label = format_rupiah($featuredRoom['tarif_bulanan'] ?? 1000000) . '/bln';
          $d3_status_label = !empty($featuredRoom['nama_penghuni']) ? $featuredRoom['nama_penghuni'] : 'Kosong';
          $d3_height = 250;
          require __DIR__ . '/layout/denah_3d_widget.php';
          ?>
        </div>
      <?php endif; ?>
    </section>

    <section style="grid-area: re;" class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col justify-between gap-3">
      <div class="flex items-center justify-between gap-2">
        <h2 class="m-0 text-[15px] font-bold tracking-tight">Tenggat Cicilan</h2>
        <a href="<?= e(ws_url('pembayaran/index.php')) ?>" class="cursor-pointer border-0 bg-transparent text-[12px] font-semibold text-[var(--fy-text)]">
          Semua
        </a>
      </div>

      <div class="flex flex-col gap-2">
        <?php if (empty($cicilanTop)): ?>
          <div class="rounded-2xl bg-[var(--muted)] p-4 text-center text-[12.5px] text-[var(--muted-foreground)]">
            Semua tagihan lunas
          </div>
        <?php else: ?>
          <?php foreach ($cicilanTop as $cRow):
            $tenggatC = $cRow['tenggat_pembayaran'] ?? '2026-12-10';
            $cDaysLeft = hitung_sisa_hari($tenggatC);
            $sisaC = max(0.0, (float) $cRow['besar_biaya'] - (float) ($cRow['besar_angsuran'] ?? 0));
            $tglC = format_tanggal_indo($tenggatC);
            $waCicilan = null;
            if ($cDaysLeft <= 3) {
                $statusT = $cDaysLeft < 0
                    ? 'sudah lewat ' . abs($cDaysLeft) . " hari ({$tglC})"
                    : ($cDaysLeft === 0 ? "jatuh tempo hari ini ({$tglC})" : "akan jatuh tempo {$cDaysLeft} hari lagi ({$tglC})");
                $waCicilan = ws_wa_link(
                    $cRow['no_telfon'],
                    "Halo {$cRow['nama']}, pengingat pembayaran cicilan kamar {$cRow['nama_kamar']} sebesar " . format_rupiah($sisaC) . " {$statusT}. Mohon segera diselesaikan ke rekening Bu Novi."
                );
            }
          ?>
            <div class="flex items-center justify-between gap-2 rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2.5">
              <div class="min-w-0">
                <div class="truncate text-[13px] font-semibold"><?= e($cRow['nama']) ?></div>
                <div class="truncate text-[11px] text-[var(--muted-foreground)]">
                  <?= e($cRow['nama_kamar']) ?> · Sisa <?= e(format_short_jt($sisaC)) ?> · <?= e($tglC) ?>
                </div>
              </div>
              <div class="flex items-center gap-1.5 shrink-0">
                <?php if ($waCicilan): ?>
                  <a href="<?= e($waCicilan) ?>" target="_blank" rel="noreferrer"
                     title="Kirim Pengingat WA (H-3)"
                     class="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--card)] px-2.5 py-1 text-[11px] font-semibold text-[var(--fy-text)]">
                    WA
                  </a>
                <?php endif; ?>
                <form method="post" action="<?= e(ws_url('pembayaran/pay.php')) ?>" style="margin:0;">
                  <input type="hidden" name="pembayaran_id" value="<?= (int) $cRow['pembayaran_id'] ?>" />
                  <input type="hidden" name="pay_action" value="lunasi" />
                  <input type="hidden" name="redirect" value="<?= e(ws_url('index.php')) ?>" />
                  <button type="submit" class="fy-focus cursor-pointer rounded-full border-0 bg-[var(--fy-mark-bg)] px-2.5 py-1 text-[11px] font-semibold text-[var(--fy-strong)]">
                    Lunasi
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <section style="grid-area: tm;" class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col justify-between gap-3">
      <div class="flex items-center justify-between gap-2">
        <h2 class="m-0 text-[15px] font-bold tracking-tight">Penghuni (<?= count($residentRows) ?>)</h2>
        <div class="flex items-center gap-3">
          <a href="<?= e(ws_url('penghuni/index.php')) ?>" class="cursor-pointer border-0 bg-transparent text-[12px] font-semibold text-[var(--fy-text)]">
            Tabel CRUD
          </a>
          <a href="<?= e(ws_url('kamar/index.php')) ?>" class="cursor-pointer border-0 bg-transparent text-[12px] font-semibold text-[var(--muted-foreground)]">
            Denah <?= (int) $totalKamar ?>
          </a>
        </div>
      </div>

      <div class="flex flex-col gap-2">
        <?php foreach (array_slice($residentRows, 0, 5) as $rRow):
          $isCicilan = ($rRow['status_bayar'] === 'Cicilan');
          $pillCls = $isCicilan ? 'bg-[var(--fy-amber-bg)] text-[var(--fy-amber)]' : 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]';
          $rDaysLeft = hitung_sisa_hari($rRow['tanggal_berakhir'] ?? null);
          $waSewaUrl = null;
          if ($rDaysLeft <= 3) {
              $tglEnd = format_tanggal_indo($rRow['tanggal_berakhir']);
              $msgS = $rDaysLeft < 0
                  ? "Halo {$rRow['nama']}, masa sewa kamar {$rRow['nama_kamar']} sudah habis pada {$tglEnd} (" . abs($rDaysLeft) . " hari lewat). Mohon konfirmasi ke pengelola."
                  : ($rDaysLeft === 0
                      ? "Halo {$rRow['nama']}, masa sewa kamar {$rRow['nama_kamar']} habis hari ini ({$tglEnd}). Mohon konfirmasi perpanjangan ke Bu Novi."
                      : "Halo {$rRow['nama']}, masa sewa kamar {$rRow['nama_kamar']} akan habis dalam {$rDaysLeft} hari ({$tglEnd}). Mohon konfirmasi perpanjangan ke Bu Novi.");
              $waSewaUrl = ws_wa_link($rRow['no_telfon'], $msgS);
          }
        ?>
          <div class="flex items-center justify-between gap-2.5 rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2">
            <div class="flex min-w-0 items-center gap-2.5">
              <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[var(--fy-soft)] text-[11px] font-bold text-[var(--fy-text)]">
                <?= e(ws_initials($rRow['nama'])) ?>
              </span>
              <div class="min-w-0">
                <div class="truncate text-[13px] font-semibold"><?= e($rRow['nama']) ?></div>
                <div class="truncate text-[11px] text-[var(--muted-foreground)]">
                  <?= e($rRow['nama_kamar']) ?> · <?= e($rRow['waktu_sewa']) ?><?= $rDaysLeft < 0 ? ' · <span class="text-[var(--fy-rose)] font-semibold">Lewat ' . abs($rDaysLeft) . ' hr</span>' : ($rDaysLeft <= 7 ? ' · <span class="text-[var(--fy-amber)] font-semibold">Sisa ' . $rDaysLeft . ' hr</span>' : '') ?>
                </div>
              </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <?php if ($waSewaUrl): ?>
                <a href="<?= e($waSewaUrl) ?>" target="_blank" rel="noreferrer"
                   title="Kirim Pengingat WA (H-3)"
                   class="rounded-full border border-[var(--border)] bg-[var(--card)] px-2 py-0.5 text-[10.5px] font-semibold text-[var(--fy-text)]">
                  WA
                </a>
              <?php endif; ?>
              <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold <?= $pillCls ?>">
                <?= e($rRow['status_bayar']) ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section style="grid-area: pg;" class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col justify-between gap-2">
      <div class="flex items-center justify-between">
        <h2 class="m-0 text-[15px] font-bold tracking-tight">Rasio Hunian</h2>
        <span class="text-[12px] font-semibold text-[var(--muted-foreground)]"><?= (int) $totalKamar ?> Kamar</span>
      </div>

      <div class="flex flex-col items-center justify-between gap-4 pt-1">
        <div class="relative flex h-[168px] w-[168px] items-center justify-center">
          <svg viewBox="0 0 168 168" class="h-full w-full -rotate-90">
            <circle cx="84" cy="84" r="<?= $ringR ?>" fill="none" stroke="var(--muted)" stroke-width="16" />
            <circle cx="84" cy="84" r="<?= $ringR ?>" fill="none" stroke="var(--fy-700)" stroke-width="16"
                    stroke-linecap="round"
                    stroke-dasharray="<?= number_format($ringC, 2, '.', '') ?>"
                    stroke-dashoffset="<?= number_format($ringOffset, 2, '.', '') ?>" />
          </svg>
          <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
            <span class="text-[28px] font-bold leading-none tracking-[-0.03em] tabular-nums"><?= $terisiCount ?>/<?= $totalKamar ?></span>
            <span class="mt-1 text-[11.5px] font-medium text-[var(--muted-foreground)]">Kamar terisi</span>
          </div>
        </div>

        <div class="grid w-full grid-cols-3 gap-2 border-t border-[var(--border)] pt-3">
          <div class="flex flex-col items-center text-center">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[var(--muted-foreground)]">
              <i class="h-2 w-2 rounded-full" style="background: var(--fy-hatch);"></i>
              Kosong
            </span>
            <span class="mt-0.5 text-[13px] font-bold tabular-nums text-[var(--foreground)]"><?= (int) $kosongCount ?></span>
          </div>
          <div class="flex flex-col items-center text-center">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[var(--muted-foreground)]">
              <i class="h-2 w-2 rounded-full" style="background: var(--fy-700);"></i>
              AC
            </span>
            <span class="mt-0.5 text-[13px] font-bold tabular-nums text-[var(--foreground)]"><?= (int) $acRoomCount ?></span>
          </div>
          <div class="flex flex-col items-center text-center">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[var(--muted-foreground)]">
              <i class="h-2 w-2 rounded-full" style="background: var(--fy-600);"></i>
              Lunas
            </span>
            <span class="mt-0.5 text-[13px] font-bold tabular-nums text-[var(--foreground)]"><?= (int) $ctx['lunas_count'] ?></span>
          </div>
        </div>
      </div>
    </section>

    <div class="fy-side">
      <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col gap-2.5">
        <div class="flex items-center justify-between">
          <h2 class="m-0 text-[15px] font-bold tracking-tight">Akses Cepat</h2>
          <?= ws_icon('sparkles', 'h-4 w-4 text-[var(--fy-700)]') ?>
        </div>
        <div class="flex flex-col gap-2">
          <a href="<?= e(ws_url('kamar/index.php')) ?>"
             class="fy-focus flex w-full cursor-pointer items-center justify-between rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2.5 text-left text-[12.5px] font-semibold transition-colors hover:bg-[var(--fy-soft)]">
            <span>Kursi <?= (int) $totalKamar ?> Kamar</span>
            <?= ws_icon('chevron-right', 'h-4 w-4 text-[var(--muted-foreground)]') ?>
          </a>
          <a href="<?= e(ws_url('index.php?panel=3d')) ?>"
             class="fy-focus flex w-full cursor-pointer items-center justify-between rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2.5 text-left text-[12.5px] font-semibold transition-colors hover:bg-[var(--fy-soft)]">
            <span>Preview 3D AC/Non-AC</span>
            <?= ws_icon('chevron-right', 'h-4 w-4 text-[var(--muted-foreground)]') ?>
          </a>
          <a href="<?= e(ws_url('fasilitas/index.php')) ?>"
             class="fy-focus flex w-full cursor-pointer items-center justify-between rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2.5 text-left text-[12.5px] font-semibold transition-colors hover:bg-[var(--fy-soft)]">
            <span>Fasilitas Semua Gedung</span>
            <?= ws_icon('chevron-right', 'h-4 w-4 text-[var(--muted-foreground)]') ?>
          </a>
        </div>
      </section>

      <?php $dashBank = ws_bank_info(); ?>
      <section class="fy-swirl fy-grow flex flex-col justify-between rounded-[20px] p-[18px]">
        <div>
          <div class="text-[11px] font-semibold uppercase tracking-[0.08em] text-white/75">
            Rekening Tujuan
          </div>
          <div class="mt-1.5 text-[20px] font-bold leading-tight tracking-tight text-white">
            <?= e($ctx['pengelola']['nama'] ?? 'Bu Novi') ?>
          </div>
          <div class="mt-1 text-[12px] font-semibold text-white/85">
            <?= e($dashBank['bank']) ?> · <?= e($dashBank['no_rekening']) ?>
          </div>
          <div class="mt-0.5 text-[11.5px] text-white/75">
            Telp/WA: <?= e($ctx['pengelola']['no_telfon'] ?? '') ?>
          </div>
        </div>
        <div class="mt-4 flex items-center gap-2">
          <a href="<?= e(ws_url('pembayaran/index.php')) ?>"
             class="fy-focus cursor-pointer rounded-full border-0 bg-white px-4 py-2 text-[12px] font-bold text-[#0f291c] transition-opacity hover:opacity-90">
            Cek Pembayaran
          </a>
        </div>
      </section>
    </div>
  </div>

<?php elseif ($bookingPayData && $bookingStep === 'pembayaran'):
    $bankInfo = ws_bank_info();
    $chosenMethod = $bookingPayData['metode'] ?? 'transfer';
    $adminPhonePay = ws_format_wa_phone($ctx['pengelola']['no_telfon'] ?? '081210000001');
    $suksesUrl = ws_url('index.php?step=sukses');
?>
  <div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-[20px] border border-[var(--border)] bg-[var(--card)] px-4 py-3.5 shadow-[var(--fy-shadow)]">
      <div class="flex items-center gap-3 min-w-0">
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[var(--fy-soft)] text-[var(--fy-text)]">
          <?= ws_icon('receipt', 'h-4 w-4') ?>
        </span>
        <div class="min-w-0">
          <div class="text-[13.5px] font-bold text-[var(--foreground)]">Menunggu Pembayaran</div>
        </div>
      </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-12">
      <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-5 shadow-[var(--fy-shadow)] lg:col-span-7 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="m-0 text-[16px] font-bold tracking-tight">Instruksi Pembayaran Resmi</h2>
            <p class="mt-0.5 mb-0 text-[12px] text-[var(--muted-foreground)]">
              <?= e($bookingPayData['alamat_pembayaran']) ?> · <?= e($bankInfo['bank']) ?>
            </p>
          </div>
          <div class="flex items-center gap-1 rounded-full border border-[var(--border)] bg-[var(--muted)] p-1">
            <button type="button" data-pay-tab="transfer"
                    class="ws-pay-tab cursor-pointer rounded-full border-0 px-3 py-1 text-[11.5px] font-semibold transition-colors <?= $chosenMethod === 'transfer' ? 'bg-[var(--fy-700)] text-white' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
              Transfer Bank
            </button>
            <button type="button" data-pay-tab="qris"
                    class="ws-pay-tab cursor-pointer rounded-full border-0 px-3 py-1 text-[11.5px] font-semibold transition-colors <?= $chosenMethod === 'qris' ? 'bg-[var(--fy-700)] text-white' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
              QRIS
            </button>
            <button type="button" data-pay-tab="tunai"
                    class="ws-pay-tab cursor-pointer rounded-full border-0 px-3 py-1 text-[11.5px] font-semibold transition-colors <?= $chosenMethod === 'tunai' ? 'bg-[var(--fy-700)] text-white' : 'bg-transparent text-[var(--muted-foreground)]' ?>">
              Tunai
            </button>
          </div>
        </div>

        <div id="ws-pay-panel-transfer" style="display: <?= $chosenMethod === 'transfer' ? 'flex' : 'none' ?>;" class="flex-col gap-3 rounded-2xl border border-[var(--border)] bg-[var(--muted)] p-4">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[12px] font-semibold text-[var(--muted-foreground)]">Bank Tujuan</span>
            <span class="rounded-full bg-[var(--fy-mark-bg)] px-2.5 py-0.5 text-[11.5px] font-bold text-[var(--fy-strong)]">
              <?= e($bankInfo['bank']) ?>
            </span>
          </div>
          <div class="rounded-xl border border-[var(--border)] bg-[var(--card)] p-3.5 flex flex-wrap items-center justify-between gap-3">
            <div>
              <div class="text-[11px] font-semibold text-[var(--muted-foreground)] uppercase tracking-[0.06em]">Nomor Rekening Bu Novi</div>
              <div class="mt-0.5 text-[22px] font-bold tracking-[0.08em] tabular-nums text-[var(--foreground)]" id="ws-norek-text">
                <?= e($bankInfo['no_rekening']) ?>
              </div>
              <div class="mt-0.5 text-[12px] font-medium text-[var(--muted-foreground)]">
                a.n. <strong class="text-[var(--foreground)]"><?= e($bankInfo['atas_nama']) ?></strong>
              </div>
            </div>
            <button type="button" id="ws-copy-norek" class="wisma-btn-sm is-primary">
              Salin Rekening
            </button>
          </div>
          <div class="text-[12px] text-[var(--muted-foreground)] leading-relaxed">
            Silakan transfer sesuai nominal <strong class="text-[var(--foreground)]"><?= e(format_rupiah($bookingPayData['nominal_bayar'])) ?></strong> ke rekening di atas. Konfirmasi otomatis diproses oleh sistem.
          </div>
        </div>

        <div id="ws-pay-panel-qris" style="display: <?= $chosenMethod === 'qris' ? 'flex' : 'none' ?>;" class="flex-col items-center gap-3 rounded-2xl border border-[var(--border)] bg-[var(--muted)] p-4 text-center">
          <img src="<?= e(ws_url('assets/images/qris-bu-novi.svg')) ?>"
               alt="QRIS Bu Novi"
               style="width: 220px; max-width: 100%; height: auto; border-radius: 14px; border: 1px solid var(--border); background: #ffffff;" />
          <div class="text-[13px] font-bold text-[var(--foreground)] tabular-nums">
            Nominal: <?= e(format_rupiah($bookingPayData['nominal_bayar'])) ?>
          </div>
        </div>

        <div id="ws-pay-panel-tunai" style="display: <?= $chosenMethod === 'tunai' ? 'flex' : 'none' ?>;" class="flex-col gap-3 rounded-2xl border border-[var(--border)] bg-[var(--muted)] p-4">
          <div class="text-[14px] font-bold text-[var(--foreground)]">Pembayaran Tunai Langsung</div>
          <div class="text-[12.5px] text-[var(--muted-foreground)] leading-relaxed">
            Lakukan pembayaran tunai senilai <strong class="text-[var(--foreground)]"><?= e(format_rupiah($bookingPayData['nominal_bayar'])) ?></strong> langsung kepada <strong class="text-[var(--foreground)]"><?= e($ctx['pengelola']['nama'] ?? 'Bu Novi') ?></strong> (<?= e($ctx['pengelola']['no_telfon'] ?? '081210000001') ?>).
          </div>
          <?php if ($adminPhonePay): ?>
            <a href="<?= e('https://wa.me/' . $adminPhonePay . '?text=' . rawurlencode("Halo Bu Novi, saya telah booking kamar {$bookingPayData['nama_kamar']} ({$bookingPayData['waktu_sewa']}) dan akan membayar tunai sebesar " . format_rupiah($bookingPayData['nominal_bayar']))) ?>"
               target="_blank" rel="noreferrer" class="wisma-btn-sm is-primary w-fit">
              Konfirmasi ke WhatsApp Bu Novi
            </a>
          <?php endif; ?>
        </div>
      </section>

      <div class="lg:col-span-5 flex flex-col gap-3">
        <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-5 shadow-[var(--fy-shadow)] flex flex-col gap-3">
          <div class="text-[14px] font-bold text-[var(--foreground)]">Ringkasan Tagihan Booking</div>
          <div class="flex flex-col gap-2 text-[12.5px]">
            <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
              <span class="text-[var(--muted-foreground)]">Kamar</span>
              <span class="font-semibold"><?= e($bookingPayData['nama_kamar']) ?> (<?= e($bookingPayData['jenis_kamar']) ?>)</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
              <span class="text-[var(--muted-foreground)]">Durasi Sewa</span>
              <span class="font-semibold"><?= e($bookingPayData['waktu_sewa']) ?> (<?= (int) $bookingPayData['bulan_sewa'] ?> bln)</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
              <span class="text-[var(--muted-foreground)]">Tarif per Bulan</span>
              <span class="font-semibold tabular-nums"><?= e(format_rupiah($bookingPayData['tarif_bulanan'])) ?></span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
              <span class="text-[var(--muted-foreground)]">Total Tagihan (<?= (int) $bookingPayData['bulan_sewa'] ?> bln)</span>
              <span class="font-bold tabular-nums"><?= e(format_rupiah($bookingPayData['total_tagihan'])) ?></span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-[var(--fy-soft)] px-3 py-2.5">
              <span class="font-semibold text-[var(--foreground)]">
                <?= $bookingPayData['jenis_bayar'] === 'Lunas' ? 'Bayar Lunas Sekarang' : 'Cicilan Pertama' ?>
              </span>
              <span class="text-[15px] font-bold tabular-nums text-[var(--fy-text)]">
                <?= e(format_rupiah($bookingPayData['nominal_bayar'])) ?>
              </span>
            </div>
          </div>

          <a href="<?= e($suksesUrl) ?>" class="fy-focus fy-primary w-full cursor-pointer rounded-full border-0 py-3 text-center text-[13.5px] font-bold">
            Saya Sudah Bayar · Lanjut
          </a>
        </section>
      </div>
    </div>
  </div>
  <script>
    (function () {
      const nextUrl = <?= json_encode($suksesUrl) ?>;
      setTimeout(() => {
        window.location.href = nextUrl;
      }, 10000);

      document.querySelectorAll('.ws-pay-tab').forEach((btn) => {
        btn.addEventListener('click', () => {
          const tab = btn.getAttribute('data-pay-tab');
          document.querySelectorAll('.ws-pay-tab').forEach((b) => {
            const active = b === btn;
            b.classList.toggle('bg-[var(--fy-700)]', active);
            b.classList.toggle('text-white', active);
            b.classList.toggle('bg-transparent', !active);
            b.classList.toggle('text-[var(--muted-foreground)]', !active);
          });
          ['transfer', 'qris', 'tunai'].forEach((k) => {
            const p = document.getElementById('ws-pay-panel-' + k);
            if (p) p.style.display = (k === tab) ? 'flex' : 'none';
          });
        });
      });

      const copyBtn = document.getElementById('ws-copy-norek');
      const norekEl = document.getElementById('ws-norek-text');
      if (copyBtn && norekEl && navigator.clipboard) {
        copyBtn.addEventListener('click', () => {
          navigator.clipboard.writeText(norekEl.textContent.replace(/\s+/g, '')).then(() => {
            copyBtn.textContent = 'Tersalin!';
            setTimeout(() => { copyBtn.textContent = 'Salin Rekening'; }, 2000);
          }).catch(() => {});
        });
      }
    })();
  </script>

<?php elseif ($bookingPayData && $bookingStep === 'sukses'): ?>
  <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-5 shadow-[var(--fy-shadow)] flex flex-col items-center gap-4 text-center" style="max-width: 560px; margin: 12px auto;">
    <span class="grid place-items-center rounded-full bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]" style="width: 64px; height: 64px;">
      <?= ws_icon('check', 'h-8 w-8') ?>
    </span>
    <div>
      <span class="inline-flex items-center whitespace-nowrap rounded-full px-3 py-1 text-[11.5px] font-bold bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]">
        Pembayaran &amp; Booking Berhasil
      </span>
      <h2 class="mt-2.5 mb-1 text-[22px] font-bold tracking-tight text-[var(--foreground)]">
        Kamar <?= e($bookingPayData['nama_kamar']) ?> Resmi Dipesan!
      </h2>
      <p class="m-0 text-[13px] text-[var(--muted-foreground)]">
        Terima kasih, pembayaran telah tercatat.
      </p>
    </div>

    <div class="flex w-full flex-col gap-2 rounded-2xl border border-[var(--border)] bg-[var(--muted)] p-4 text-[12.5px]">
      <div class="flex items-center justify-between">
        <span class="text-[var(--muted-foreground)]">Kamar &amp; Tipe</span>
        <span class="font-bold"><?= e($bookingPayData['nama_kamar']) ?> · <?= e($bookingPayData['jenis_kamar']) ?></span>
      </div>
      <div class="flex items-center justify-between">
        <span class="text-[var(--muted-foreground)]">Masa Sewa</span>
        <span class="font-semibold"><?= e($bookingPayData['waktu_sewa']) ?> (<?= e(format_tanggal_indo($bookingPayData['tanggal_mulai'])) ?> – <?= e(format_tanggal_indo($bookingPayData['tanggal_berakhir'])) ?>)</span>
      </div>
      <div class="flex items-center justify-between">
        <span class="text-[var(--muted-foreground)]">Total Tagihan</span>
        <span class="font-bold tabular-nums"><?= e(format_rupiah($bookingPayData['total_tagihan'])) ?></span>
      </div>
      <div class="flex items-center justify-between">
        <span class="text-[var(--muted-foreground)]">Status Pembayaran</span>
        <span class="font-bold text-[var(--fy-strong)]">
          <?= e($bookingPayData['jenis_bayar']) ?> (<?= e(format_rupiah($bookingPayData['nominal_bayar'])) ?> terbayar)
        </span>
      </div>
    </div>

    <a href="<?= e(ws_url('index.php?booking_done=1')) ?>"
       class="fy-focus fy-primary w-full cursor-pointer rounded-full border-0 py-3 text-center text-[13.5px] font-bold">
      Masuk ke Kamar Saya
    </a>
  </section>

<?php elseif ($myKamar && $mySewa && $activePenghuni):

    $mySisaHari = hitung_sisa_hari($mySewa['tanggal_berakhir']);
    $myKelompok = ((int) $myKamar['bangunan_id'] <= 2) ? 'G1' : 'G2';
    $myFasilBersama = db_fetch_one(
        $conn,
        'SELECT * FROM fasilitas_bersama WHERE bangunan_id = ?',
        'i',
        [(int) $myKamar['bangunan_id']]
    );
    $myPetugasList = db_fetch_all(
        $conn,
        'SELECT pt.*
         FROM petugas pt
         JOIN pengelolaan pg ON pg.petugas_id = pt.petugas_id
         WHERE pg.bangunan_id = ?
         ORDER BY pt.petugas_id ASC',
        'i',
        [(int) $myKamar['bangunan_id']]
    );
?>
  <div class="flex flex-col gap-4">
    <div class="grid gap-3 md:grid-cols-3">
      <div class="fy-focus group relative flex flex-col justify-between overflow-hidden rounded-[20px] border p-[18px] text-left fy-hero border-transparent">
        <div class="flex w-full items-start justify-between gap-2">
          <span class="text-[13.5px] font-semibold text-white/85">Kamar Saya</span>
          <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full border border-white/20 bg-white/10 text-white">
            <?= ws_icon('arrow-up-right', 'h-3.5 w-3.5') ?>
          </span>
        </div>
        <div class="my-2.5 text-[clamp(24px,2.8vw,34px)] font-bold leading-none tracking-[-0.03em] tabular-nums text-white">
          <?= e($myKamar['nama_kamar']) ?>
        </div>
        <div class="text-[12px] font-medium text-white/80">
          <?= e($myKamar['jenis_kamar']) ?> · Lantai <?= (int) $myKamar['lantai_kamar'] ?>
        </div>
      </div>

      <div class="fy-focus group relative flex flex-col justify-between overflow-hidden rounded-[20px] border p-[18px] text-left border-[var(--border)] bg-[var(--card)] text-[var(--card-foreground)] shadow-[var(--fy-shadow)]">
        <div class="flex w-full items-start justify-between gap-2">
          <span class="text-[13.5px] font-semibold text-[var(--muted-foreground)]">Sisa Masa Sewa</span>
          <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full border border-[var(--border)] bg-[var(--muted)] text-[var(--foreground)]">
            <?= ws_icon('arrow-up-right', 'h-3.5 w-3.5') ?>
          </span>
        </div>
        <div class="my-2.5 text-[clamp(24px,2.8vw,34px)] font-bold leading-none tracking-[-0.03em] tabular-nums">
          <span class="tabular-nums"><?= (int) $mySisaHari ?> hr</span>
        </div>
        <div class="text-[12px] font-medium text-[var(--muted-foreground)]">
          s/d <?= e(format_tanggal_indo($mySewa['tanggal_berakhir'])) ?>
        </div>
      </div>

      <div class="fy-focus group relative flex flex-col justify-between overflow-hidden rounded-[20px] border p-[18px] text-left border-[var(--border)] bg-[var(--card)] text-[var(--card-foreground)] shadow-[var(--fy-shadow)]">
        <div class="flex w-full items-start justify-between gap-2">
          <span class="text-[13.5px] font-semibold text-[var(--muted-foreground)]">Periode Sewa</span>
          <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full border border-[var(--border)] bg-[var(--muted)] text-[var(--foreground)]">
            <?= ws_icon('arrow-up-right', 'h-3.5 w-3.5') ?>
          </span>
        </div>
        <div class="my-2.5 text-[clamp(24px,2.8vw,34px)] font-bold leading-none tracking-[-0.03em] tabular-nums">
          <?= e($mySewa['waktu_sewa']) ?>
        </div>
        <div class="text-[12px] font-medium text-[var(--muted-foreground)]">
          Mulai <?= e(format_tanggal_indo($mySewa['tanggal_mulai'])) ?>
        </div>
      </div>
    </div>

    <?php if (ws_get_reminder_h3() && $mySisaHari <= 7):
      $isExpired = ($mySisaHari < 0);
      $alertBg = $isExpired ? 'bg-[var(--fy-rose-bg)] text-[var(--fy-rose)]' : 'bg-[var(--fy-amber-bg)] text-[var(--fy-amber)]';
      $alertTitle = $isExpired
        ? 'Masa sewa kost Anda sudah berakhir (' . abs($mySisaHari) . ' hari lewat)'
        : ($mySisaHari === 0
            ? 'Masa sewa kost Anda habis hari ini'
            : "Masa sewa kost akan habis dalam {$mySisaHari} hari");
      $alertSub = $isExpired
        ? 'Berakhir ' . format_tanggal_indo($mySewa['tanggal_berakhir']) . ' · Admin berhak mengosongkan kamar dan menghapus data penghuni jika belum diperpanjang.'
        : 'Berakhir pada ' . format_tanggal_indo($mySewa['tanggal_berakhir']) . ' · Segera hubungi pengelola (' . ($ctx['pengelola']['nama'] ?? 'Bu Novi') . ') untuk perpanjangan sewa.';
    ?>
      <div role="alert" class="flex flex-wrap items-center justify-between gap-3 rounded-[20px] border border-[var(--border)] px-4 py-3.5 shadow-[var(--fy-shadow)] <?= $alertBg ?>">
        <div class="flex items-center gap-3 min-w-0">
          <?= ws_icon('bell', 'h-5 w-5 shrink-0') ?>
          <div class="min-w-0">
            <div class="text-[13.5px] font-bold"><?= e($alertTitle) ?></div>
            <div class="text-[12px] font-medium" style="opacity: 0.9;"><?= e($alertSub) ?></div>
          </div>
        </div>
        <a href="<?= e(ws_url('pengaturan/index.php')) ?>"
           class="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--card)] px-3.5 py-1.5 text-[11.5px] font-semibold text-[var(--foreground)]">
          Kontak Pengelola
        </a>
      </div>
    <?php endif; ?>

    <div class="grid gap-4 xl:grid-cols-12">
      <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] xl:col-span-8 flex flex-col gap-3">
        <div class="flex items-center justify-between gap-2">
          <div>
            <h2 class="m-0 text-[15px] font-bold tracking-tight">
              Denah 3D · <?= e($myKamar['nama_kamar']) ?>
            </h2>
            <p class="mt-0.5 text-[12px] text-[var(--muted-foreground)]">
              <?= e($myKamar['jenis_kamar']) ?> · <?= e($myKamar['furnitur']) ?>
            </p>
          </div>
          <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]">
            Kamar Pribadi
          </span>
        </div>
        <?php
        $d3_room_name = $myKamar['nama_kamar'];
        $d3_jenis = $myKamar['jenis_kamar'];
        $d3_tarif_label = 'Kamar Pribadi';
        $d3_status_label = $activePenghuni['nama'];
        $d3_height = 320;
        require __DIR__ . '/layout/denah_3d_widget.php';
        ?>
      </section>

      <div class="xl:col-span-4 flex flex-col gap-4">
        <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] flex flex-col gap-2.5 text-[12.5px]">
          <h2 class="m-0 mb-1 text-[15px] font-bold tracking-tight">Informasi Kamar</h2>
          <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
            <span class="text-[var(--muted-foreground)]">Gedung</span>
            <span class="font-semibold">Gedung <?= e($myKelompok) ?></span>
          </div>
          <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
            <span class="text-[var(--muted-foreground)]">Tipe Kamar</span>
            <span class="font-semibold"><?= e($myKamar['jenis_kamar']) ?></span>
          </div>
          <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
            <span class="text-[var(--muted-foreground)]">Kamar Mandi</span>
            <span class="font-semibold"><?= e($myKamar['kamar_mandi']) ?></span>
          </div>
          <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
            <span class="text-[var(--muted-foreground)]">Layanan Laundry</span>
            <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold <?= $activePenghuni['laundry'] === 'Laundry' ? 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]' : 'bg-[var(--muted)] text-[var(--muted-foreground)]' ?>">
              <?= $activePenghuni['laundry'] === 'Laundry' ? 'Aktif' : 'Nonaktif' ?>
            </span>
          </div>
          <?php if ($myFasilBersama): ?>
            <div class="rounded-xl bg-[var(--muted)] px-3 py-2.5 text-[12px] text-[var(--muted-foreground)]">
              <div class="font-semibold text-[var(--foreground)]">Fasilitas Bersama</div>
              <div class="mt-0.5">
                <?= e($myFasilBersama['wi_fi']) ?>, <?= e($myFasilBersama['dapur']) ?>, <?= e($myFasilBersama['air']) ?>
              </div>
            </div>
          <?php endif; ?>
          <?php if (!empty($myPetugasList)): ?>
            <div class="rounded-xl bg-[var(--muted)] px-3 py-2.5 text-[12px]">
              <div class="font-semibold text-[var(--foreground)] mb-1.5">Penjaga &amp; Kebersihan Kost</div>
              <div class="flex flex-col gap-1.5">
                <?php foreach ($myPetugasList as $pt):
                  $ptWa = ws_wa_link($pt['no_telfon'], "Halo {$pt['nama']}, saya {$activePenghuni['nama']} penghuni kamar {$myKamar['nama_kamar']} ingin menghubungi petugas kost.");
                ?>
                  <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                      <div class="truncate font-semibold text-[var(--foreground)]"><?= e($pt['nama']) ?></div>
                      <div class="text-[11px] tabular-nums text-[var(--muted-foreground)]"><?= e($pt['no_telfon']) ?></div>
                    </div>
                    <?php if ($ptWa): ?>
                      <a href="<?= e($ptWa) ?>" target="_blank" rel="noreferrer" class="wisma-btn-sm is-primary shrink-0">WA</a>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </section>

        <section class="fy-swirl flex flex-1 flex-col justify-between rounded-[20px] p-[18px]">
          <div>
            <div class="text-[11px] font-semibold uppercase tracking-[0.08em] text-white/75">Admin Kost</div>
            <div class="mt-1.5 text-[20px] font-bold leading-tight text-white">
              <?= e($ctx['pengelola']['nama'] ?? 'Bu Novi') ?>
            </div>
            <div class="mt-1 text-[12px] text-white/80">
              <?= e($ctx['pengelola']['no_telfon'] ?? '') ?>
            </div>
          </div>
          <a href="<?= e(ws_url('pengaturan/index.php')) ?>"
             class="fy-focus mt-4 w-fit cursor-pointer rounded-full border-0 bg-white px-4 py-2 text-[12px] font-bold text-[#0f291c] transition-opacity hover:opacity-90">
            Pengaturan Profil
          </a>
        </section>
      </div>
    </div>
  </div>

<?php elseif ($activePenghuni):

    $obStep = $_GET['step'] ?? 'gedung';
    if (!in_array($obStep, ['gedung', 'kamar', 'bayar'], true)) {
        $obStep = 'gedung';
    }
    $obGedungId = isset($_GET['gedung_id']) ? (int) $_GET['gedung_id'] : 0;
    $obKamarId = isset($_GET['kamar_id']) ? (int) $_GET['kamar_id'] : 0;

    if ($obStep === 'kamar' && $obGedungId <= 0) {
        $obStep = 'gedung';
    }
    if ($obStep === 'bayar' && $obKamarId <= 0) {
        $obStep = $obGedungId > 0 ? 'kamar' : 'gedung';
    }

    $bangunanStats = db_fetch_all($conn, 'SELECT b.*, v.total_kamar, v.terisi, v.kosong FROM bangunan b JOIN v_ringkasan_okupansi_gedung v ON v.bangunan_id = b.bangunan_id ORDER BY b.bangunan_id');

    $obRoomsInGedung = [];
    $selectedGedungRow = null;
    if ($obGedungId > 0) {
        $selectedGedungRow = db_fetch_one($conn, 'SELECT * FROM bangunan WHERE bangunan_id = ?', 'i', [$obGedungId]);
        $obRoomsInGedung = db_fetch_all(
            $conn,
            'SELECT k.*, fk.jenis_kamar, fk.furnitur, fk.kamar_mandi, fk.tarif_bulanan
             FROM kamar k
             JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
             JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
             LEFT JOIN penyewaan s ON s.kamar_id = k.kamar_id
             WHERE k.bangunan_id = ? AND s.penyewaan_id IS NULL
             ORDER BY k.lantai_kamar DESC, k.nomor_kamar ASC',
            'i',
            [$obGedungId]
        );
    }

    $obSelectedRoom = null;
    if ($obKamarId > 0) {
        $obSelectedRoom = db_fetch_one(
            $conn,
            'SELECT k.*, fk.jenis_kamar, fk.furnitur, fk.kamar_mandi, fk.tarif_bulanan
             FROM kamar k
             JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
             JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
             WHERE k.kamar_id = ?',
            'i',
            [$obKamarId]
        );
        if ($obSelectedRoom && $obGedungId <= 0) {
            $obGedungId = (int) $obSelectedRoom['bangunan_id'];
        }
    }
    $stepIdx = ['gedung' => 0, 'kamar' => 1, 'bayar' => 2][$obStep];
?>
  <div class="flex flex-col gap-4">
    <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-5 shadow-[var(--fy-shadow)] flex flex-col gap-1">
      <div class="mb-2">
        <h2 class="m-0 text-[17px] font-bold">Pilih Kamar Anda</h2>
        <p class="m-0 text-[12.5px] text-[var(--muted-foreground)]">
          Pilih gedung, kamar kosong, lalu atur pembayaran
        </p>
      </div>

      <div class="flex items-center gap-2 mt-2 mb-4">
        <?php foreach (['gedung', 'kamar', 'bayar'] as $i => $s):
          $href = $s === 'gedung'
            ? ws_url('index.php?step=gedung')
            : ($s === 'kamar' && $obGedungId > 0
                ? ws_url("index.php?step=kamar&gedung_id={$obGedungId}")
                : ($s === 'bayar' && $obKamarId > 0
                    ? ws_url("index.php?step=bayar&gedung_id={$obGedungId}&kamar_id={$obKamarId}")
                    : '#'));
        ?>
          <?php if ($i > 0): ?>
            <div class="h-[2px] flex-1 rounded-full <?= $stepIdx >= $i ? 'bg-[var(--fy-700)]' : 'bg-[var(--border)]' ?>"></div>
          <?php endif; ?>
          <a href="<?= e($href) ?>"
             class="grid h-8 w-8 shrink-0 cursor-pointer place-items-center rounded-full border-0 text-[12px] font-bold transition-colors <?= $obStep === $s ? 'bg-[var(--fy-700)] text-white' : ($stepIdx > $i ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'bg-[var(--muted)] text-[var(--muted-foreground)]') ?>">
            <?= $i + 1 ?>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <?php if ($obStep === 'gedung'): ?>
      <div class="grid gap-3 sm:grid-cols-2">
        <?php foreach ($bangunanStats as $b):
          $bKosong = (int) $b['kosong'];
          $alamatParts = array_map('trim', explode(',', $b['alamat']));
          $shortAlamat = implode(', ', array_slice($alamatParts, -2));
          $selected = ($obGedungId === (int) $b['bangunan_id']);
        ?>
          <a href="<?= e(ws_url('index.php?step=kamar&gedung_id=' . (int) $b['bangunan_id'])) ?>"
             class="fy-focus flex cursor-pointer flex-col gap-2 rounded-[18px] border-2 p-4 text-left transition-colors <?= $selected ? 'border-[var(--fy-700)] bg-[var(--fy-soft)]' : 'border-[var(--border)] bg-[var(--card)] hover:border-[var(--fy-700)]/40' ?>">
            <div class="flex items-center justify-between">
              <div>
                <div class="text-[16px] font-bold text-[var(--foreground)]">Gedung <?= e($b['nama_bangunan']) ?></div>
                <div class="text-[12px] text-[var(--muted-foreground)]"><?= e($shortAlamat) ?></div>
              </div>
              <?php if ($selected): ?>
                <span class="grid h-6 w-6 place-items-center rounded-full bg-[var(--fy-700)] text-white">
                  <?= ws_icon('check', 'h-3.5 w-3.5') ?>
                </span>
              <?php endif; ?>
            </div>
            <div class="flex items-center gap-2 mt-1">
              <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold <?= $bKosong > 0 ? 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]' : 'bg-[var(--muted)] text-[var(--muted-foreground)]' ?>">
                <?= $bKosong ?> Kosong
              </span>
              <span class="text-[12px] text-[var(--muted-foreground)]"><?= (int) $b['total_kamar'] ?> kamar total</span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

    <?php elseif ($obStep === 'kamar'): ?>
      <div class="flex flex-col gap-3">
        <div class="flex items-center justify-between">
          <a href="<?= e(ws_url('index.php?step=gedung')) ?>"
             class="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--card)] px-3 py-1.5 text-[12px] font-semibold text-[var(--foreground)] transition-colors hover:bg-[var(--fy-soft)]">
            Ganti Gedung
          </a>
          <span class="text-[13px] font-semibold text-[var(--muted-foreground)]">
            Gedung <?= e($selectedGedungRow['nama_bangunan'] ?? '') ?> · <?= count($obRoomsInGedung) ?> kosong
          </span>
        </div>

        <?php foreach ([2, 1] as $lantai):
          $roomsFloor = array_values(array_filter($obRoomsInGedung, fn($r) => (int) $r['lantai_kamar'] === $lantai));
          if (empty($roomsFloor)) continue;
        ?>
          <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-4 shadow-[var(--fy-shadow)] flex flex-col gap-2.5">
            <div class="text-[13px] font-bold text-[var(--foreground)]">
              Lantai <?= $lantai ?> (<?= $lantai === 2 ? 'Atas' : 'Bawah' ?>) — <?= count($roomsFloor) ?> kamar kosong
            </div>
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6">
              <?php foreach ($roomsFloor as $rm):
                $picked = ($obKamarId === (int) $rm['kamar_id']);
              ?>
                <a href="<?= e(ws_url("index.php?step=kamar&gedung_id={$obGedungId}&kamar_id=" . (int) $rm['kamar_id'])) ?>"
                   class="fy-focus flex cursor-pointer flex-col items-center gap-1 rounded-2xl border-2 px-2 py-3 text-center transition-colors <?= $picked ? 'border-[var(--fy-700)] bg-[var(--fy-soft)]' : 'border-[var(--border)] bg-[var(--card)] hover:border-[var(--fy-700)]/40' ?>">
                  <span class="text-[14px] font-bold text-[var(--foreground)]"><?= e($rm['nomor_kamar']) ?></span>
                  <span class="text-[10.5px] font-semibold <?= $rm['jenis_kamar'] === 'AC' ? 'text-[var(--fy-text)]' : 'text-[var(--muted-foreground)]' ?>">
                    <?= e($rm['jenis_kamar']) ?>
                  </span>
                  <span class="text-[10px] text-[var(--muted-foreground)]"><?= e(format_rupiah($rm['tarif_bulanan'])) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endforeach; ?>

        <?php if ($obSelectedRoom): ?>
          <section class="rounded-[20px] border border-[var(--fy-700)]/30 bg-[var(--fy-soft)]/30 p-4 shadow-[var(--fy-shadow)] flex flex-col gap-3">
            <div class="flex items-center justify-between">
              <div>
                <div class="text-[15px] font-bold text-[var(--foreground)]"><?= e($obSelectedRoom['nama_kamar']) ?></div>
                <div class="text-[12px] text-[var(--muted-foreground)]">
                  <?= e($obSelectedRoom['jenis_kamar']) ?> · <?= e($obSelectedRoom['furnitur']) ?> · <?= e($obSelectedRoom['kamar_mandi']) ?>
                </div>
              </div>
              <div class="text-right">
                <div class="text-[16px] font-bold text-[var(--fy-text)]"><?= e(format_rupiah($obSelectedRoom['tarif_bulanan'])) ?></div>
                <div class="text-[11px] text-[var(--muted-foreground)]">/bulan</div>
              </div>
            </div>
            <a href="<?= e(ws_url("index.php?step=bayar&gedung_id={$obGedungId}&kamar_id={$obKamarId}")) ?>"
               class="fy-focus fy-primary w-full cursor-pointer rounded-full border-0 py-2.5 text-center text-[13px] font-bold">
              Lanjut ke Pembayaran
            </a>
          </section>
        <?php endif; ?>
      </div>

    <?php elseif ($obStep === 'bayar' && $obSelectedRoom):
      $waPhone = ws_format_wa_phone($ctx['pengelola']['no_telfon'] ?? '');
    ?>
      <form method="post" action="<?= e(ws_url('index.php')) ?>" class="flex flex-col gap-3">
        <input type="hidden" name="action" value="complete_onboarding" />
        <input type="hidden" name="kamar_id" value="<?= (int) $obSelectedRoom['kamar_id'] ?>" />

        <div class="flex items-center justify-between">
          <a href="<?= e(ws_url("index.php?step=kamar&gedung_id={$obGedungId}&kamar_id={$obKamarId}")) ?>"
             class="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--card)] px-3 py-1.5 text-[12px] font-semibold text-[var(--foreground)] transition-colors hover:bg-[var(--fy-soft)]">
            Ganti Kamar
          </a>
          <span class="text-[13px] font-semibold text-[var(--fy-text)]">
            <?= e($obSelectedRoom['nama_kamar']) ?> · <?= e($obSelectedRoom['jenis_kamar']) ?>
          </span>
        </div>

        <div class="grid gap-3 lg:grid-cols-12">
          <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-5 shadow-[var(--fy-shadow)] lg:col-span-7 flex flex-col gap-4">
            <div>
              <div class="text-[13px] font-bold text-[var(--foreground)] mb-2">Durasi Sewa</div>
              <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                <?php foreach (['1 Bulan', '3 Bulan', '6 Bulan', '1 Tahun'] as $d): ?>
                  <label class="cursor-pointer">
                    <input type="radio" name="waktu_sewa" value="<?= e($d) ?>" <?= $d === '6 Bulan' ? 'checked' : '' ?>
                           class="ob-radio hidden" data-ob-sync="durasi" />
                    <span class="ob-btn block text-center rounded-xl border-2 px-3 py-2.5 text-[12.5px] font-semibold transition-colors <?= $d === '6 Bulan' ? 'border-[var(--fy-700)] bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'border-[var(--border)] bg-[var(--card)] text-[var(--foreground)]' ?>">
                      <?= e($d) ?>
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div>
              <div class="text-[13px] font-bold text-[var(--foreground)] mb-2">Skema Pembayaran</div>
              <div class="grid grid-cols-2 gap-2">
                <label class="cursor-pointer">
                  <input type="radio" name="jenis_bayar" value="Lunas" class="ob-radio hidden" data-ob-sync="jenis" />
                  <span class="ob-btn flex flex-col items-start gap-1 rounded-xl border-2 px-3 py-3 text-left transition-colors border-[var(--border)] bg-[var(--card)]">
                    <span class="text-[13px] font-bold text-[var(--foreground)]">Lunas</span>
                    <span class="text-[11px] text-[var(--muted-foreground)]">Bayar penuh di muka</span>
                  </span>
                </label>
                <label class="cursor-pointer">
                  <input type="radio" name="jenis_bayar" value="Cicilan" checked class="ob-radio hidden" data-ob-sync="jenis" />
                  <span class="ob-btn flex flex-col items-start gap-1 rounded-xl border-2 px-3 py-3 text-left transition-colors border-[var(--fy-700)] bg-[var(--fy-soft)]">
                    <span class="text-[13px] font-bold text-[var(--foreground)]">Cicilan</span>
                    <span class="text-[11px] text-[var(--muted-foreground)]">Bayar bertahap per bulan</span>
                  </span>
                </label>
              </div>
            </div>

            <div>
              <div class="text-[13px] font-bold text-[var(--foreground)] mb-2">Metode Pembayaran</div>
              <div class="grid grid-cols-3 gap-2">
                <?php
                $metodes = [
                    ['val' => 'transfer', 'label' => 'Transfer Bank', 'icon' => 'landmark'],
                    ['val' => 'qris', 'label' => 'QRIS', 'icon' => 'qrcode'],
                    ['val' => 'tunai', 'label' => 'Tunai', 'icon' => 'banknote'],
                ];
                foreach ($metodes as $m):
                  $isFirst = $m['val'] === 'transfer';
                ?>
                  <label class="cursor-pointer">
                    <input type="radio" name="metode" value="<?= e($m['val']) ?>" <?= $isFirst ? 'checked' : '' ?>
                           class="ob-radio hidden" data-ob-sync="metode" data-metode-label="<?= e($m['label']) ?>" />
                    <span class="ob-btn flex flex-col items-center gap-1.5 rounded-xl border-2 px-2 py-3 text-center transition-colors <?= $isFirst ? 'border-[var(--fy-700)] bg-[var(--fy-soft)]' : 'border-[var(--border)] bg-[var(--card)]' ?>">
                      <?= ws_icon($m['icon'], 'h-5 w-5 text-[var(--fy-text)]') ?>
                      <span class="text-[11.5px] font-semibold text-[var(--foreground)]"><?= e($m['label']) ?></span>
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>
              <p id="ob-metode-desc" class="mt-2 mb-0 text-[11.5px] leading-relaxed text-[var(--muted-foreground)]">
                Nomor rekening Bank BCA Bu Novi akan ditampilkan di halaman berikutnya setelah konfirmasi.
              </p>
            </div>

            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-3">
              <input type="checkbox" name="laundry" value="1" class="h-4 w-4 cursor-pointer accent-[var(--fy-700)]" />
              <div>
                <div class="text-[12.5px] font-semibold text-[var(--foreground)]">Tambah Layanan Laundry</div>
                <div class="text-[11px] text-[var(--muted-foreground)]">Layanan laundry bulanan (opsional)</div>
              </div>
            </label>
          </section>

          <div class="lg:col-span-5 flex flex-col gap-3">
            <section class="rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-5 shadow-[var(--fy-shadow)] flex flex-col gap-3">
              <div class="text-[14px] font-bold text-[var(--foreground)]">Ringkasan</div>
              <div class="flex flex-col gap-2 text-[12.5px]">
                <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                  <span class="text-[var(--muted-foreground)]">Kamar</span>
                  <span class="font-semibold"><?= e($obSelectedRoom['nama_kamar']) ?></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                  <span class="text-[var(--muted-foreground)]">Tipe</span>
                  <span class="font-semibold"><?= e($obSelectedRoom['jenis_kamar']) ?></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                  <span class="text-[var(--muted-foreground)]">Durasi</span>
                  <span id="ob-sum-durasi" class="font-semibold">6 Bulan</span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                  <span class="text-[var(--muted-foreground)]">Pembayaran</span>
                  <span id="ob-sum-jenis" class="font-semibold">Cicilan</span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                  <span class="text-[var(--muted-foreground)]">Metode</span>
                  <span id="ob-sum-metode" class="font-semibold">Transfer Bank</span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                  <span class="text-[var(--muted-foreground)]">Tarif / Bulan</span>
                  <span class="font-semibold tabular-nums"><?= e(format_rupiah($obSelectedRoom['tarif_bulanan'])) ?></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                  <span class="text-[var(--muted-foreground)]">Total Sewa (<span id="ob-sum-total-lbl">6 Bulan</span>)</span>
                  <span id="ob-sum-total" class="font-bold tabular-nums"><?= e(format_rupiah((float) $obSelectedRoom['tarif_bulanan'] * 6)) ?></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-[var(--fy-soft)] px-3 py-2.5">
                  <span id="ob-sum-pay-lbl" class="font-semibold text-[var(--foreground)]">Cicilan Awal (Bln 1)</span>
                  <span id="ob-sum-pay" class="text-[14px] font-bold tabular-nums text-[var(--fy-text)]"><?= e(format_rupiah((float) $obSelectedRoom['tarif_bulanan'])) ?></span>
                </div>
              </div>

              <button type="submit" class="fy-focus fy-primary w-full cursor-pointer rounded-full border-0 py-3 text-[14px] font-bold">
                Konfirmasi Booking Kamar
              </button>
            </section>

            <section class="fy-swirl flex flex-col justify-between rounded-[20px] p-[18px]">
              <div>
                <div class="text-[11px] font-semibold uppercase tracking-[0.08em] text-white/75">Hubungi Admin Kost</div>
                <div class="mt-1.5 text-[20px] font-bold leading-tight text-white">
                  <?= e($ctx['pengelola']['nama'] ?? 'Bu Novi') ?>
                </div>
                <a href="https://wa.me/<?= e($waPhone) ?>" target="_blank" rel="noreferrer"
                   class="mt-1 inline-flex items-center gap-1.5 text-[12px] text-white/80 underline-offset-2 hover:underline">
                  <?= ws_icon('phone', 'h-3 w-3') ?>
                  <?= e($ctx['pengelola']['no_telfon'] ?? '') ?> · Chat WhatsApp
                </a>
              </div>
            </section>
          </div>
        </div>
      </form>
      <script>
        (function () {
          const TARIF_BULANAN = <?= (int) $obSelectedRoom['tarif_bulanan'] ?>;
          const formatRp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
          const durasiToBulan = (v) => (v === '1 Tahun' ? 12 : (v === '6 Bulan' ? 6 : (v === '3 Bulan' ? 3 : 1)));

          const syncOnboardingSummary = () => {
            const durasiEl = document.querySelector('input[name="waktu_sewa"]:checked');
            const jenisEl = document.querySelector('input[name="jenis_bayar"]:checked');
            const durasiVal = durasiEl ? durasiEl.value : '6 Bulan';
            const jenisVal = jenisEl ? jenisEl.value : 'Cicilan';
            const bulan = durasiToBulan(durasiVal);
            const total = TARIF_BULANAN * bulan;
            const bayarSekarang = (jenisVal === 'Lunas')
              ? total
              : (bulan === 1 ? Math.round(TARIF_BULANAN / 2) : TARIF_BULANAN);

            const sumDur = document.getElementById('ob-sum-durasi');
            const sumJenis = document.getElementById('ob-sum-jenis');
            const totalLbl = document.getElementById('ob-sum-total-lbl');
            const totalValEl = document.getElementById('ob-sum-total');
            const payLblEl = document.getElementById('ob-sum-pay-lbl');
            const payValEl = document.getElementById('ob-sum-pay');

            if (sumDur) sumDur.textContent = durasiVal;
            if (sumJenis) sumJenis.textContent = jenisVal;
            if (totalLbl) totalLbl.textContent = durasiVal;
            if (totalValEl) totalValEl.textContent = formatRp(total);
            if (payLblEl) {
              payLblEl.textContent = (jenisVal === 'Lunas')
                ? `Total Lunas (${durasiVal})`
                : (bulan === 1 ? 'Cicilan Awal (50%)' : 'Cicilan Awal (Bln 1)');
            }
            if (payValEl) payValEl.textContent = formatRp(bayarSekarang);
          };

          document.querySelectorAll('.ob-radio').forEach((radio) => {
            radio.addEventListener('change', () => {
              const name = radio.name;
              document.querySelectorAll(`input[name="${name}"]`).forEach((sib) => {
                const card = sib.nextElementSibling;
                if (!card) return;
                if (sib.checked) {
                  card.classList.add('border-[var(--fy-700)]', 'bg-[var(--fy-soft)]');
                  card.classList.remove('border-[var(--border)]', 'bg-[var(--card)]');
                } else {
                  card.classList.remove('border-[var(--fy-700)]', 'bg-[var(--fy-soft)]');
                  card.classList.add('border-[var(--border)]', 'bg-[var(--card)]');
                }
              });
              const syncType = radio.getAttribute('data-ob-sync');
              if (syncType === 'metode') {
                document.getElementById('ob-sum-metode').textContent = radio.getAttribute('data-metode-label');
                const desc = document.getElementById('ob-metode-desc');
                if (radio.value === 'transfer') {
                  desc.textContent = 'Nomor rekening Bank BCA Bu Novi akan ditampilkan di halaman berikutnya setelah konfirmasi.';
                } else if (radio.value === 'qris') {
                  desc.textContent = 'Gambar QRIS resmi Bu Novi (Wisma Sandika) akan ditampilkan di halaman berikutnya.';
                } else {
                  desc.textContent = 'Instruksi pembayaran tunai langsung ke Bu Novi akan ditampilkan di halaman berikutnya.';
                }
              }
              syncOnboardingSummary();
            });
          });
          syncOnboardingSummary();
        })();
      </script>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>