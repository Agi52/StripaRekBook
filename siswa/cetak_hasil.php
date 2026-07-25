<?php
require_once '../includes/config.php';
requireSiswa();
require_once '../includes/naive_bayes.php';

$siswa_id = $_SESSION['siswa_id'];
if (!sudahIsiKuesioner($siswa_id)) redirect('kuesioner.php');

$hasil = getHasilRekomendasi($siswa_id);
if (empty($hasil)) redirect('dashboard.php');

$rekomendasi_utama = $hasil[0];

$db = getDB();
$siswa = $db->query("SELECT * FROM siswa WHERE id = $siswa_id")->fetch_assoc();

// Ambil jawaban kuesioner
$jawaban_list = [];
$res = $db->query("
    SELECT p.urutan, p.teks_pertanyaan, pj.teks_pilihan, g.nama_genre
    FROM jawaban_siswa js
    JOIN pertanyaan p ON js.pertanyaan_id = p.id
    JOIN pilihan_jawaban pj ON js.pilihan_id = pj.id
    JOIN genre g ON js.genre_id = g.id
    WHERE js.siswa_id = $siswa_id
    ORDER BY p.urutan
");
while ($r = $res->fetch_assoc()) $jawaban_list[] = $r;
$db->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Hasil Rekomendasi - <?= $siswa['nama'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @page { size: A4; margin: 1.5cm; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; font-size: 12px; }
        }
        body { font-family: 'Times New Roman', Times, serif; background: white; color: #000; }
        .container-print { max-width: 820px; margin: 0 auto; padding: 30px; }

        /* KOP */
        .kop { display: flex; align-items: center; gap: 18px; border-bottom: 3px double #0057B8; padding-bottom: 14px; margin-bottom: 18px; }
        .kop-logo { width: 80px; height: 80px; border-radius: 50%; background: #0057B8; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: gold; border: 3px solid #FFD700; flex-shrink: 0; }
        .kop-teks { flex: 1; text-align: center; }
        .kop-teks .instansi { font-size: 0.8rem; font-weight: bold; margin: 0; }
        .kop-teks .nama-sekolah { font-size: 1.4rem; font-weight: 900; margin: 2px 0 4px; text-transform: uppercase; color: #0057B8; }
        .kop-teks .alamat { font-size: 0.72rem; color: #444; }

        /* JUDUL */
        .judul-dokumen { text-align: center; margin: 16px 0; padding: 12px; background: #f0f6ff; border-radius: 8px; border: 1px solid #d0e4ff; }
        .judul-dokumen h2 { font-size: 1rem; font-weight: 900; text-transform: uppercase; margin-bottom: 2px; color: #003d82; }
        .judul-dokumen p { font-size: 0.75rem; margin: 0; color: #555; }

        /* IDENTITAS */
        .identitas-box { border: 1.5px solid #0057B8; border-radius: 8px; padding: 14px 18px; margin-bottom: 18px; background: #fafcff; }
        .identitas-box h4 { font-size: 0.85rem; font-weight: 700; color: #0057B8; border-bottom: 1px solid #d0e4ff; padding-bottom: 6px; margin-bottom: 10px; }
        .id-row { display: flex; gap: 0; font-size: 0.83rem; margin-bottom: 5px; }
        .id-label { width: 140px; color: #555; font-weight: bold; flex-shrink: 0; }
        .id-sep { width: 16px; }
        .id-val { font-weight: bold; }

        /* HASIL REKOMENDASI */
        .hasil-utama { background: #0057B8; color: white; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; text-align: center; }
        .hasil-utama .label { font-size: 0.72rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; opacity: 0.8; margin-bottom: 4px; }
        .hasil-utama .genre-name { font-size: 1.3rem; font-weight: 900; margin-bottom: 6px; }
        .hasil-utama .deskripsi { font-size: 0.78rem; opacity: 0.9; margin: 0; }

        /* TABEL PERINGKAT */
        table { width: 100%; border-collapse: collapse; font-size: 0.82rem; margin-bottom: 16px; }
        th { background: #0057B8; color: white; padding: 8px 10px; text-align: center; border: 1px solid #003d82; font-size: 0.78rem; }
        td { padding: 7px 10px; border: 1px solid #c8dcff; }
        tr:nth-child(even) td { background: #f5f9ff; }
        tr:first-child td { font-weight: 700; color: #0057B8; }

        /* KUESIONER */
        .q-table td { font-size: 0.75rem; }
        .q-num { width: 28px; text-align: center; font-weight: bold; }
        .q-jawaban { color: #0057B8; font-weight: bold; }

        /* PENJELASAN */
        .formula-section { background: #f0f6ff; border: 1px solid #c8dcff; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; }
        .formula-section h5 { font-size: 0.83rem; font-weight: 700; color: #003d82; margin-bottom: 8px; }
        .formula-section p { font-size: 0.75rem; color: #444; margin-bottom: 4px; }
        .formula { font-family: 'Courier New', monospace; font-size: 0.72rem; background: #1a2a4a; color: #7dd8ff; border-radius: 4px; padding: 4px 8px; display: inline-block; margin-top: 2px; }

        /* TTD */
        .ttd-area { display: flex; justify-content: flex-end; margin-top: 30px; }
        .ttd-box { text-align: center; font-size: 0.82rem; }
        .ttd-space { height: 65px; }
        .ttd-nama { font-weight: 700; border-top: 1px solid #000; padding-top: 4px; }
        .ttd-nip { font-size: 0.72rem; }

        .no-print { margin-bottom: 16px; }
        .badge-rank { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 0.72rem; font-weight: 700; color: white; }
        .br-1 { background: #DAA520; }
        .br-2 { background: #909090; }
        .br-3 { background: #8B6914; }
        .br-other { background: #0057B8; }
    </style>
</head>
<body>
<div class="container-print">

    <div class="no-print d-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Cetak / Print PDF</button>
        <a href="hasil.php" class="btn btn-outline-secondary btn-sm">← Kembali</a>
    </div>

    <!-- KOP -->
    <div class="kop">
        <div class="kop-logo"><img src="../assets/logostripa.jpeg" alt="Logo SRIPAA" style="width: 100%; height: 100%; object-fit: contain; border-radius: 50%;"></div>
        <div class="kop-teks">
            <p class="instansi">PEMERINTAH KABUPATEN BANJARNEGARA — DINAS PENDIDIKAN PEMUDA DAN OLAHRAGA</p>
            <div class="nama-sekolah">SMP Negeri 3 Pagedongan</div>
            <div class="alamat">Desa Pagedongan, Kec. Pagedongan, Kab. Banjarnegara, Jawa Tengah 53471</div>
        </div>
    </div>

    <!-- JUDUL -->
    <div class="judul-dokumen">
        <h2>Kartu Hasil Rekomendasi Genre Buku</h2>
        <p>Sistem Rekomendasi Berbasis Metode Naive Bayes Classifier | Tahun Pelajaran 2024/2025</p>
    </div>

    <!-- IDENTITAS SISWA -->
    <div class="identitas-box">
        <h4>🎓 Identitas Siswa</h4>
        <div class="id-row"><span class="id-label">Nama Lengkap</span><span class="id-sep">:</span><span class="id-val"><?= $siswa['nama'] ?></span></div>
        <div class="id-row"><span class="id-label">NIS</span><span class="id-sep">:</span><span class="id-val"><?= $siswa['nis'] ?></span></div>
        <div class="id-row"><span class="id-label">Kelas</span><span class="id-sep">:</span><span class="id-val"><?= $siswa['kelas'] ?></span></div>
        <div class="id-row"><span class="id-label">Tanggal Pengisian</span><span class="id-sep">:</span><span class="id-val"><?= date('d F Y', strtotime($hasil[0]['tanggal'])) ?></span></div>
    </div>

    <!-- HASIL UTAMA -->
    <div class="hasil-utama">
        <div class="label">✨ Rekomendasi Genre Buku Terbaik</div>
        <div class="genre-name"><?= $rekomendasi_utama['nama_genre'] ?></div>
        <div class="deskripsi"><?= $rekomendasi_utama['deskripsi'] ?></div>
        <div style="margin-top:8px; font-size:0.78rem; opacity:0.8;">
            Probabilitas: <strong><?= round($rekomendasi_utama['skor_probabilitas']*100, 2) ?>%</strong>
            &nbsp;|&nbsp; Contoh Buku: <strong><?= $rekomendasi_utama['contoh_buku'] ?></strong>
        </div>
    </div>

    <!-- TABEL PERINGKAT -->
    <h5 style="font-size:0.85rem;font-weight:700;color:#003d82;margin-bottom:8px;">📊 Peringkat Seluruh Genre Rekomendasi</h5>
    <table>
        <thead>
            <tr>
                <th width="6%">Rank</th>
                <th width="32%">Genre Buku</th>
                <th width="42%">Deskripsi Singkat</th>
                <th width="12%">Probabilitas</th>
                <th width="8%">Ket.</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($hasil as $h):
            $badge_class = $h['peringkat'] <= 3 ? ['br-1','br-2','br-3'][$h['peringkat']-1] : 'br-other';
        ?>
        <tr>
            <td style="text-align:center;"><span class="badge-rank <?= $badge_class ?>">#<?= $h['peringkat'] ?></span></td>
            <td><?= $h['nama_genre'] ?></td>
            <td style="font-size:0.72rem;color:#444;"><?= mb_substr($h['deskripsi'], 0, 80) ?>...</td>
            <td style="text-align:center;font-weight:700;"><?= round($h['skor_probabilitas']*100, 2) ?>%</td>
            <td style="text-align:center;"><?= $h['peringkat']==1 ? '⭐ Utama' : '' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- PENJELASAN METODE -->
    <div class="formula-section">
        <h5>🔬 Keterangan Metode Naive Bayes</h5>
        <p>Rekomendasi dihitung menggunakan algoritma <strong>Naive Bayes Classifier</strong> dengan Laplace Smoothing dan normalisasi Softmax:</p>
        <p><span class="formula">P(Genre|X) ∝ log P(Genre) + Σ log P(xᵢ|Genre)</span></p>
        <p style="margin-top:6px;">Genre dengan nilai posterior probabilitas tertinggi menjadi rekomendasi utama. Nilai probabilitas telah dinormalisasi sehingga totalnya = 100%.</p>
    </div>

    <!-- REKAP JAWABAN KUESIONER -->
    <h5 style="font-size:0.85rem;font-weight:700;color:#003d82;margin-bottom:8px;">📝 Rekap Jawaban Kuesioner (10 Pertanyaan)</h5>
    <table class="q-table">
        <thead>
            <tr>
                <th class="q-num">No</th>
                <th>Pertanyaan</th>
                <th>Jawaban Dipilih</th>
                <th width="20%">Indikasi Genre</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($jawaban_list as $j): ?>
        <tr>
            <td class="q-num"><?= $j['urutan'] ?></td>
            <td><?= $j['teks_pertanyaan'] ?></td>
            <td class="q-jawaban"><?= $j['teks_pilihan'] ?></td>
            <td style="font-size:0.7rem;"><?= $j['nama_genre'] ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <div class="ttd-area">
        <div class="ttd-box">
            <p>Pagedongan, <?= date('d F Y') ?></p>
            <p>Guru / Wali Kelas</p>
            <div class="ttd-space"></div>
            <div class="ttd-nama">( _________________________ )</div>
            <div class="ttd-nip">NIP. _______________________</div>
        </div>
    </div>

    <div style="margin-top:20px;padding-top:10px;border-top:1px solid #ddd;font-size:0.68rem;color:#999;text-align:center;">
        Dokumen ini digenerate otomatis oleh Sistem Rekomendasi Buku SMPN 3 Pagedongan | <?= date('d/m/Y H:i') ?> WIB
    </div>
</div>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
</body>
</html>
