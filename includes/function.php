<?php

function generateNoRM($pdo) {
    $tahun = date('Y'); 
    $bulan = date('m');
    $stmt = $pdo->query("SELECT COUNT(id) as total FROM patients");
    $row = $stmt->fetch();
    $count = $row['total'] + 1;
    return "RM-" . $tahun . $bulan . "-" . str_pad($count, 4, '0', STR_PAD_LEFT);
}

function formatTanggal($tanggal) {
    $bulan = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    $split = explode('-', $tanggal);
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

?>