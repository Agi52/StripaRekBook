<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();

// Statistik
$total_siswa = $db->query("SELECT COUNT(*) as c FROM siswa")->fetch_assoc()['c'];
$sudah_isi = $db->query("SELECT COUNT(DISTINCT siswa_id) as c FROM hasil_rekomendasi")->fetch_assoc()['c'];
$belum_isi = $total_siswa - $sudah_isi;

// Genre terpopuler
$genre_pop = $db->query("
    SELECT g.nama_genre, g.icon, g.warna, COUNT(hr.id) as total
    FROM hasil_rekomendasi hr
    JOIN genre g ON hr.genre_id = g.id
    WHERE hr.peringkat = 1
    GROUP BY g.id ORDER BY total DESC LIMIT 6
");

// Siswa terbaru yang isi kuesioner
$siswa_terbaru = $db->query("
    SELECT s.nama, s.kelas, s.nis, g.nama_genre, g.warna, hr.tanggal
    FROM hasil_rekomendasi hr
    JOIN siswa s ON hr.siswa_id = s.id
    JOIN genre g ON hr.genre_id = g.id
    WHERE hr.peringkat = 1
    ORDER BY hr.tanggal DESC LIMIT 8
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SMPN 3 Pagedongan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0057B8;
            --primary-dark: #003d82;
            --sidebar-w: 260px;
        }
        body { font-family: 'Poppins', sans-serif; background: #f0f6ff; margin: 0; }

        /* SIDEBAR */
        .sidebar {
            width: var(--sidebar-w);
            height: 100vh;
            position: fixed;
            top: 0; left: 0;
            background: linear-gradient(180deg, #003d82 0%, #0057B8 100%);
            display: flex;
            flex-direction: column;
            z-index: 100;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
        }
        .sidebar-brand {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex; align-items: center; gap: 12px;
        }
        .brand-logo {
            width: 44px; height: 44px;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; flex-shrink: 0;
            overflow: hidden;
        }
        .brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .brand-text { color: white; }
        .brand-text strong { display: block; font-size: 0.88rem; font-weight: 700; }
        .brand-text span { font-size: 0.72rem; opacity: 0.75; }

        .sidebar-nav { padding: 16px 12px; flex: 1; overflow-y: auto; }
        .nav-section-title {
            color: rgba(255,255,255,0.5);
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 8px 12px 4px;
            margin-top: 8px;
        }
        .nav-item a {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px;
            border-radius: 10px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s;
            margin-bottom: 2px;
        }
        .nav-item a:hover, .nav-item a.active {
            background: rgba(255,255,255,0.15);
            color: white;
        }
        .nav-item a.active { background: rgba(255,255,255,0.2); }
        .nav-item a i { font-size: 1.1rem; width: 20px; }

        .sidebar-footer {
            padding: 16px 12px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .admin-info {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px; margin-bottom: 8px;
        }
        .admin-avatar {
            width: 36px; height: 36px;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem; flex-shrink: 0;
        }
        .admin-info .name { color: white; font-size: 0.82rem; font-weight: 600; }
        .admin-info .role { color: rgba(255,255,255,0.6); font-size: 0.72rem; }
        .btn-logout {
            width: 100%;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: rgba(255,255,255,0.85);
            border-radius: 8px;
            padding: 7px;
            font-size: 0.82rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-logout:hover { background: rgba(220,53,69,0.3); border-color: rgba(220,53,69,0.5); color: white; }

        /* MAIN CONTENT */
        .main-content {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
            padding: 28px;
        }
        .page-header {
            margin-bottom: 24px;
        }
        .page-header h1 {
            font-size: 1.5rem; font-weight: 700;
            color: #1a2a4a; margin-bottom: 4px;
        }
        .page-header p { color: #7a8aaa; font-size: 0.85rem; }

        /* STAT CARDS */
        .stat-card {
            border-radius: 16px;
            padding: 22px;
            color: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card::after {
            content: '';
            position: absolute;
            width: 100px; height: 100px;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            right: -20px; bottom: -20px;
        }
        .stat-card.blue { background: linear-gradient(135deg, #1976d2, #0057B8); }
        .stat-card.green { background: linear-gradient(135deg, #2ecc71, #27ae60); }
        .stat-card.orange { background: linear-gradient(135deg, #fd7e14, #e55a00); }
        .stat-card.purple { background: linear-gradient(135deg, #9b59b6, #7d3c98); }
        .stat-card .stat-icon {
            width: 48px; height: 48px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; margin-bottom: 14px;
        }
        .stat-card .stat-num { font-size: 2.2rem; font-weight: 800; line-height: 1; }
        .stat-card .stat-label { font-size: 0.8rem; opacity: 0.85; margin-top: 4px; }

        /* CARDS */
        .card-custom {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 16px rgba(0,87,184,0.08);
            border: none;
            overflow: hidden;
        }
        .card-header-custom {
            padding: 18px 22px 14px;
            border-bottom: 1px solid #f0f4ff;
            display: flex; align-items: center; justify-content: space-between;
        }
        .card-header-custom h5 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #1a2a4a;
            margin: 0;
        }
        .card-body-custom { padding: 18px 22px; }

        .genre-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            color: white;
        }
        .table th {
            font-size: 0.78rem;
            font-weight: 700;
            color: #7a8aaa;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            border-bottom: 2px solid #f0f4ff;
            padding: 10px 14px;
        }
        .table td {
            font-size: 0.83rem;
            padding: 10px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #f8f9ff;
        }
        .badge-kelas {
            background: #e8f0ff;
            color: #0057B8;
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 0.75rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo"><img src="../assets/logostripa.jpeg" alt="Logo SMPN 3 Pagedongan"></div>
        <div class="brand-text">
            <strong>RekomendasiBuku</strong>
            <span>SMPN 3 Pagedongan</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">Menu Utama</div>
        <ul class="nav flex-column">
            <li class="nav-item"><a href="dashboard.php" class="active"><i class="bi bi-grid-fill"></i> Dashboard</a></li>
            <li class="nav-item"><a href="siswa.php"><i class="bi bi-people-fill"></i> Kelola Siswa</a></li>
            <li class="nav-item"><a href="genre_buku.php"><i class="bi bi-book-half"></i> Genre Buku</a></li>
            <li class="nav-item"><a href="rekomendasi.php"><i class="bi bi-stars"></i> Hasil Rekomendasi</a></li>
            <li class="nav-item"><a href="cetak.php" target="_blank"><i class="bi bi-printer-fill"></i> Cetak Laporan</a></li>
        </ul>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar"><i class="bi bi-shield-lock-fill"></i></div>
            <div>
                <div class="name"><?= $_SESSION['admin_nama'] ?></div>
                <div class="role">Administrator</div>
            </div>
        </div>
        <a href="../logout.php"><button class="btn-logout"><i class="bi bi-box-arrow-left me-2"></i>Keluar</button></a>
    </div>
</div>

<!-- MAIN -->
<div class="main-content">
    <div class="page-header">
        <h1>Dashboard Admin</h1>
        <p>Selamat datang kembali, <?= $_SESSION['admin_nama'] ?>! Pantau perkembangan pengisian kuesioner siswa.</p>
    </div>

    <!-- STAT CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="stat-card blue">
                <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                <div class="stat-num"><?= $total_siswa ?></div>
                <div class="stat-label">Total Siswa</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card green">
                <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
                <div class="stat-num"><?= $sudah_isi ?></div>
                <div class="stat-label">Sudah Isi Kuesioner</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card orange">
                <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-num"><?= $belum_isi ?></div>
                <div class="stat-label">Belum Isi Kuesioner</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card purple">
                <div class="stat-icon"><i class="bi bi-book-fill"></i></div>
                <div class="stat-num">6</div>
                <div class="stat-label">Genre Buku Tersedia</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Genre Terpopuler -->
        <div class="col-md-5">
            <div class="card-custom">
                <div class="card-header-custom">
                    <h5><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Genre Terpopuler</h5>
                </div>
                <div class="card-body-custom">
                    <?php
                    $colors = ['#0057B8','#6f42c1','#fd7e14','#dc3545','#20c997','#ffc107'];
                    $ci = 0;
                    $max_total = 1;
                    $genre_data = [];
                    while ($row = $genre_pop->fetch_assoc()) { $genre_data[] = $row; if ($row['total'] > $max_total) $max_total = $row['total']; }
                    if (empty($genre_data)) echo '<p class="text-muted text-center py-3">Belum ada data rekomendasi</p>';
                    foreach ($genre_data as $g):
                        $pct = round(($g['total'] / $max_total) * 100);
                    ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span style="font-size:0.8rem;font-weight:600;color:#333"><?= $g['nama_genre'] ?></span>
                            <span style="font-size:0.78rem;color:#888"><?= $g['total'] ?> siswa</span>
                        </div>
                        <div style="background:#f0f4ff;border-radius:6px;height:8px;">
                            <div style="width:<?= $pct ?>%;background:<?= $colors[$ci % 6] ?>;border-radius:6px;height:8px;transition:width 1s;"></div>
                        </div>
                    </div>
                    <?php $ci++; endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Siswa Terbaru -->
        <div class="col-md-7">
            <div class="card-custom">
                <div class="card-header-custom">
                    <h5><i class="bi bi-clock-history me-2 text-primary"></i>Aktivitas Terbaru</h5>
                    <a href="rekomendasi.php" class="btn btn-sm" style="background:#e8f0ff;color:#0057B8;font-size:0.78rem;border-radius:8px;">Lihat Semua</a>
                </div>
                <div class="card-body-custom p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                                <th>Rekomendasi</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $found = false;
                        while ($row = $siswa_terbaru->fetch_assoc()):
                            $found = true;
                        ?>
                        <tr>
                            <td><strong><?= $row['nama'] ?></strong><br><span style="font-size:0.73rem;color:#aaa"><?= $row['nis'] ?></span></td>
                            <td><span class="badge-kelas"><?= $row['kelas'] ?></span></td>
                            <td><span class="genre-badge" style="background:<?= $row['warna'] ?>"><?= $row['nama_genre'] ?></span></td>
                            <td style="font-size:0.78rem;color:#aaa"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if (!$found): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data rekomendasi</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $db->close(); ?>
