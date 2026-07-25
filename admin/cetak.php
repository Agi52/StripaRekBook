<?php
require_once '../includes/config.php';
requireAdmin();
$db = getDB();

$kelas_filter = isset($_GET['kelas']) ? sanitize($_GET['kelas']) : '';
$where = "WHERE hr.peringkat = 1";
if ($kelas_filter) $where .= " AND s.kelas = '$kelas_filter'";

$data = $db->query("
    SELECT s.nis, s.nama, s.kelas, g.nama_genre, hr.skor_probabilitas, hr.tanggal
    FROM hasil_rekomendasi hr
    JOIN siswa s ON hr.siswa_id = s.id
    JOIN genre g ON hr.genre_id = g.id
    $where ORDER BY s.kelas, s.nama
");

$total = $db->query("SELECT COUNT(*) as c FROM siswa")->fetch_assoc()['c'];
$sudah = $db->query("SELECT COUNT(DISTINCT siswa_id) as c FROM hasil_rekomendasi")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Rekomendasi - SMPN 3 Pagedongan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
            .page-break { page-break-after: always; }
        }
        body { font-family: 'Times New Roman', serif; background: white; color: #000; }
        .kop {
            border-bottom: 3px double #000;
            padding-bottom: 12px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .kop-logo {
            width: 80px; height: 80px;
            background: #0057B8;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; color: white; flex-shrink: 0;
            overflow: hidden;
        }
        .kop-logo img {
            width: 100%; height: 100%;
            object-fit: cover;
        }
        .kop-text { flex: 1; text-align: center; }
        .kop-text h1 { font-size: 1.1rem; font-weight: 900; margin: 0; text-transform: uppercase; }
        .kop-text h2 { font-size: 1.5rem; font-weight: 900; margin: 4px 0; text-transform: uppercase; }
        .kop-text p { font-size: 0.82rem; margin: 0; }
        .judul-laporan { text-align: center; margin: 16px 0; }
        .judul-laporan h3 { font-size: 1.1rem; font-weight: 700; text-decoration: underline; text-transform: uppercase; }
        .judul-laporan p { font-size: 0.85rem; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th { background: #0057B8; color: white; padding: 8px; text-align: center; border: 1px solid #000; }
        td { padding: 6px 8px; border: 1px solid #000; }
        tr:nth-child(even) td { background: #f0f6ff; }
        .ttd-area { margin-top: 40px; display: flex; justify-content: flex-end; }
        .ttd-box { text-align: center; }
        .ttd-box .ttd-space { height: 70px; }
        .stat-box { display: flex; gap: 20px; margin-bottom: 14px; }
        .stat-item { background: #f0f6ff; border: 1px solid #c8dcff; border-radius: 6px; padding: 8px 16px; font-size: 0.82rem; }
        .stat-item strong { display: block; font-size: 1.2rem; color: #0057B8; }
    </style>
</head>
<body>
<div class="container" style="max-width:900px;padding:30px;">

    <div class="no-print mb-3 d-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer me-1"></i>Cetak / Print</button>
        <a href="rekomendasi.php" class="btn btn-outline-secondary">← Kembali</a>
    </div>

    <!-- KOP SURAT -->
    <div class="kop">
        <div class="kop-logo"><img src="../assets/logostripa.jpeg" alt="Logo SMPN 3"></div>
        <div class="kop-text">
            <p>PEMERINTAH KABUPATEN BANJARNEGARA</p>
            <p>DINAS PENDIDIKAN PEMUDA DAN OLAHRAGA</p>
            <h2>SMP NEGERI 3 PAGEDONGAN</h2>
            <p>Alamat: Desa Pagedongan, Kecamatan Pagedongan, Kabupaten Banjarnegara, Jawa Tengah</p>
        </div>
    </div>

    <!-- JUDUL -->
    <div class="judul-laporan">
        <h3>Laporan Hasil Rekomendasi Genre Buku</h3>
        <p>Berdasarkan Metode Naive Bayes Classifier</p>
        <p>Tahun Ajaran 2024/2025 <?= $kelas_filter ? '| Kelas: ' . $kelas_filter : '' ?></p>
    </div>

    <!-- STATISTIK -->
    <div class="stat-box">
        <div class="stat-item"><strong><?= $total ?></strong>Total Siswa</div>
        <div class="stat-item"><strong><?= $sudah ?></strong>Sudah Isi Kuesioner</div>
        <div class="stat-item"><strong><?= $total - $sudah ?></strong>Belum Isi Kuesioner</div>
        <div class="stat-item"><strong><?= date('d/m/Y') ?></strong>Tanggal Cetak</div>
    </div>

    <!-- TABEL -->
    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="14%">NIS</th>
                <th width="28%">Nama Siswa</th>
                <th width="8%">Kelas</th>
                <th width="30%">Rekomendasi Genre Utama</th>
                <th width="10%">Probabilitas</th>
                <th width="12%">Tanggal</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $no = 1; $found = false;
        while ($r = $data->fetch_assoc()):
            $found = true;
        ?>
        <tr>
            <td style="text-align:center;"><?= $no++ ?></td>
            <td><?= $r['nis'] ?></td>
            <td><?= $r['nama'] ?></td>
            <td style="text-align:center;"><?= $r['kelas'] ?></td>
            <td><?= $r['nama_genre'] ?></td>
            <td style="text-align:center;"><?= round($r['skor_probabilitas']*100, 1) ?>%</td>
            <td style="text-align:center;"><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
        </tr>
        <?php endwhile; ?>
        <?php if (!$found): ?>
        <tr><td colspan="7" style="text-align:center;padding:20px;color:#888;">Belum ada data rekomendasi</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <div class="ttd-area">
        <div class="ttd-box">
            <p>Pagedongan, <?= date('d F Y') ?></p>
            <p>Kepala SMPN 3 Pagedongan</p>
            <div class="ttd-space"></div>
            <p><strong>(__________________________)</strong></p>
            <p style="font-size:0.8rem;">NIP. ____________________</p>
        </div>
    </div>
</div>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
</body>
</html>
<?php $db->close(); ?>
