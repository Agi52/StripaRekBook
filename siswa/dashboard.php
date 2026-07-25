<?php
require_once '../includes/config.php';
requireSiswa();
require_once '../includes/naive_bayes.php';

$siswa_id = $_SESSION['siswa_id'];
$sudah_isi = sudahIsiKuesioner($siswa_id);
$hasil = $sudah_isi ? getHasilRekomendasi($siswa_id) : [];
$rekomendasi_utama = !empty($hasil) ? $hasil[0] : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - RekomendasiBuku</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #0057B8; --primary-dark: #003d82; }
        body { font-family: 'Poppins', sans-serif; background: #f0f6ff; margin: 0; }

        /* TOPBAR */
        .topbar {
            background: linear-gradient(135deg, #003d82, #0057B8);
            padding: 0 28px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
            box-shadow: 0 2px 20px rgba(0,0,0,0.15);
        }
        .topbar-brand { display: flex; align-items: center; gap: 10px; }
        .topbar-logo { width: 36px; height: 36px; background: linear-gradient(135deg, #FFD700, #FFA500); border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .topbar-logo img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .topbar-brand span { color: white; font-size: 0.88rem; font-weight: 700; }
        .topbar-user { display: flex; align-items: center; gap: 10px; }
        .topbar-user .user-name { color: rgba(255,255,255,0.9); font-size: 0.83rem; }
        .btn-topbar-logout { background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.25); color: white; border-radius: 8px; padding: 5px 14px; font-size: 0.78rem; text-decoration: none; transition: all 0.2s; }
        .btn-topbar-logout:hover { background: rgba(220,53,69,0.3); color: white; }

        .main { max-width: 900px; margin: 0 auto; padding: 28px 20px; }

        /* WELCOME BANNER */
        .welcome-banner {
            background: linear-gradient(135deg, #0057B8, #003d82);
            border-radius: 20px;
            padding: 28px 32px;
            color: white;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }
        .welcome-banner::before {
            content: '📚';
            position: absolute;
            right: 24px; top: 50%;
            transform: translateY(-50%);
            font-size: 5rem;
            opacity: 0.15;
        }
        .welcome-banner h2 { font-size: 1.4rem; font-weight: 800; margin-bottom: 6px; }
        .welcome-banner p { font-size: 0.85rem; opacity: 0.85; margin: 0; }
        .badge-kelas-white { background: rgba(255,255,255,0.2); border-radius: 20px; padding: 3px 12px; font-size: 0.75rem; font-weight: 600; display: inline-block; margin-bottom: 10px; }

        /* RESULT CARD */
        .result-main {
            border-radius: 20px;
            padding: 28px;
            margin-bottom: 20px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0,0,0,0.15);
        }
        .result-main .genre-icon-big {
            width: 80px; height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem;
            margin-bottom: 16px;
        }
        .result-main h3 { font-size: 1.5rem; font-weight: 800; margin-bottom: 8px; }
        .result-main .result-desc { font-size: 0.85rem; opacity: 0.9; margin-bottom: 16px; }
        .result-main .contoh-buku { background: rgba(255,255,255,0.15); border-radius: 10px; padding: 10px 14px; font-size: 0.8rem; }
        .result-main .contoh-buku strong { display: block; font-size: 0.72rem; opacity: 0.8; margin-bottom: 4px; }

        .card-white { background: white; border-radius: 16px; box-shadow: 0 2px 16px rgba(0,87,184,0.08); padding: 20px; margin-bottom: 20px; }
        .card-white h5 { font-size: 0.95rem; font-weight: 700; color: #1a2a4a; margin-bottom: 14px; }

        /* OTHER GENRES */
        .genre-item { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f0f4ff; }
        .genre-item:last-child { border-bottom: none; }
        .genre-mini-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; color: white; flex-shrink: 0; }
        .genre-item .name { flex: 1; font-size: 0.85rem; font-weight: 600; color: #333; }
        .genre-item .rank { font-size: 0.75rem; color: #aaa; }

        /* CTA */
        .cta-kuesioner {
            background: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 2px 16px rgba(0,87,184,0.08);
            margin-bottom: 20px;
        }
        .cta-kuesioner .cta-icon { font-size: 4rem; margin-bottom: 16px; display: block; }
        .cta-kuesioner h3 { font-size: 1.3rem; font-weight: 700; color: #1a2a4a; margin-bottom: 8px; }
        .cta-kuesioner p { color: #888; font-size: 0.85rem; margin-bottom: 24px; }
        .btn-start {
            background: linear-gradient(135deg, #0057B8, #003d82);
            color: white; border: none; border-radius: 14px;
            padding: 14px 36px; font-size: 1rem; font-weight: 700;
            box-shadow: 0 4px 20px rgba(0,87,184,0.3);
            transition: all 0.3s; text-decoration: none; display: inline-block;
        }
        .btn-start:hover { transform: translateY(-3px); box-shadow: 0 8px 28px rgba(0,87,184,0.4); color: white; }

        .prob-bar { height: 6px; background: #f0f4ff; border-radius: 4px; margin-top: 4px; }
        .prob-fill { height: 6px; border-radius: 4px; }
    </style>
</head>
<body>
<!-- TOPBAR -->
<div class="topbar">
    <div class="topbar-brand">
        <div class="topbar-logo"><img src="../assets/logostripa.jpeg" alt="Logo SMPN 3 Pagedongan"></div>
        <span>RekomendasiBuku SMPN 3 Pagedongan</span>
    </div>
    <div class="topbar-user">
        <span class="user-name"><i class="bi bi-person-fill me-1"></i><?= $_SESSION['siswa_nama'] ?></span>
        <a href="../logout.php" class="btn-topbar-logout"><i class="bi bi-box-arrow-left me-1"></i>Keluar</a>
    </div>
</div>

<div class="main">
    <!-- Welcome -->
    <div class="welcome-banner">
        <div class="badge-kelas-white"><i class="bi bi-mortarboard me-1"></i>Kelas <?= $_SESSION['siswa_kelas'] ?></div>
        <h2>Halo, <?= explode(' ', $_SESSION['siswa_nama'])[0] ?>! 👋</h2>
        <p>Selamat datang di Sistem Rekomendasi Genre Buku SMPN 3 Pagedongan.<br>Temukan jenis buku yang paling sesuai dengan minat bacamu!</p>
    </div>

    <?php if ($sudah_isi && $rekomendasi_utama): ?>
    <!-- HASIL REKOMENDASI -->
    <div class="result-main" style="background: linear-gradient(135deg, <?= $rekomendasi_utama['warna'] ?>, <?= $rekomendasi_utama['warna'] ?>dd);">
        <div class="genre-icon-big"><i class="bi <?= $rekomendasi_utama['icon'] ?>"></i></div>
        <div style="font-size:0.78rem;opacity:0.75;margin-bottom:6px;">✨ REKOMENDASI TERBAIK UNTUKMU</div>
        <h3><?= $rekomendasi_utama['nama_genre'] ?></h3>
        <p class="result-desc"><?= $rekomendasi_utama['deskripsi'] ?></p>
        <div class="contoh-buku">
            <strong>📖 Contoh Buku:</strong>
            <?= $rekomendasi_utama['contoh_buku'] ?>
        </div>
        <div style="position:absolute;right:24px;top:24px;font-size:0.8rem;background:rgba(255,255,255,0.2);border-radius:20px;padding:4px 14px;">
            Probabilitas: <strong><?= round($rekomendasi_utama['skor_probabilitas']*100, 1) ?>%</strong>
        </div>
    </div>

    <!-- SEMUA HASIL -->
    <div class="card-white">
        <h5><i class="bi bi-list-ol me-2 text-primary"></i>Seluruh Peringkat Genre Buku</h5>
        <?php foreach ($hasil as $h): ?>
        <div class="genre-item">
            <div style="width:28px;height:28px;border-radius:50%;background:<?= $h['peringkat']==1?'linear-gradient(135deg,#FFD700,#FFA500)':($h['peringkat']==2?'#C0C0C0':($h['peringkat']==3?'#CD7F32':'#e8f0ff')) ?>;display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:800;color:<?= $h['peringkat']<=3?'white':'#0057B8' ?>;flex-shrink:0;">
                <?= $h['peringkat'] ?>
            </div>
            <div class="genre-mini-icon" style="background:<?= $h['warna'] ?>"><i class="bi <?= $h['icon'] ?>"></i></div>
            <div style="flex:1;">
                <div class="name"><?= $h['nama_genre'] ?></div>
                <div class="prob-bar"><div class="prob-fill" style="width:<?= min(round($h['skor_probabilitas']*100*3),100) ?>%;background:<?= $h['warna'] ?>;"></div></div>
            </div>
            <div style="font-size:0.8rem;font-weight:700;color:<?= $h['warna'] ?>;"><?= round($h['skor_probabilitas']*100, 1) ?>%</div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="text-center">
        <a href="kuesioner.php" class="btn btn-outline-primary" style="border-radius:12px;font-size:0.85rem;">
            <i class="bi bi-arrow-repeat me-1"></i>Isi Ulang Kuesioner
        </a>
        <p class="text-muted mt-2" style="font-size:0.75rem;">Kamu dapat mengisi ulang kuesioner untuk mendapatkan rekomendasi terbaru</p>
    </div>

    <?php else: ?>
    <!-- BELUM ISI -->
    <div class="cta-kuesioner">
        <span class="cta-icon">📝</span>
        <h3>Belum Ada Rekomendasi</h3>
        <p>Isi kuesioner minat baca 10 pertanyaan untuk mendapatkan<br>rekomendasi genre buku yang paling sesuai untukmu!</p>
        <a href="kuesioner.php" class="btn-start">
            <i class="bi bi-pencil-square me-2"></i>Mulai Isi Kuesioner
        </a>
        <div class="mt-3" style="display:flex;justify-content:center;gap:20px;flex-wrap:wrap;">
            <span style="font-size:0.78rem;color:#aaa;"><i class="bi bi-clock me-1"></i>~5 menit</span>
            <span style="font-size:0.78rem;color:#aaa;"><i class="bi bi-question-circle me-1"></i>10 pertanyaan</span>
            <span style="font-size:0.78rem;color:#aaa;"><i class="bi bi-cpu me-1"></i>Metode Naive Bayes</span>
        </div>
    </div>

    <!-- Genre tersedia -->
    <div class="card-white">
        <h5><i class="bi bi-book me-2 text-primary"></i>Genre Buku yang Tersedia</h5>
        <div class="row g-2">
            <?php
            $db2 = getDB();
            $genres = $db2->query("SELECT * FROM genre ORDER BY id");
            while ($g = $genres->fetch_assoc()):
            ?>
            <div class="col-md-4 col-6">
                <div style="background:#f8faff;border:2px solid #e8f0ff;border-radius:12px;padding:14px;text-align:center;transition:all 0.2s;">
                    <div style="width:44px;height:44px;background:<?= $g['warna'] ?>;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:white;margin:0 auto 8px;">
                        <i class="bi <?= $g['icon'] ?>"></i>
                    </div>
                    <div style="font-size:0.78rem;font-weight:700;color:#333;line-height:1.3;"><?= $g['nama_genre'] ?></div>
                </div>
            </div>
            <?php endwhile; $db2->close(); ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
