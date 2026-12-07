<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/icons.php';

function ws_base_url(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');

    if ($docRoot !== '' && $appRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $rel = substr($appRoot, strlen($docRoot));
        $cached = rtrim($rel, '/');
        return $cached;
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $scriptDir = rtrim(dirname($scriptName), '/');
    $subfolders = ['/kamar', '/penghuni', '/pembayaran', '/fasilitas', '/pengaturan'];
    foreach ($subfolders as $sub) {
        if (strlen($scriptDir) >= strlen($sub) && substr($scriptDir, -strlen($sub)) === $sub) {
            $scriptDir = substr($scriptDir, 0, -strlen($sub));
            break;
        }
    }
    $cached = $scriptDir;
    return $cached;
}

function ws_url(string $path = ''): string
{
    $base = ws_base_url();
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . '/' . $clean;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function format_rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_short_jt($amount): string
{
    $n = (float) $amount;
    if ($n >= 1000000) {
        $jt = $n / 1000000;
        $str = (abs($jt - round($jt)) < 0.0001)
            ? (string) round($jt)
            : str_replace('.', ',', number_format($jt, 1, '.', ''));
        return 'Rp ' . $str . ' Jt';
    }
    return format_rupiah($n);
}

function format_tanggal_indo(?string $isoDate): string
{
    if (!$isoDate) {
        return '-';
    }
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $parts = explode('-', substr($isoDate, 0, 10));
    if (count($parts) !== 3) {
        return $isoDate;
    }
    $y = (int) $parts[0];
    $m = (int) $parts[1];
    $d = (int) $parts[2];
    if ($m < 1 || $m > 12 || $d < 1 || $d > 31) {
        return $isoDate;
    }
    return sprintf('%02d %s %d', $d, $months[$m - 1], $y);
}

function hitung_sisa_hari(?string $targetIso): int
{
    if (!$targetIso) {
        return 0;
    }
    try {
        $today = new DateTimeImmutable('today');
        $target = new DateTimeImmutable(substr($targetIso, 0, 10));
        $diff = $today->diff($target);
        return (int) $diff->format('%r%a');
    } catch (Exception $ex) {
        return 0;
    }
}

function hitung_tanggal_berakhir(string $tanggalMulai, string $waktuSewa): string
{
    $months = 1;
    if ($waktuSewa === '1 Tahun') {
        $months = 12;
    } elseif ($waktuSewa === '6 Bulan') {
        $months = 6;
    } elseif ($waktuSewa === '3 Bulan') {
        $months = 3;
    }
    try {
        $dt = new DateTimeImmutable($tanggalMulai);
        return $dt->modify("+{$months} months")->format('Y-m-d');
    } catch (Exception $ex) {
        return $tanggalMulai;
    }
}

function ws_durasi_bulan(string $waktuSewa): int
{
    if ($waktuSewa === '1 Tahun') {
        return 12;
    }
    if ($waktuSewa === '6 Bulan') {
        return 6;
    }
    if ($waktuSewa === '3 Bulan') {
        return 3;
    }
    return 1;
}

function ws_bank_info(): array
{
    return [
        'bank' => 'Bank BCA',
        'no_rekening' => '7380 4419 20',
        'atas_nama' => 'Bu Novi',
        'nmid' => 'ID1026008819241',
    ];
}

function ws_initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($words, 0, 2) as $w) {
        if ($w !== '') {
            $out .= strtoupper(substr($w, 0, 1));
        }
    }
    return $out !== '' ? $out : 'WS';
}

function ws_format_wa_phone(?string $phone): string
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '' || $digits === null) {
        return '';
    }
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    } elseif (strpos($digits, '8') === 0) {
        $digits = '62' . $digits;
    }
    return $digits;
}

function ws_wa_link(?string $phone, string $message): ?string
{
    $waPhone = ws_format_wa_phone($phone);
    if ($waPhone === '') {
        return null;
    }
    return 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($message);
}

function ws_set_flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['ws_flash'] = ['msg' => $msg, 'type' => $type];
}

function ws_pop_flash(): ?array
{
    if (!isset($_SESSION['ws_flash'])) {
        return null;
    }
    $f = $_SESSION['ws_flash'];
    unset($_SESSION['ws_flash']);
    return $f;
}

function ws_is_authenticated(): bool
{
    return isset($_SESSION['ws_user']) && is_array($_SESSION['ws_user']);
}

function ws_session_user(): ?array
{
    return ws_is_authenticated() ? $_SESSION['ws_user'] : null;
}

