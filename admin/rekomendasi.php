<?php
require_once '../includes/config.php';
requireAdmin();
$db = getDB();

$kelas_filter = isset($_GET['kelas']) ? sanitize($_GET['kelas']) : '';
$genre_filter = isset($_GET['genre']) ? (int)$_GET['genre'] : 0;

$where = "WHERE hr.peringkat = 1";
if ($kelas_filter) $where .= " AND s.kelas = '$kelas_filter'";
if ($genre_filter) $where .= " AND hr.genre_id = $genre_filter";

$data = $db->query("
    SELECT s.id, s.nis, s.nama, s.kelas, g.nama_genre, g.warna, g.icon,
           hr.skor_probabilitas, hr.tanggal
    FROM hasil_rekomendasi hr
    JOIN siswa s ON hr.siswa_id = s.id
    JOIN genre g ON hr.genre_id = g.id
    $where
    ORDER BY s.kelas, s.nama
");

$genres = $db->query("SELECT * FROM genre ORDER BY id");
$kelas_list = $db->query("SELECT DISTINCT kelas FROM siswa ORDER BY kelas");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Rekomendasi - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #0057B8; --sidebar-w: 260px; }
        body { font-family: 'Poppins', sans-serif; background: #f0f6ff; margin: 0; }
        .sidebar { width: var(--sidebar-w); height: 100vh; position: fixed; top: 0; left: 0; background: linear-gradient(180deg, #003d82, #0057B8); display: flex; flex-direction: column; z-index: 100; box-shadow: 4px 0 20px rgba(0,0,0,0.15); }
        .sidebar-brand { padding: 24px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; gap: 12px; }
        .brand-logo { width: 44px; height: 44px; background: linear-gradient(135deg, #FFD700, #FFA500); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; overflow: hidden; }
        .brand-logo img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .brand-text strong { color: white; display: block; font-size: 0.88rem; font-weight: 700; }
        .brand-text span { color: rgba(255,255,255,0.7); font-size: 0.72rem; }
        .sidebar-nav { padding: 16px 12px; flex: 1; }
        .nav-section-title { color: rgba(255,255,255,0.5); font-size: 0.68rem; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase; padding: 8px 12px 4px; }
        .nav-item a { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 10px; color: rgba(255,255,255,0.8); text-decoration: none; font-size: 0.85rem; font-weight: 500; transition: all 0.2s; margin-bottom: 2px; }
        .nav-item a:hover, .nav-item a.active { background: rgba(255,255,255,0.2); color: white; }
        .nav-item a i { font-size: 1.1rem; width: 20px; }
        .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.1); }
        .admin-info { display: flex; align-items: center; gap: 10px; padding: 10px 12px; background: rgba(255,255,255,0.1); border-radius: 10px; margin-bottom: 8px; }
        .admin-avatar { width: 36px; height: 36px; background: linear-gradient(135deg, #FFD700, #FFA500); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1rem; }
        .admin-info .name { color: white; font-size: 0.82rem; font-weight: 600; }
        .admin-info .role { color: rgba(255,255,255,0.6); font-size: 0.72rem; }
        .btn-logout { width: 100%; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: rgba(255,255,255,0.85); border-radius: 8px; padding: 7px; font-size: 0.82rem; cursor: pointer; transition: all 0.2s; }
        .btn-logout:hover { background: rgba(220,53,69,0.3); color: white; }
        .main-content { margin-left: var(--sidebar-w); min-height: 100vh; padding: 28px; }
        .page-header { margin-bottom: 24px; }
        .page-header h1 { font-size: 1.5rem; font-weight: 700; color: #1a2a4a; margin-bottom: 4px; }
        .page-header p { color: #7a8aaa; font-size: 0.85rem; }
        .card-custom { background: white; border-radius: 16px; box-shadow: 0 2px 16px rgba(0,87,184,0.08); border: none; }
        .table th { font-size: 0.78rem; font-weight: 700; color: #7a8aaa; text-transform: uppercase; border-bottom: 2px solid #f0f4ff; padding: 12px 14px; }
        .table td { font-size: 0.83rem; padding: 10px 14px; vertical-align: middle; border-bottom: 1px solid #f8f9ff; }
        .badge-kelas { background: #e8f0ff; color: #0057B8; border-radius: 6px; padding: 3px 8px; font-size: 0.75rem; font-weight: 600; }
        .genre-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; color: white; }
        .form-control, .form-select { border: 2px solid #e0e8f5; border-radius: 10px; font-size: 0.83rem; padding: 8px 12px; }
        .form-control:focus, .form-select:focus { border-color: #0057B8; box-shadow: 0 0 0 3px rgba(0,87,184,0.1); }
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
            <li class="nav-item"><a href="rekomendasi.php" class="active"><i class="bi bi-stars"></i> Hasil Rekomendasi</a></li>
            <li class="nav-item"><a href="cetak.php" target="_blank"><i class="bi bi-printer-fill"></i> Cetak Laporan</a></li>
        </ul>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar"><i class="bi bi-shield-lock-fill"></i></div>
            <div><div class="name"><?= $_SESSION['admin_nama'] ?></div><div class="role">Administrator</div></div>
        </div>
        <a href="../logout.php"><button class="btn-logout"><i class="bi bi-box-arrow-left me-2"></i>Keluar</button></a>
    </div>
</div>

<div class="main-content">
    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1><i class="bi bi-stars me-2 text-primary"></i>Hasil Rekomendasi Siswa</h1>
            <p>Rekap hasil rekomendasi genre buku seluruh siswa berdasarkan metode Naive Bayes</p>
        </div>
        <a href="cetak.php?kelas=<?= $kelas_filter ?>&genre=<?= $genre_filter ?>" target="_blank"
           class="btn btn-success" style="border-radius:10px;font-size:0.85rem;">
            <i class="bi bi-printer-fill me-1"></i> Cetak Laporan
        </a>
    </div>

    <!-- Filter -->
    <div class="card-custom p-3 mb-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" style="font-size:0.78rem;font-weight:700;color:#555;margin-bottom:4px;">Filter Kelas</label>
                <select name="kelas" class="form-select">
                    <option value="">Semua Kelas</option>
                    <?php while ($k = $kelas_list->fetch_assoc()): ?>
                    <option value="<?= $k['kelas'] ?>" <?= $kelas_filter == $k['kelas'] ? 'selected' : '' ?>><?= $k['kelas'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" style="font-size:0.78rem;font-weight:700;color:#555;margin-bottom:4px;">Filter Genre Rekomendasi</label>
                <select name="genre" class="form-select">
                    <option value="">Semua Genre</option>
                    <?php while ($g = $genres->fetch_assoc()): ?>
                    <option value="<?= $g['id'] ?>" <?= $genre_filter == $g['id'] ? 'selected' : '' ?>><?= $g['nama_genre'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100" style="border-radius:10px;font-size:0.85rem;"><i class="bi bi-funnel-fill me-1"></i>Filter</button>
            </div>
            <div class="col-md-2">
                <a href="rekomendasi.php" class="btn btn-light w-100" style="border-radius:10px;font-size:0.85rem;">Reset</a>
            </div>
        </form>
    </div>

    <div class="card-custom">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Rekomendasi Utama</th>
                    <th>Probabilitas</th>
                    <th>Tanggal</th>
                    <th>Detail</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $no = 1; $found = false;
            while ($row = $data->fetch_assoc()):
                $found = true;
                $pct = round($row['skor_probabilitas'] * 100, 1);
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td style="color:#888;font-size:0.8rem;"><?= $row['nis'] ?></td>
                <td><strong><?= $row['nama'] ?></strong></td>
                <td><span class="badge-kelas"><?= $row['kelas'] ?></span></td>
                <td>
                    <span class="genre-pill" style="background:<?= $row['warna'] ?>">
                        <i class="bi <?= $row['icon'] ?>"></i><?= $row['nama_genre'] ?>
                    </span>
                </td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div style="flex:1;background:#f0f4ff;border-radius:4px;height:6px;width:80px;">
                            <div style="width:<?= min($pct*3,100) ?>%;background:<?= $row['warna'] ?>;border-radius:4px;height:6px;"></div>
                        </div>
                        <span style="font-size:0.78rem;font-weight:600;color:#555;"><?= $pct ?>%</span>
                    </div>
                </td>
                <td style="font-size:0.78rem;color:#aaa;"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                <td><a href="detail_siswa.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" style="border-radius:6px;font-size:0.75rem;"><i class="bi bi-eye me-1"></i>Detail</a></td>
            </tr>
            <?php endwhile; ?>
            <?php if (!$found): ?>
            <tr><td colspan="8" class="text-center text-muted py-5">
                <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:10px;opacity:0.3;"></i>
                Belum ada data rekomendasi
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $db->close(); ?>
