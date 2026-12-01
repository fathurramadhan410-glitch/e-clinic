<?php
require '../../includes/auth.php';
checkRole('admin_pendaftaran');
require '../../config/database.php';
require '../../includes/function.php';
require '../../includes/header.php';

// Cek apakah parameter sukses ada dan tidak kosong
if (isset($_GET['sukses']) && $_GET['sukses'] !== '') {
    $id_pasien = $_GET['sukses'];
    
    // Pastikan ID adalah angka yang valid
    if (is_numeric($id_pasien)) {
        echo "<div class='alert alert-success'>
                Data pasien berhasil disimpan! <br><br> 
                <a href='cetak_kartu.php?id=" . htmlspecialchars($id_pasien) . "' target='_blank' class='btn btn-primary' style='margin-right: 10px;'>Cetak Kartu</a> 
                <a href='cetak_sep.php?id=" . htmlspecialchars($id_pasien) . "' target='_blank' class='btn btn-primary' style='background: #059669;'>Cetak SEP</a>
              </div>";
    } else {
        echo "<div class='alert alert-danger'>Error: ID Pasien tidak valid!</div>";
    }
} elseif (isset($_GET['error'])) {
    echo "<div class='alert alert-danger'>Gagal mendaftarkan pasien. Silakan coba lagi.</div>";
}
?>
<div class="card">
    <div class="card-header">
        <h2>Formulir Pendaftaran Pasien Baru</h2>
    </div>
    <form action="proses_daftar.php" method="POST">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label>NIK (Nomor Induk Kependudukan)</label>
                <input type="text" name="nik" class="form-control" required maxlength="16">
            </div>
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Kontak / No. HP</label>
                <input type="text" name="kontak" class="form-control">
            </div>
            <div class="form-group">
                <label>Penjamin / Asuransi</label>
                <select name="penjamin" class="form-control">
                    <option value="Umum">Umum</option>
                    <option value="BPJS">BPJS Kesehatan</option>
                    <option value="Asuransi">Asuransi Swasta</option>
                </select>
            </div>
            <div class="form-group" style="grid-column: span 2;">
                <label>Alamat Domisili</label>
                <textarea name="alamat" class="form-control" rows="2"></textarea>
            </div>
            <div class="form-group" style="grid-column: span 2;">
                <label>Riwayat Penyakit / Alergi (Opsional)</label>
                <input type="text" name="riwayat" class="form-control" placeholder="Contoh: Punya riwayat alergi seafood">
            </div>
        </div>
        <div style="margin-top: 20px; text-align: right;">
            <button type="submit" class="btn btn-primary">Daftarkan Pasien</button>
        </div>
    </form>
</div>
<?php require '../../includes/footer.php'; ?>