function ws_is_pengelola(): bool
{
    return ws_is_authenticated() && ($_SESSION['ws_user']['kind'] ?? '') === 'pengelola';
}

function ws_require_auth(): void
{
    if (!ws_is_authenticated()) {
        header('Location: ' . ws_url('index.php'));
        exit;
    }
}

function ws_require_pengelola(): void
{
    ws_require_auth();
    if (!ws_is_pengelola()) {
        ws_set_flash('Halaman tersebut hanya dapat diakses oleh Admin Pengelola.', 'warn');
        header('Location: ' . ws_url('index.php'));
        exit;
    }
}

function ws_get_theme(): string
{
    if (isset($_SESSION['ws_theme']) && in_array($_SESSION['ws_theme'], ['light', 'dark'], true)) {
        return $_SESSION['ws_theme'];
    }
    if (isset($_COOKIE['ws_theme']) && in_array($_COOKIE['ws_theme'], ['light', 'dark'], true)) {
        $_SESSION['ws_theme'] = $_COOKIE['ws_theme'];
        return $_COOKIE['ws_theme'];
    }
    return 'light';
}

function ws_get_accent(): string
{
    $allowed = ['#1d7347', '#1f4fa8', '#0f766e', '#b1491d'];
    if (isset($_SESSION['ws_accent']) && in_array($_SESSION['ws_accent'], $allowed, true)) {
        return $_SESSION['ws_accent'];
    }
    if (isset($_COOKIE['ws_accent']) && in_array($_COOKIE['ws_accent'], $allowed, true)) {
        $_SESSION['ws_accent'] = $_COOKIE['ws_accent'];
        return $_COOKIE['ws_accent'];
    }
    return '#1d7347';
}

function ws_get_reminder_h3(): bool
{
    if (!isset($_SESSION['ws_reminder_h3'])) {
        $_SESSION['ws_reminder_h3'] = true;
    }
    return (bool) $_SESSION['ws_reminder_h3'];
}

