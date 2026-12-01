<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit; }
require '../../config/database.php';

 $id_kunjungan = $_GET['id_kunjungan'] ?? 0;

// PERBAIKAN: JOIN ke tabel obat agar nama_obat bisa terbaca
 $stmt = $pdo->prepare("SELECT ro.*, o.nama_obat, o.dosis 
                       FROM resep_obat ro 
                       LEFT JOIN obat o ON ro.id_obat = o.id 
                       WHERE ro.id_kunjungan = ?");
 $stmt->execute([$id_kunjungan]);
 $obat_list = $stmt->fetchAll();

if (count($obat_list) > 0) {
    foreach ($obat_list as $o) {
        // Pengecekan agar tidak error jika ada data yang kosong
        $nama_obat = htmlspecialchars($o['nama_obat'] ?? 'Obat Tidak Dikenal');
        $dosis = htmlspecialchars($o['dosis'] ?? '-');
        $aturan = htmlspecialchars($o['aturan_pakai'] ?? '-');
        $id = $o['id'];
        
        echo '<div class="obat-item" style="border: 1px solid #e2e8f0; padding: 15px; border-radius: 8px; margin-bottom: 10px;">';
        echo '    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">';
        echo '        <strong style="font-size: 15px; color: #0f172a;">'. $nama_obat .' ('. $dosis .')</strong>';
        echo '    </div>';
        echo '    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">';
        echo '        <div>';
        echo '            <label style="font-size: 12px; color: #64748b;">Jumlah</label>';
        echo '            <input type="number" name="jumlah_obat['.$id.']" value="'.htmlspecialchars($o['jumlah_obat'] ?? 1).'" class="form-control" style="margin-top: 4px;" required>';
        echo '        </div>';
        echo '        <div>';
        echo '            <label style="font-size: 12px; color: #64748b;">Aturan Pakai (Etiket)</label>';
        echo '            <input type="text" name="aturan_pakai['.$id.']" value="'.$aturan.'" class="form-control" style="margin-top: 4px;" placeholder="Contoh: 3x sehari 1 tablet" required>';
        echo '        </div>';
        echo '    </div>';
        echo '    <div style="margin-top: 10px;">';
        echo '        <label style="font-size: 12px; color: #64748b;">Catatan Farmasi (Etiket Tambahan)</label>';
        echo '        <input type="text" name="catatan_farmasi['.$id.']" value="'.htmlspecialchars($o['catatan_farmasi'] ?? '').'" class="form-control" style="margin-top: 4px;" placeholder="Contoh: Diminum setelah makan">';
        echo '    </div>';
        echo '</div>';
    }
} else {
    echo '<p style="text-align: center; color: #dc2626; padding: 15px;">Tidak ada obat yang diresepkan untuk pasien ini.</p>';
}
?>