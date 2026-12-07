<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

unset($_SESSION['ws_user']);
ws_set_flash('Keluar dari Wisma Sandika');

header('Location: ' . ws_url('index.php'));
exit;