function ws_get_global_context(mysqli $conn): array
{
    $pengelola = db_fetch_one($conn, 'SELECT * FROM pengelola ORDER BY pengelola_id LIMIT 1');

    $counts = db_fetch_one(
        $conn,
        'SELECT
            (SELECT COUNT(*) FROM kamar) AS total_kamar,
            (SELECT COUNT(*) FROM penyewaan) AS terisi_count,
            (SELECT COUNT(*) FROM cicilan) AS cicilan_count,
            (SELECT COUNT(*) FROM lunas) AS lunas_count,
            (SELECT COUNT(*) FROM layanan_tambahan WHERE laundry = \'Laundry\') AS laundry_count'
    );

    $totalKamar = (int) ($counts['total_kamar'] ?? 0);
    $terisiCount = (int) ($counts['terisi_count'] ?? 0);
    $kosongCount = max(0, $totalKamar - $terisiCount);
    $cicilanCount = (int) ($counts['cicilan_count'] ?? 0);
    $lunasCount = (int) ($counts['lunas_count'] ?? 0);
    $laundryCount = (int) ($counts['laundry_count'] ?? 0);

    $user = ws_session_user();
    $isPengelola = ws_is_pengelola();

    $activePenghuni = null;
    $mySewa = null;
    $myKamar = null;

    if (!$isPengelola && $user && isset($user['penghuni_id'])) {
        $pid = (int) $user['penghuni_id'];
        $activePenghuni = db_fetch_one(
            $conn,
            'SELECT p.*, lt.laundry
             FROM penghuni p
             LEFT JOIN layanan_tambahan lt ON lt.penghuni_id = p.penghuni_id
             WHERE p.penghuni_id = ?',
            'i',
            [$pid]
        );
        if ($activePenghuni) {
            $mySewa = db_fetch_one(
                $conn,
                'SELECT * FROM penyewaan WHERE penghuni_id = ? LIMIT 1',
                'i',
                [$pid]
            );
            if ($mySewa) {
                $myKamar = db_fetch_one(
                    $conn,
                    'SELECT k.*, b.nama_bangunan, b.alamat, fk.fasil_kamar_id, fk.furnitur, fk.jenis_kamar, fk.kamar_mandi, fk.tarif_bulanan
                     FROM kamar k
                     JOIN bangunan b ON b.bangunan_id = k.bangunan_id
                     JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
                     JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
                     WHERE k.kamar_id = ?',
                    'i',
                    [(int) $mySewa['kamar_id']]
                );
            }
        } else {

            unset($_SESSION['ws_user']);
            ws_set_flash('Akun atau masa sewa Anda telah dihapus oleh admin.', 'warn');
            header('Location: ' . ws_url('index.php'));
            exit;
        }
    }

    $notifications = [];
    $reminderEnabled = ws_get_reminder_h3();
    if (!$isPengelola && $reminderEnabled && $mySewa) {
        $daysLeft = hitung_sisa_hari($mySewa['tanggal_berakhir']);
        if ($daysLeft < 0) {
            $lewat = abs($daysLeft);
            $notifications[] = [
                'title' => "Masa sewa kost sudah berakhir ({$lewat} hari lewat)",
                'sub' => 'Berakhir ' . format_tanggal_indo($mySewa['tanggal_berakhir']) . ' · Hubungi pengelola',
                'href' => ws_url('index.php'),
                'warn' => true,
            ];
        } elseif ($daysLeft === 0) {
            $notifications[] = [
                'title' => 'Masa sewa kost berakhir hari ini',
                'sub' => format_tanggal_indo($mySewa['tanggal_berakhir']) . ' · Segera perpanjang',
                'href' => ws_url('index.php'),
                'warn' => true,
            ];
        } elseif ($daysLeft <= 7) {
            $notifications[] = [
                'title' => "Masa sewa kost akan habis dalam {$daysLeft} hari",
                'sub' => 'Berakhir ' . format_tanggal_indo($mySewa['tanggal_berakhir']) . ' · Hubungi Bu Novi',
                'href' => ws_url('index.php'),
                'warn' => true,
            ];
        }
    } elseif ($isPengelola && $reminderEnabled) {
        $sewaAlertList = db_fetch_all(
            $conn,
            'SELECT s.kamar_id, s.tanggal_berakhir, ph.nama, ph.no_telfon, k.nama_kamar
             FROM penyewaan s
             JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
             JOIN kamar k ON k.kamar_id = s.kamar_id
             WHERE DATEDIFF(s.tanggal_berakhir, CURDATE()) <= 7
             ORDER BY s.tanggal_berakhir ASC
             LIMIT 4'
        );
        foreach ($sewaAlertList as $sRow) {
            $dLeft = hitung_sisa_hari($sRow['tanggal_berakhir']);
            $tglHabisIndo = format_tanggal_indo($sRow['tanggal_berakhir']);
            $waUrl = null;
            if ($dLeft <= 3) {
                $msgWa = $dLeft < 0
                    ? "Halo {$sRow['nama']}, masa sewa kamar {$sRow['nama_kamar']} di Wisma Sandika sudah berakhir pada {$tglHabisIndo} (" . abs($dLeft) . " hari lewat). Mohon konfirmasi perpanjangan atau pengosongan kamar ke pengelola."
                    : ($dLeft === 0
                        ? "Halo {$sRow['nama']}, masa sewa kamar {$sRow['nama_kamar']} di Wisma Sandika berakhir hari ini ({$tglHabisIndo}). Mohon konfirmasi perpanjangan ke pengelola."
                        : "Halo {$sRow['nama']}, masa sewa kamar {$sRow['nama_kamar']} di Wisma Sandika akan habis dalam {$dLeft} hari ({$tglHabisIndo}). Silakan hubungi pengelola untuk perpanjangan.");
                $waUrl = ws_wa_link($sRow['no_telfon'], $msgWa);
            }
            $notifications[] = [
                'title' => $dLeft < 0
                    ? $sRow['nama'] . ' · Sewa Lewat ' . abs($dLeft) . ' Hari'
                    : ($dLeft === 0
                        ? $sRow['nama'] . ' · Sewa Habis Hari Ini'
                        : $sRow['nama'] . " · Sewa Habis {$dLeft} Hari"),
                'sub' => $sRow['nama_kamar'] . ' · Habis ' . $tglHabisIndo . ($dLeft < 0 ? ' (Kosongkan/Hapus)' : ''),
                'href' => ws_url('kamar/index.php?kamar_id=' . (int) $sRow['kamar_id']),
                'wa_url' => $waUrl,
                'warn' => true,
            ];
        }

        $cicilanList = db_fetch_all(
            $conn,
            'SELECT pm.pembayaran_id, pm.besar_biaya, c.besar_angsuran, ph.nama, ph.no_telfon, k.nama_kamar, n.tenggat_pembayaran
             FROM cicilan c
             JOIN pembayaran pm ON pm.pembayaran_id = c.pembayaran_id
             JOIN penyewaan s ON s.penyewaan_id = pm.penyewaan_id
             JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
             JOIN kamar k ON k.kamar_id = s.kamar_id
             LEFT JOIN notifikasi n ON n.pembayaran_id = pm.pembayaran_id
             ORDER BY n.tenggat_pembayaran ASC, pm.pembayaran_id ASC
             LIMIT 4'
        );
        foreach ($cicilanList as $cRow) {
            $tenggat = $cRow['tenggat_pembayaran'] ?? '2026-12-10';
            $payLeft = hitung_sisa_hari($tenggat);
            $sisaBayar = max(0.0, (float) $cRow['besar_biaya'] - (float) ($cRow['besar_angsuran'] ?? 0));
            $tglBayarIndo = format_tanggal_indo($tenggat);
            $waBayarUrl = null;
            if ($payLeft <= 3) {
                $statusTempo = $payLeft < 0
                    ? 'sudah melewati tenggat ' . abs($payLeft) . " hari ({$tglBayarIndo})"
                    : ($payLeft === 0 ? "jatuh tempo hari ini ({$tglBayarIndo})" : "akan jatuh tempo dalam {$payLeft} hari ({$tglBayarIndo})");
                $msgBayar = "Halo {$cRow['nama']}, pengingat tagihan cicilan kamar {$cRow['nama_kamar']} sebesar " . format_rupiah($sisaBayar) . " {$statusTempo}. Mohon segera melakukan pelunasan ke rekening Bu Novi.";
                $waBayarUrl = ws_wa_link($cRow['no_telfon'], $msgBayar);
            }
            $tempoTag = $payLeft < 0
                ? 'Lewat ' . abs($payLeft) . ' hr'
                : ($payLeft === 0 ? 'Hari ini' : "H-{$payLeft}");
            $notifications[] = [
                'title' => $cRow['nama'] . ' · Cicilan (' . $tempoTag . ')',
                'sub' => $cRow['nama_kamar'] . ' · Sisa ' . format_rupiah($sisaBayar) . ' · Habis ' . $tglBayarIndo,
                'href' => ws_url('pembayaran/index.php?filter=Cicilan'),
                'wa_url' => $waBayarUrl,
                'warn' => true,
            ];
        }
    }

    if ($isPengelola && empty($notifications)) {
        $notifications[] = [
            'title' => "{$kosongCount} kamar tersedia",
            'sub' => 'Kamar siap huni',
            'href' => ws_url('kamar/index.php'),
            'warn' => false,
        ];
    }

    $searchRooms = [];
    if ($isPengelola) {
        $searchRooms = db_fetch_all(
            $conn,
            'SELECT k.kamar_id, k.bangunan_id, k.nama_kamar, fk.fasil_kamar_id, fk.jenis_kamar, ph.nama AS nama_penghuni
             FROM kamar k
             JOIN kamar_fasil kf ON kf.kamar_id = k.kamar_id
             JOIN fasilitas_kamar fk ON fk.fasil_kamar_id = kf.fasil_kamar_id
             LEFT JOIN penyewaan s ON s.kamar_id = k.kamar_id
             LEFT JOIN penghuni ph ON ph.penghuni_id = s.penghuni_id
             ORDER BY k.bangunan_id ASC, k.lantai_kamar DESC, k.nomor_kamar ASC'
        );
    }

    $bangunanList = db_fetch_all($conn, 'SELECT * FROM bangunan ORDER BY bangunan_id');
    $fasilitasKamarList = db_fetch_all($conn, 'SELECT * FROM fasilitas_kamar ORDER BY fasil_kamar_id');

    return [
        'pengelola' => $pengelola,
        'total_kamar' => $totalKamar,
        'terisi_count' => $terisiCount,
        'kosong_count' => $kosongCount,
        'cicilan_count' => $cicilanCount,
        'lunas_count' => $lunasCount,
        'laundry_count' => $laundryCount,
        'is_pengelola' => $isPengelola,
        'active_penghuni' => $activePenghuni,
        'my_sewa' => $mySewa,
        'my_kamar' => $myKamar,
        'active_user_name' => $isPengelola
            ? ($pengelola['nama'] ?? 'Bu Novi')
            : ($activePenghuni['nama'] ?? 'Penghuni'),
        'notifications' => $notifications,
        'search_rooms' => $searchRooms,
        'bangunan_list' => $bangunanList,
        'fasilitas_kamar_list' => $fasilitasKamarList,
    ];
}