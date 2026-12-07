<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . ws_url('index.php'));
    exit;
}

$_SESSION['ws_splash_seen'] = true;

$action = $_POST['action'] ?? '';

if ($action === 'signin') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = isset($_POST['remember_me']);
    $_SESSION['ws_remember'] = $remember;

    $q = strtolower($identifier);
    if ($q === '') {
        $_SESSION['ws_login_error'] = 'Masukkan nama, email, atau no. HP.';
        $_SESSION['ws_login_mode'] = 'signin';
        header('Location: ' . ws_url('index.php'));
        exit;
    }

    if (strlen(trim($password)) < 4) {
        $_SESSION['ws_login_error'] = 'Password minimal 4 karakter (demo: password123).';
        $_SESSION['ws_login_mode'] = 'signin';
        header('Location: ' . ws_url('index.php'));
        exit;
    }

    if (strpos($q, 'novi') !== false || $q === 'pengelola' || $q === 'admin' || $q === '081210000001') {
        $pg = db_fetch_one($conn, 'SELECT * FROM pengelola ORDER BY pengelola_id LIMIT 1');
        $_SESSION['ws_user'] = [
            'kind' => 'pengelola',
            'pengelola_id' => (int) ($pg['pengelola_id'] ?? 1),
        ];
        ws_set_flash('Masuk sebagai Admin Pengelola (' . ($pg['nama'] ?? 'Bu Novi') . ')');
        header('Location: ' . ws_url('index.php'));
        exit;
    }

    $likePattern = '%' . $q . '%';
    $found = db_fetch_one(
        $conn,
        'SELECT * FROM penghuni WHERE LOWER(email) = ? OR LOWER(nama) LIKE ? OR no_telfon = ? LIMIT 1',
        'sss',
        [$q, $likePattern, $identifier]
    );

    if (!$found) {
        $_SESSION['ws_login_error'] = 'Akun tidak ditemukan. Periksa kembali nama, email, atau nomor HP Anda.';
        $_SESSION['ws_login_mode'] = 'signin';
        header('Location: ' . ws_url('index.php'));
        exit;
    }

    if ($found['password'] !== $password) {
        $_SESSION['ws_login_error'] = 'Kata sandi salah. Silakan coba lagi atau pilih akun demo.';
        $_SESSION['ws_login_mode'] = 'signin';
        header('Location: ' . ws_url('index.php'));
        exit;
    }

    $_SESSION['ws_user'] = [
        'kind' => 'penghuni',
        'penghuni_id' => (int) $found['penghuni_id'],
    ];
    ws_set_flash('Selamat datang, ' . $found['nama']);
    header('Location: ' . ws_url('index.php'));
    exit;
}

if ($action === 'signup') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $noHp = trim((string) ($_POST['no_hp'] ?? ''));
    $noOrtu = trim((string) ($_POST['no_ortu'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $_SESSION['ws_login_mode'] = 'signup';

    if (strlen($fullName) < 2) {
        $_SESSION['ws_login_error'] = 'Masukkan nama lengkap calon penghuni.';
        header('Location: ' . ws_url('index.php?mode=signup'));
        exit;
    }
    if (strlen($noHp) < 8) {
        $_SESSION['ws_login_error'] = 'Masukkan nomor HP aktif.';
        header('Location: ' . ws_url('index.php?mode=signup'));
        exit;
    }
    if (strlen($password) < 4) {
        $_SESSION['ws_login_error'] = 'Password minimal 4 karakter.';
        header('Location: ' . ws_url('index.php?mode=signup'));
        exit;
    }

    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $fullName)[0]) ?: 'penghuni');
    $randSuffix = random_int(100, 999);
    $email = $slug . $randSuffix . '@wismasandika.id';
    $finalOrtu = $noOrtu !== '' ? $noOrtu : '0811000099';

    $conn->begin_transaction();
    try {
        $res = db_exec(
            $conn,
            'INSERT INTO penghuni (nama, asal_kota, no_telfon_orang_tua, no_telfon, email, password)
             VALUES (?, \'Bogor\', ?, ?, ?, ?)',
            'sssss',
            [$fullName, $finalOrtu, $noHp, $email, $password]
        );
        $newPenghuniId = $res['insert_id'];
        db_exec(
            $conn,
            'INSERT INTO layanan_tambahan (penghuni_id, laundry) VALUES (?, NULL)',
            'i',
            [$newPenghuniId]
        );
        $conn->commit();
    } catch (Throwable $ex) {
        $conn->rollback();
        $_SESSION['ws_login_error'] = 'Gagal mendaftarkan akun: ' . $ex->getMessage();
        header('Location: ' . ws_url('index.php?mode=signup'));
        exit;
    }

    $_SESSION['ws_user'] = [
        'kind' => 'penghuni',
        'penghuni_id' => $newPenghuniId,
    ];
    unset($_SESSION['ws_login_mode'], $_SESSION['ws_login_error']);
    ws_set_flash("Akun \"{$fullName}\" dibuat — silakan pilih gedung, kamar & pembayaran");
    header('Location: ' . ws_url('index.php'));
    exit;
}

if ($action === 'quick_login') {
    $kind = $_POST['kind'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($kind === 'pengelola') {
        $pg = db_fetch_one($conn, 'SELECT * FROM pengelola WHERE pengelola_id = ?', 'i', [$id]);
        if ($pg) {
            $_SESSION['ws_user'] = ['kind' => 'pengelola', 'pengelola_id' => (int) $pg['pengelola_id']];
            ws_set_flash('Masuk sebagai Admin Pengelola (' . $pg['nama'] . ')');
        }
    } elseif ($kind === 'penghuni') {
        $ph = db_fetch_one($conn, 'SELECT * FROM penghuni WHERE penghuni_id = ?', 'i', [$id]);
        if ($ph) {
            $_SESSION['ws_user'] = ['kind' => 'penghuni', 'penghuni_id' => (int) $ph['penghuni_id']];
            ws_set_flash('Selamat datang, ' . $ph['nama']);
        }
    }
    header('Location: ' . ws_url('index.php'));
    exit;
}

if ($action === 'forgot_password') {
    $pg = db_fetch_one($conn, 'SELECT no_telfon FROM pengelola ORDER BY pengelola_id LIMIT 1');
    $telp = $pg['no_telfon'] ?? '081210000001';
    ws_set_flash("Hubungi pengelola (Bu Novi: {$telp}) untuk bantuan kata sandi.");
    header('Location: ' . ws_url('index.php'));
    exit;
}

header('Location: ' . ws_url('index.php'));
exit;