<?php
require 'connection.php';

$stmt = $pdo->query("SELECT * FROM public.v_ringkasan_okupansi_gedung");
$data = $stmt->fetchAll();

print_r($data);
