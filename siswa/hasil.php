<?php
require_once '../includes/config.php';
requireSiswa();
require_once '../includes/naive_bayes.php';

$siswa_id = $_SESSION['siswa_id'];

if (!sudahIsiKuesioner($siswa_id)) {
    redirect('kuesioner.php');
}

$hasil = getHasilRekomendasi($siswa_id);
if (empty($hasil)) redirect('dashboard.php');

$rekomendasi_utama = $hasil[0];

$db = getDB();
// Ambil jawaban untuk breakdown
$jawaban = $db->query("
    SELECT g.id, g.nama_genre, g.warna, g.icon, COUNT(*) as jumlah
    FROM jawaban_siswa js
    JOIN genre g ON js.genre_id = g.id
    WHERE js.siswa_id = $siswa_id
    GROUP BY g.id ORDER BY jumlah DESC
");
$breakdown = [];
while ($r = $jawaban->fetch_assoc()) $breakdown[] = $r;
$db->close();

$genre_icons_label = [
    1 => ['emoji' => '🏔️', 'tip' => 'Cocok buat kamu yang suka tantangan & aksi seru!'],
    2 => ['emoji' => '✨', 'tip' => 'Untuk jiwa yang suka dunia penuh keajaiban!'],
    3 => ['emoji' => '🎨', 'tip' => 'Visual storytelling yang menghibur & kreatif!'],
    4 => ['emoji' => '🔍', 'tip' => 'Asah otakmu dengan misteri yang mendebarkan!'],
    5 => ['emoji' => '💙', 'tip' => 'Cerita yang relate dengan kehidupan remajamu!'],
    6 => ['emoji' => '🚀', 'tip' => 'Tingkatkan dirimu dengan ilmu dan inspirasi!'],
];
$tips = $genre_icons_label[$rekomendasi_utama['genre_id']] ?? ['emoji' => '📚', 'tip' => 'Selamat membaca!'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Rekomendasi - <?= $_SESSION['siswa_nama'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0057B8;
            --primary-dark: #003d82;
            --main-color: <?= $rekomendasi_utama['warna'] ?>;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f6ff;
            min-height: 100vh;
        }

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
        .topbar-right a { color: rgba(255,255,255,0.85); text-decoration: none; font-size: 0.83rem; }

        /* HERO RESULT */
        .hero-result {
            background: linear-gradient(145deg, var(--main-color), #1a1a2e);
            padding: 50px 20px 120px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .hero-result::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .hero-result::after {
            content: '';
            position: absolute;
            bottom: -2px; left: 0; right: 0;
            height: 80px;
            background: #f0f6ff;
            border-radius: 50% 50% 0 0 / 100% 100% 0 0;
        }
        .hero-congrats {
            display: inline-block;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 20px;
            padding: 6px 18px;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 18px;
        }
        .hero-result h1 {
            font-size: 1rem;
            font-weight: 500;
            opacity: 0.85;
            margin-bottom: 10px;
        }
        .hero-genre-name {
            font-size: clamp(1.6rem, 5vw, 2.4rem);
            font-weight: 900;
            line-height: 1.1;
            margin-bottom: 12px;
            text-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        .hero-emoji {
            font-size: 5rem;
            display: block;
            margin-bottom: 12px;
            filter: drop-shadow(0 8px 16px rgba(0,0,0,0.2));
            animation: floatEmoji 3s ease-in-out infinite;
        }
        @keyframes floatEmoji {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-12px); }
        }
        .hero-tip {
            font-size: 0.88rem;
            opacity: 0.85;
            margin-bottom: 20px;
        }
        .hero-prob-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.2);
            border: 1.5px solid rgba(255,255,255,0.35);
            border-radius: 12px;
            padding: 8px 20px;
            font-size: 0.85rem;
            font-weight: 700;
            position: relative; z-index: 1;
        }

        /* CONTENT */
        .content-area {
            max-width: 820px;
            margin: -60px auto 0;
            padding: 0 20px 40px;
            position: relative;
            z-index: 5;
        }

        /* CARD */
        .card-custom {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0,87,184,0.10);
            padding: 24px;
            margin-bottom: 20px;
        }
        .card-custom h5 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #1a2a4a;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* DESKRIPSI GENRE */
        .genre-desc-box {
            background: linear-gradient(135deg, #f0f6ff, #e8f0ff);
            border: 2px solid #d0e4ff;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 16px;
            display: flex;
            gap: 16px;
            align-items: flex-start;
        }
        .genre-icon-big {
            width: 60px; height: 60px;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.6rem;
            color: white;
            flex-shrink: 0;
        }
        .genre-desc-text h4 { font-size: 1rem; font-weight: 700; color: #1a2a4a; margin-bottom: 6px; }
        .genre-desc-text p { font-size: 0.83rem; color: #555; line-height: 1.6; margin: 0; }

        .contoh-buku-section {
            background: white;
            border: 2px solid #e8f0ff;
            border-radius: 12px;
            padding: 14px 18px;
        }
        .contoh-buku-section .label {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }
        .book-chip {
            display: inline-block;
            background: #f0f6ff;
            border: 1px solid #d0e4ff;
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #0057B8;
            margin: 3px 4px 3px 0;
        }

        /* PERINGKAT */
        .rank-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #f0f4ff;
        }
        .rank-row:last-child { border-bottom: none; }
        .rank-num-badge {
            width: 32px; height: 32px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.78rem; font-weight: 800; flex-shrink: 0;
        }
        .rn-1 { background: linear-gradient(135deg, #FFD700, #FFA500); color: white; }
        .rn-2 { background: linear-gradient(135deg, #C0C0C0, #A0A0A0); color: white; }
        .rn-3 { background: linear-gradient(135deg, #CD7F32, #8B5A2B); color: white; }
        .rn-other { background: #e8f0ff; color: #0057B8; }
        .rank-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; color: white; flex-shrink: 0;
        }
        .rank-label { flex: 1; }
        .rank-label .name { font-size: 0.85rem; font-weight: 700; color: #1a2a4a; }
        .rank-label .pct { font-size: 0.72rem; color: #aaa; margin-top: 2px; }
        .prob-track { height: 6px; background: #f0f4ff; border-radius: 4px; margin-top: 5px; }
        .prob-fill { height: 6px; border-radius: 4px; transition: width 1.2s ease; }

        /* BREAKDOWN JAWABAN */
        .breakdown-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }
        .breakdown-label { width: 180px; font-size: 0.78rem; color: #555; font-weight: 600; flex-shrink: 0; }
        .breakdown-bar { flex: 1; height: 10px; background: #f0f4ff; border-radius: 5px; }
        .breakdown-fill { height: 10px; border-radius: 5px; }
        .breakdown-count { width: 32px; text-align: right; font-size: 0.78rem; font-weight: 700; color: #0057B8; }

        /* NAIVE BAYES EXPLANATION */
        .nb-step {
            background: #f8faff;
            border: 1.5px solid #e0e8f5;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 10px;
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }
        .nb-step-num {
            width: 28px; height: 28px;
            background: linear-gradient(135deg, #0057B8, #003d82);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.75rem; font-weight: 800; color: white;
            flex-shrink: 0; margin-top: 1px;
        }
        .nb-step-content h6 { font-size: 0.83rem; font-weight: 700; color: #1a2a4a; margin-bottom: 4px; }
        .nb-step-content p { font-size: 0.78rem; color: #666; margin: 0; line-height: 1.5; }
        .formula-box {
            background: #1a2a4a;
            color: #7dd8ff;
            border-radius: 8px;
            padding: 10px 14px;
            font-family: 'Courier New', monospace;
            font-size: 0.78rem;
            margin-top: 8px;
            line-height: 1.6;
        }

        /* ACTION BUTTONS */
        .action-btns {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn-action {
            flex: 1;
            min-width: 160px;
            border-radius: 14px;
            padding: 14px;
            font-size: 0.88rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.25s;
        }
        .btn-action-primary {
            background: linear-gradient(135deg, #0057B8, #003d82);
            color: white;
            box-shadow: 0 4px 16px rgba(0,87,184,0.3);
        }
        .btn-action-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,87,184,0.4); color: white; }
        .btn-action-outline {
            background: white;
            border: 2px solid #d0e4ff;
            color: #0057B8;
        }
        .btn-action-outline:hover { background: #f0f6ff; border-color: #0057B8; color: #0057B8; }
        .btn-action-print {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            box-shadow: 0 4px 16px rgba(46,204,113,0.3);
        }
        .btn-action-print:hover { transform: translateY(-2px); color: white; }

        @media (max-width: 600px) {
            .hero-genre-name { font-size: 1.5rem; }
            .genre-desc-box { flex-direction: column; }
            .breakdown-label { width: 120px; }
        }
    </style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
    <div class="topbar-brand">
        <div class="topbar-logo"><img src="../assets/logostripa.jpeg" alt="Logo SMPN 3 Pagedongan"></div>
        <span>RekomendasiBuku SMPN 3 Pagedongan</span>
    </div>
    <div class="topbar-right">
        <a href="dashboard.php"><i class="bi bi-house-fill me-1"></i>Dashboard</a>
    </div>
</div>

<!-- HERO -->
<div class="hero-result">
    <div class="hero-congrats">🎉 Rekomendasi Tersedia!</div>
    <span class="hero-emoji"><?= $tips['emoji'] ?></span>
    <h1>Genre buku terbaik untukmu adalah...</h1>
    <div class="hero-genre-name"><?= $rekomendasi_utama['nama_genre'] ?></div>
    <p class="hero-tip"><?= $tips['tip'] ?></p>
    <div class="hero-prob-badge">
        <i class="bi bi-cpu"></i>
        Probabilitas Naive Bayes: <strong><?= round($rekomendasi_utama['skor_probabilitas']*100, 1) ?>%</strong>
    </div>
</div>

<!-- CONTENT -->
<div class="content-area">

    <!-- DESKRIPSI REKOMENDASI UTAMA -->
    <div class="card-custom">
        <h5><i class="bi bi-star-fill text-warning"></i> Detail Rekomendasi Utama</h5>
        <div class="genre-desc-box">
            <div class="genre-icon-big" style="background: <?= $rekomendasi_utama['warna'] ?>;">
                <i class="bi <?= $rekomendasi_utama['icon'] ?>"></i>
            </div>
            <div class="genre-desc-text">
                <h4><?= $rekomendasi_utama['nama_genre'] ?></h4>
                <p><?= $rekomendasi_utama['deskripsi'] ?></p>
            </div>
        </div>
        <div class="contoh-buku-section">
            <div class="label"><i class="bi bi-book me-1"></i>Contoh Buku yang Direkomendasikan</div>
            <?php
            $buku_list = explode(',', $rekomendasi_utama['contoh_buku']);
            foreach ($buku_list as $buku):
                $buku = trim($buku);
                if ($buku):
            ?>
            <span class="book-chip">📖 <?= $buku ?></span>
            <?php endif; endforeach; ?>
        </div>
    </div>

    <!-- PERINGKAT SEMUA GENRE -->
    <div class="card-custom">
        <h5><i class="bi bi-list-ol" style="color:#0057B8"></i> Peringkat Seluruh Genre (Metode Naive Bayes)</h5>
        <?php
        $max_prob = !empty($hasil) ? $hasil[0]['skor_probabilitas'] : 1;
        foreach ($hasil as $h):
            $rn_class = 'rn-other';
            if ($h['peringkat'] == 1) $rn_class = 'rn-1';
            elseif ($h['peringkat'] == 2) $rn_class = 'rn-2';
            elseif ($h['peringkat'] == 3) $rn_class = 'rn-3';
            $bar_width = $max_prob > 0 ? round(($h['skor_probabilitas'] / $max_prob) * 100) : 0;
            $pct_display = round($h['skor_probabilitas'] * 100, 2);
        ?>
        <div class="rank-row">
            <div class="rank-num-badge <?= $rn_class ?>"><?= $h['peringkat'] ?></div>
            <div class="rank-icon" style="background:<?= $h['warna'] ?>">
                <i class="bi <?= $h['icon'] ?>"></i>
            </div>
            <div class="rank-label">
                <div class="name"><?= $h['nama_genre'] ?></div>
                <div class="prob-track">
                    <div class="prob-fill" style="width:<?= $bar_width ?>%;background:<?= $h['warna'] ?>;" data-width="<?= $bar_width ?>"></div>
                </div>
                <div class="pct"><?= $pct_display ?>% probabilitas</div>
            </div>
            <?php if ($h['peringkat'] == 1): ?>
            <span style="font-size:0.7rem;background:linear-gradient(135deg,#FFD700,#FFA500);color:white;border-radius:6px;padding:3px 8px;font-weight:700;flex-shrink:0;">TERBAIK</span>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- BREAKDOWN JAWABAN -->
    <div class="card-custom">
        <h5><i class="bi bi-bar-chart-fill" style="color:#0057B8"></i> Analisis Pilihan Jawabanmu</h5>
        <p style="font-size:0.78rem;color:#888;margin-bottom:16px;">Dari 10 pertanyaan kuesioner, distribusi jawaban kamu berdasarkan genre:</p>
        <?php
        $total_jawaban = 10;
        foreach ($breakdown as $b):
            $bar = round(($b['jumlah'] / $total_jawaban) * 100);
        ?>
        <div class="breakdown-row">
            <div class="breakdown-label"><?= $b['nama_genre'] ?></div>
            <div class="breakdown-bar">
                <div class="breakdown-fill" style="width:<?= $bar ?>%;background:<?= $b['warna'] ?>;"></div>
            </div>
            <div class="breakdown-count"><?= $b['jumlah'] ?>x</div>
        </div>
        <?php endforeach; ?>
        <p style="font-size:0.73rem;color:#aaa;margin-top:12px;"><i class="bi bi-info-circle me-1"></i>Semakin banyak jawaban mengarah ke satu genre, semakin tinggi probabilitasnya.</p>
    </div>

    <!-- PENJELASAN NAIVE BAYES -->
    <div class="card-custom">
        <h5><i class="bi bi-cpu" style="color:#0057B8"></i> Cara Kerja Metode Naive Bayes</h5>
        <p style="font-size:0.78rem;color:#888;margin-bottom:16px;">Sistem ini menggunakan algoritma <strong>Naive Bayes Classifier</strong> untuk menghitung probabilitas setiap genre berdasarkan jawabanmu.</p>

        <div class="nb-step">
            <div class="nb-step-num">1</div>
            <div class="nb-step-content">
                <h6>Prior Probability P(Genre)</h6>
                <p>Sistem menghitung probabilitas awal setiap genre berdasarkan frekuensi kemunculannya dalam jawaban kuesioner kamu, dengan <em>Laplace Smoothing</em> untuk menghindari nilai nol.</p>
                <div class="formula-box">P(Cᵢ) = (frekuensi_genre_i + 1) / (total_jawaban + total_genre)</div>
            </div>
        </div>

        <div class="nb-step">
            <div class="nb-step-num">2</div>
            <div class="nb-step-content">
                <h6>Log-Posterior Probability</h6>
                <p>Untuk menghindari <em>underflow</em> saat mengkalikan banyak probabilitas kecil, sistem menggunakan logaritma natural. Setiap jawaban memberikan kontribusi probabilitas.</p>
                <div class="formula-box">log P(Genre|X) ∝ log P(Genre) + Σ log P(xᵢ|Genre)</div>
            </div>
        </div>

        <div class="nb-step">
            <div class="nb-step-num">3</div>
            <div class="nb-step-content">
                <h6>Normalisasi Softmax</h6>
                <p>Nilai log-posterior dikonversi ke probabilitas relatif menggunakan fungsi softmax agar total probabilitas semua genre = 100%.</p>
                <div class="formula-box">P_final(Cᵢ) = exp(log_posterior_i) / Σ exp(log_posterior_j)</div>
            </div>
        </div>

        <div class="nb-step">
            <div class="nb-step-num">4</div>
            <div class="nb-step-content">
                <h6>Ranking & Rekomendasi</h6>
                <p>Genre dengan probabilitas tertinggi menjadi rekomendasi utama. Semua genre diurutkan dari yang paling sesuai hingga kurang sesuai dengan minat bacamu.</p>
            </div>
        </div>
    </div>

    <!-- ACTION BUTTONS -->
    <div class="card-custom">
        <h5><i class="bi bi-arrow-right-circle" style="color:#0057B8"></i> Langkah Selanjutnya</h5>
        <div class="action-btns">
            <a href="cetak_hasil.php" target="_blank" class="btn-action btn-action-print">
                <i class="bi bi-printer-fill"></i> Cetak / Simpan Hasil
            </a>
            <a href="kuesioner.php" class="btn-action btn-action-outline">
                <i class="bi bi-arrow-repeat"></i> Isi Ulang Kuesioner
            </a>
            <a href="dashboard.php" class="btn-action btn-action-primary">
                <i class="bi bi-house-fill"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Animate progress bars on load
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.prob-fill').forEach(function (el) {
            el.style.width = '0%';
            setTimeout(function () {
                el.style.width = el.getAttribute('data-width') + '%';
            }, 200);
        });
    });
</script>
</body>
</html>
