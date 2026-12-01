<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Kasir';

// Ambil pasien yang sudah selesai periksa tapi belum ada di tabel transaksi
 $stmt = $pdo->query("SELECT k.id as id_kunjungan, k.jenis_bayar, k.id_poli, p.nama, p.no_rm, pol.nama_poli 
                     FROM kunjungan k 
                     JOIN pasien p ON k.id_pasien = p.id 
                     JOIN poliklinik pol ON k.id_poli = pol.id 
                     WHERE k.status = 'selesai' 
                     AND k.id NOT IN (SELECT id_kunjungan FROM transaksi) 
                     ORDER BY k.id DESC");
 $pasien_tagihan = $stmt->fetchAll();

// Fungsi Hitung Tagihan Dinamis (PERBAIKAN: Cek id_poli)
function hitungTagihan($pdo, $id_kunjungan, $jenis_bayar, $id_poli) {
    if ($jenis_bayar != 'Umum') return 0; // BPJS/Asuransi tercover 100%
    
    $total = 0;
    
    // 1. Biaya Administrasi
    $stmt_admin = $pdo->prepare("SELECT harga FROM tarif_layanan WHERE nama_layanan = 'Biaya Administrasi'");
    $stmt_admin->execute();
    $total += $stmt_admin->fetchColumn();
    
    // 2. Biaya Konsultasi (Dibedakan berdasarkan id_poli)
    // Asumsi: id_poli 1 = Umum. Selain itu (Gigi, Anak, PD) = Spesialis
    $tarif_konsul = ($id_poli == 1) ? 'Konsultasi Dokter Umum' : 'Konsultasi Dokter Spesialis';
    $stmt_konsul = $pdo->prepare("SELECT harga FROM tarif_layanan WHERE nama_layanan = ?");
    $stmt_konsul->execute([$tarif_konsul]);
    $total += $stmt_konsul->fetchColumn();
    
    // 3. Biaya Obat
    $stmt_obat = $pdo->prepare("SELECT ro.jumlah_obat, o.harga FROM resep_obat ro JOIN obat o ON ro.id_obat = o.id WHERE ro.id_kunjungan = ?");
    $stmt_obat->execute([$id_kunjungan]);
    while($o = $stmt_obat->fetch()) { $total += ($o['jumlah_obat'] * $o['harga']); }
    
    return $total;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir & Pembayaran | E-Clinic System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-workspace: #f4f9fd; --sidebar-bg: #073b61; --sidebar-hover: rgba(255, 255, 255, 0.08); --card-white: #ffffff; --text-main: #0a2540; --text-body: #475569; --text-muted: #94a3b8; --border-light: #e6eff7; --primary-blue: #0284c7; --primary-dark: #0369a1; --accent-blue: #38bdf8; --radius-box: 14px; --danger: #ef4444; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-workspace); min-height: 100vh; color: var(--text-body); }
        .dashboard-container { display: flex; min-height: 100vh; width: 100%; align-items: flex-start; }
        .sidebar { width: 270px; height: 100vh; position: sticky; top: 0; background: var(--sidebar-bg); color: #ffffff; padding: 30px 18px; display: flex; flex-direction: column; flex-shrink: 0; box-shadow: 4px 0 25px rgba(7, 59, 97, 0.15); z-index: 10; overflow-y: auto; }
        .sidebar-header { text-align: center; padding-bottom: 25px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); margin-bottom: 25px; }
        .sidebar-header .logo-icon { font-size: 2.2rem; color: var(--accent-blue); margin-bottom: 8px; }
        .sidebar-header h3 { font-size: 1.2rem; font-weight: 700; color: #f8fafc; }
        .sidebar-header span { font-size: 0.75rem; color: #7dd3fc; text-transform: uppercase; letter-spacing: 1px; display: block; margin-top: 2px; opacity: 0.8; }
        .sidebar-menu { display: flex; flex-direction: column; gap: 8px; flex-grow: 1; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; color: #93c5fd; text-decoration: none; padding: 12px 16px; border-radius: 10px; font-size: 0.9rem; font-weight: 500; position: relative; transition: all 0.3s ease; }
        .sidebar-menu a i { width: 24px; text-align: center; color: #94a3b8; }
        .sidebar-menu a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar-menu a.active { background: linear-gradient(90deg, #0284c7 0%, #0369a1 100%); color: #fff; font-weight: 600; box-shadow: 0 4px 15px rgba(2, 132, 199, 0.4); }
        .sidebar-menu a.active::before { content: ''; position: absolute; left: 0; top: 25%; height: 50%; width: 4px; background: #38bdf8; border-radius: 0 4px 4px 0; }
        .logout-btn { margin-top: auto; background: rgba(239, 68, 68, 0.1); color: #fca5a5; }
        .logout-btn:hover { background: var(--danger); color: #fff; }
        
        .main-content { flex-grow: 1; padding: 30px 40px; overflow-x: hidden; width: calc(100% - 270px); }
        .navbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: var(--card-white); padding: 18px 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); }
        .navbar h1 { font-size: 1.4rem; color: var(--text-main); font-weight: 700; }
        .user-profile { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 40px; height: 40px; background: var(--primary-blue); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; }
        
        .card { background: var(--card-white); padding: 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06); }
        .card-header-title { font-size: 1.1rem; color: var(--text-main); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; color: var(--text-muted); padding: 14px 16px; border-bottom: 2px solid var(--border-light); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; background: #f8fafc; }
        td { padding: 14px 16px; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; color: var(--text-body); }
        .btn-action { background: #10b981; color: white; padding: 8px 15px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; border: none; cursor: pointer; }
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .badge-bpjs { background: #dcfce7; color: #166534; } .badge-umum { background: #e0e7ff; color: #3730a3; }
        
        .action-btns { display: flex; gap: 8px; justify-content: center; }
        .btn-billing { background: #f59e0b; color: white; }
        
        /* MODAL */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); justify-content: center; align-items: flex-start; z-index: 1000; overflow-y: auto; padding: 40px 0; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: white; padding: 32px; border-radius: var(--radius-box); width: 90%; max-width: 550px; box-shadow: 0 20px 25px rgba(0,0,0,0.2); margin: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; border-bottom: 1px solid var(--border-light); padding-bottom: 16px; }
        .modal-header h2 { font-size: 1.2rem; color: var(--text-main); }
        .close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }
        .form-group { margin-bottom: 16px; }
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; }
        .info-box { background: #f1f5f9; padding: 15px; border-radius: 8px; margin: 15px 0; text-align: center; font-size: 0.9rem; }
        .info-box strong { display: block; font-size: 1.2rem; color: var(--primary-dark); margin-top: 5px; }
        .btn-pay { width: 100%; padding: 14px; background: #10b981; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 1rem; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span>Kasir & Keuangan</span>
            </div>
            <div class="sidebar-menu">
                <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="antrean_bayar.php" class="active"><i class="fa-solid fa-cash-register"></i> Antrean Pembayaran</a>
                <a href="riwayat_pembayaran.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Pembayaran</a>
                <a href="laporan_keuangan.php"><i class="fa-solid fa-file-invoice-dollar"></i> Laporan Keuangan</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <h1>Antrean Pembayaran Pasien</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Kasir: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-receipt"></i> Pasien Menunggu Pembayaran</div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>No. RM</th><th>Nama Pasien</th><th>Poli</th><th>Penjamin</th><th style="text-align:right;">Total Tagihan</th><th style="text-align:center;">Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($pasien_tagihan) > 0): ?>
                                <?php foreach ($pasien_tagihan as $p): 
                                    $tagihan = hitungTagihan($pdo, $p['id_kunjungan'], $p['jenis_bayar'], $p['id_poli']);
                                ?>
                                <tr>
                                    <td><strong><?= $p['no_rm'] ?></strong></td>
                                    <td><?= htmlspecialchars($p['nama']) ?></td>
                                    <td><?= htmlspecialchars($p['nama_poli']) ?></td>
                                    <td><span class="badge <?= $p['jenis_bayar'] == 'BPJS' ? 'badge-bpjs' : 'badge-umum' ?>"><?= $p['jenis_bayar'] ?></span></td>
                                    <td style="text-align:right; font-weight:600; color:#047857;">Rp <?= number_format($tagihan, 0, ',', '.') ?></td>
                                    <td style="text-align:center;">
                                        <div class="action-btns">
                                            <button onclick="openModal('<?= $p['id_kunjungan'] ?>', '<?= htmlspecialchars($p['nama']) ?>', '<?= $p['jenis_bayar'] ?>', '<?= $tagihan ?>')" class="btn-action">
                                                <i class="fa-solid fa-cash-register"></i> Proses
                                            </button>
                                            <button onclick="printDoc('cetak_billing.php?id_kunjungan=<?= $p['id_kunjungan'] ?>')" class="btn-action btn-billing">
                                                <i class="fa-solid fa-file-invoice"></i> Billing
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align: center; color: #64748b; padding: 40px;">Tidak ada tagihan tertunggak.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PEMBAYARAN -->
    <div class="modal-overlay" id="modalBayar">
        <div class="modal-box">
            <div class="modal-header">
                <h2><i class="fa-solid fa-cash-register"></i> Validasi Pembayaran</h2>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <form id="formKasir" action="proses_bayar.php" method="POST">
                <input type="hidden" name="id_kunjungan" id="modal_id">
                <input type="hidden" name="total_tagihan" id="modal_tagihan">
                <input type="hidden" name="jenis_bayar" id="modal_jenis">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                    <div><strong>Nama Pasien:</strong><br><span id="modal_nama"></span></div>
                    <div><strong>Metode Pembayaran:</strong><br>
                        <select name="metode_pembayaran" id="metode" class="form-control" onchange="ubahMetode()" style="margin-top:5px;">
                            <option value="Tunai">Tunai</option>
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                </div>

                <div id="area-tunai">
                    <div class="form-group"><label>Uang Diterima (Rp)</label><input type="number" name="jumlah_bayar" id="uang_masuk" class="form-control" oninput="hitungKembalian()" required></div>
                    <div class="form-group"><label>Kembalian (Rp)</label><input type="text" id="kembalian" class="form-control" readonly style="background: #d1fae5; font-weight: bold;"></div>
                </div>
                <div id="area-transfer" style="display:none; background:#f8fafc; padding:15px; border-radius:8px; border:1px dashed #94a3b8; margin-bottom: 15px;">
                    <p style="margin-bottom:10px; text-align:center; color:#475569;">Silakan transfer ke rekening berikut:</p>
                    <div style="display:flex; justify-content:space-around; font-weight:bold; color:#0a2540;">
                        <span>BCA<br>1234567890</span><span>Mandiri<br>0987654321</span>
                    </div>
                    <p style="font-size:0.8rem; color:#dc2626; text-align:center; margin-top:10px;">*Pastikan dana masuk sebelum menekan tombol validasi.</p>
                </div>
                <div id="area-qris" style="display:none; text-align:center; background:#f8fafc; padding:15px; border-radius:8px; border:1px dashed #94a3b8; margin-bottom: 15px;">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=QRIS_Klinik_Pratama_Ramadan" alt="QRIS" style="margin: 0 auto 10px auto; display:block;">
                    <p style="font-size:0.8rem; color:#dc2626;">*Scan QRIS di atas, pastikan sukses sebelum validasi.</p>
                </div>

                <div class="info-box">
                    Total Tagihan: <strong id="modal_total_text">Rp 0</strong>
                </div>
                <button type="submit" class="btn-pay"><i class="fa-solid fa-check-circle"></i> Validasi & Bayar Lunas</button>
            </form>
        </div>
    </div>

    <iframe id="printFrame" style="position:absolute; top:-1000px; left:-1000px; width:0; height:0; border:0;"></iframe>
    <script>
        function openModal(id, nama, jenis, tagihan) {
            document.getElementById('modal_id').value = id;
            document.getElementById('modal_nama').innerText = nama;
            document.getElementById('modal_jenis').value = jenis;
            document.getElementById('modal_tagihan').value = tagihan;
            document.getElementById('modal_total_text').innerText = "Rp " + new Intl.NumberFormat('id-ID').format(tagihan);
            
            if (jenis !== 'Umum') {
                document.getElementById('metode').value = 'Tunai';
                document.getElementById('metode').disabled = true;
                document.getElementById('area-tunai').style.display = 'none';
                document.getElementById('uang_masuk').value = 0;
                document.getElementById('uang_masuk').required = false;
            } else {
                document.getElementById('metode').disabled = false;
                ubahMetode();
            }
            document.getElementById('modalBayar').classList.add('active');
        }
        function ubahMetode() {
            let metode = document.getElementById('metode').value;
            let areaTunai = document.getElementById('area-tunai');
            let areaTransfer = document.getElementById('area-transfer');
            let areaQris = document.getElementById('area-qris');
            let uangMasuk = document.getElementById('uang_masuk');

            areaTunai.style.display = 'none';
            areaTransfer.style.display = 'none';
            areaQris.style.display = 'none';
            uangMasuk.required = false;

            if (metode === 'Tunai') {
                areaTunai.style.display = 'block';
                uangMasuk.required = true;
            } else if (metode === 'Transfer Bank') {
                areaTransfer.style.display = 'block';
                uangMasuk.value = document.getElementById('modal_tagihan').value;
            } else if (metode === 'QRIS') {
                areaQris.style.display = 'block';
                uangMasuk.value = document.getElementById('modal_tagihan').value;
            }
        }
        function closeModal() { document.getElementById('modalBayar').classList.remove('active'); }
        function hitungKembalian() {
            let tagihan = parseFloat(document.getElementById('modal_tagihan').value);
            let bayar = parseFloat(document.getElementById('uang_masuk').value) || 0;
            let kembalian = bayar - tagihan;
            document.getElementById('kembalian').value = new Intl.NumberFormat('id-ID').format(kembalian < 0 ? 0 : kembalian);
        }
        function printDoc(url) {
            var iframe = document.getElementById('printFrame');
            iframe.src = url;
            iframe.onload = function() {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            };
        }
    </script>
</body>
</html>