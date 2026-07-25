<?php
require_once '../includes/config.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) redirect('siswa.php');

$db = getDB();
$siswa = $db->query("SELECT * FROM siswa WHERE id=$id")->fetch_assoc();
if (!$siswa) redirect('siswa.php');

require_once '../includes/naive_bayes.php';
$hasil = getHasilRekomendasi($id);

// Ambil jawaban kuesioner
$jawaban = $db->query("
    SELECT p.teks_pertanyaan, pj.teks_pilihan, g.nama_genre, g.warna
    FROM jawaban_siswa js
    JOIN pertanyaan p ON js.pertanyaan_id = p.id
    JOIN pilihan_jawaban pj ON js.pilihan_id = pj.id
    JOIN genre g ON js.genre_id = g.id
    WHERE js.siswa_id = $id
    ORDER BY p.urutan
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Siswa - <?= $siswa['nama'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #0057B8; --sidebar-w: 260px; }
        body { font-family: 'Poppins', sans-serif; background: #f0f6ff; margin: 0; }
        .sidebar { width: var(--sidebar-w); height: 100vh; position: fixed; top: 0; left: 0; background: linear-gradient(180deg, #003d82, #0057B8); display: flex; flex-direction: column; z-index: 100; }
        .sidebar-brand { padding: 24px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; gap: 12px; }
        .brand-logo { width: 44px; height: 44px; background: linear-gradient(135deg, #FFD700, #FFA500); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; overflow: hidden; }
        .brand-logo img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .brand-text strong { color: white; display: block; font-size: 0.88rem; }
        .brand-text span { color: rgba(255,255,255,0.7); font-size: 0.72rem; }
        .sidebar-nav { padding: 16px 12px; flex: 1; }
        .nav-section-title { color: rgba(255,255,255,0.5); font-size: 0.68rem; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase; padding: 8px 12px 4px; }
        .nav-item a { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 10px; color: rgba(255,255,255,0.8); text-decoration: none; font-size: 0.85rem; font-weight: 500; margin-bottom: 2px; }
        .nav-item a:hover { background: rgba(255,255,255,0.2); color: white; }
        .nav-item a i { font-size: 1.1rem; width: 20px; }
        .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.1); }
        .btn-logout { width: 100%; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: rgba(255,255,255,0.85); border-radius: 8px; padding: 7px; font-size: 0.82rem; cursor: pointer; }
        .main-content { margin-left: var(--sidebar-w); min-height: 100vh; padding: 28px; }
        .card-custom { background: white; border-radius: 16px; box-shadow: 0 2px 16px rgba(0,87,184,0.08); border: none; padding: 24px; margin-bottom: 20px; }
        .genre-rank-card {
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 14px;
            border: 2px solid transparent;
            transition: all 0.2s;
        }
        .genre-rank-card.top { border-color: #FFD700; background: linear-gradient(135deg, #fffbea, #fff8d6); }
        .genre-rank-card:not(.top) { background: #f8faff; border-color: #e8f0ff; }
        .rank-num { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; font-weight: 800; flex-shrink: 0; }
        .rank-1 { background: linear-gradient(135deg, #FFD700, #FFA500); color: white; }
        .rank-2 { background: #C0C0C0; color: white; }
        .rank-3 { background: #CD7F32; color: white; }
        .rank-other { background: #e8f0ff; color: #0057B8; }
        .genre-icon-box { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: white; flex-shrink: 0; }
        .q-item { background: #f8faff; border-radius: 10px; padding: 12px 16px; margin-bottom: 10px; border-left: 3px solid #0057B8; }
        .q-item .q-text { font-size: 0.82rem; color: #888; margin-bottom: 4px; }
        .q-item .a-text { font-size: 0.88rem; font-weight: 600; color: #1a2a4a; }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo"><img src="../assets/logostripa.jpeg" alt="Logo SMPN 3 Pagedongan"></div>
        <div class="brand-text"><strong>RekomendasiBuku</strong><span>SMPN 3 Pagedongan</span></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">Menu Utama</div>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="dashboard.php"><i class="bi bi-grid-fill"></i> Dashboard</a></li>
            <li class="nav-item"><a href="siswa.php"><i class="bi bi-people-fill"></i> Kelola Siswa</a></li>
            <li class="nav-item"><a href="genre_buku.php"><i class="bi bi-book-half"></i> Genre Buku</a></li>
            <li class="nav-item"><a href="rekomendasi.php"><i class="bi bi-stars"></i> Hasil Rekomendasi</a></li>
            <li class="nav-item"><a href="cetak.php" target="_blank"><i class="bi bi-printer-fill"></i> Cetak Laporan</a></li>
        </ul>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><button class="btn-logout"><i class="bi bi-box-arrow-left me-2"></i>Keluar</button></a>
    </div>
</div>

<div class="main-content">
    <div class="mb-3">
        <a href="javascript:void(0);" onclick="if (document.referrer && document.referrer !== window.location.href) { window.location.href = document.referrer; } else { window.history.back(); }" class="btn btn-light" style="border-radius:8px;font-size:0.83rem;"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    </div>

    <!-- Info Siswa -->
    <div class="card-custom">
        <div class="d-flex align-items-center gap-4">
            <div style="width:72px;height:72px;background:linear-gradient(135deg,#0057B8,#003d82);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.8rem;color:white;flex-shrink:0;">
                <i class="bi bi-person-fill"></i>
            </div>
            <div>
                <h4 style="font-size:1.2rem;font-weight:700;color:#1a2a4a;margin-bottom:4px;"><?= $siswa['nama'] ?></h4>
                <div style="font-size:0.83rem;color:#888;">
                    <span class="me-3"><i class="bi bi-card-text me-1"></i>NIS: <strong><?= $siswa['nis'] ?></strong></span>
                    <span class="me-3"><i class="bi bi-mortarboard me-1"></i>Kelas: <strong><?= $siswa['kelas'] ?></strong></span>
                    <span><i class="bi bi-person me-1"></i>Username: <strong><?= $siswa['username'] ?></strong></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Hasil Rekomendasi -->
        <div class="col-md-6">
            <div class="card-custom">
                <h5 style="font-size:0.95rem;font-weight:700;color:#1a2a4a;margin-bottom:16px;"><i class="bi bi-stars me-2 text-warning"></i>Hasil Rekomendasi Naive Bayes</h5>
                <?php if (empty($hasil)): ?>
                    <p class="text-muted text-center py-3">Siswa belum mengisi kuesioner</p>
                <?php else: ?>
                    <?php foreach ($hasil as $h):
                        $rankClass = 'rank-other';
                        if ($h['peringkat'] == 1) $rankClass = 'rank-1';
                        elseif ($h['peringkat'] == 2) $rankClass = 'rank-2';
                        elseif ($h['peringkat'] == 3) $rankClass = 'rank-3';
                    ?>
                    <div class="genre-rank-card <?= $h['peringkat']==1 ? 'top' : '' ?>">
                        <div class="rank-num <?= $rankClass ?>"><?= $h['peringkat'] ?></div>
                        <div class="genre-icon-box" style="background:<?= $h['warna'] ?>">
                            <i class="bi <?= $h['icon'] ?>"></i>
                        </div>
                        <div style="flex:1;">
                            <div style="font-size:0.85rem;font-weight:700;color:#1a2a4a;"><?= $h['nama_genre'] ?></div>
                            <div style="background:#e8f0ff;border-radius:4px;height:5px;margin-top:6px;">
                                <div style="width:<?= round($h['skor_probabilitas']*100*3) ?>%;max-width:100%;background:<?= $h['warna'] ?>;border-radius:4px;height:5px;"></div>
                            </div>
                        </div>
                        <div style="font-size:0.8rem;font-weight:700;color:<?= $h['warna'] ?>;"><?= round($h['skor_probabilitas']*100,1) ?>%</div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Jawaban Kuesioner -->
        <div class="col-md-6">
            <div class="card-custom">
                <h5 style="font-size:0.95rem;font-weight:700;color:#1a2a4a;margin-bottom:16px;"><i class="bi bi-list-check me-2 text-primary"></i>Jawaban Kuesioner</h5>
                <?php
                $no = 1; $has_jawaban = false;
                while ($j = $jawaban->fetch_assoc()):
                    $has_jawaban = true;
                ?>
                <div class="q-item">
                    <div class="q-text">Pertanyaan <?= $no++ ?>: <?= $j['teks_pertanyaan'] ?></div>
                    <div class="a-text"><?= $j['teks_pilihan'] ?></div>
                    <span style="font-size:0.72rem;background:<?= $j['warna'] ?>;color:white;border-radius:4px;padding:2px 7px;display:inline-block;margin-top:4px;"><?= $j['nama_genre'] ?></span>
                </div>
                <?php endwhile; ?>
                <?php if (!$has_jawaban): ?>
                <p class="text-muted text-center py-3">Belum ada jawaban kuesioner</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $db->close(); ?>
