<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();
$message = '';
$messageType = '';

function normalizeExampleBooks($text) {
    $parts = preg_split('/[\r\n,]+/', $text);
    $books = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') {
            $books[] = $part;
        }
    }
    return $books;
}

function serializeExampleBooks($books) {
    return implode(', ', $books);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_genre';

    if ($action === 'update_examples') {
        $genreId = (int)($_POST['genre_id'] ?? 0);
        if ($genreId > 0) {
            $exampleText = trim($_POST['contoh_buku_text'][$genreId] ?? '');
            $books = normalizeExampleBooks($exampleText);
            $serialized = serializeExampleBooks($books);
            $stmt = $db->prepare("UPDATE genre SET contoh_buku = ? WHERE id = ?");
            $stmt->bind_param('si', $serialized, $genreId);

            if ($stmt->execute()) {
                $message = 'Contoh bacaan berhasil diperbarui.';
                $messageType = 'success';
            } else {
                $message = 'Gagal memperbarui contoh bacaan.';
                $messageType = 'danger';
            }
            $stmt->close();
        }
    } else {
        $nama_genre = trim($_POST['nama_genre'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $icon = trim($_POST['icon'] ?? 'bi-book');
        $warna = trim($_POST['warna'] ?? '#0057B8');
        $contoh_buku = trim($_POST['contoh_buku'] ?? '');

        if ($nama_genre === '') {
            $message = 'Nama genre wajib diisi.';
            $messageType = 'danger';
        } else {
            $stmt = $db->prepare("INSERT INTO genre (nama_genre, deskripsi, icon, warna, contoh_buku) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('sssss', $nama_genre, $deskripsi, $icon, $warna, $contoh_buku);

            if ($stmt->execute()) {
                $message = 'Genre berhasil ditambahkan.';
                $messageType = 'success';
            } else {
                $message = 'Gagal menambahkan genre: ' . $stmt->error;
                $messageType = 'danger';
            }
            $stmt->close();
        }
    }
}

$genres = $db->query("SELECT * FROM genre ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Genre Buku - Admin</title>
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
        .nav-item a:hover, .nav-item a.active { background: rgba(255,255,255,0.2); color: white; }
        .nav-item a i { font-size: 1.1rem; width: 20px; }
        .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.1); }
        .btn-logout { width: 100%; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: rgba(255,255,255,0.85); border-radius: 8px; padding: 7px; font-size: 0.82rem; cursor: pointer; }
        .main-content { margin-left: var(--sidebar-w); min-height: 100vh; padding: 28px; }
        .card-custom { background: white; border-radius: 16px; box-shadow: 0 2px 16px rgba(0,87,184,0.08); border: none; padding: 24px; margin-bottom: 20px; }
        .form-label { font-size: 0.82rem; font-weight: 600; color: #456; }
        .genre-card { border: 1px solid #e8f0ff; border-radius: 14px; padding: 16px; background: linear-gradient(135deg, #fcfdff, #f6faff); height: 100%; }
        .genre-icon { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.1rem; }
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
            <li class="nav-item"><a href="genre_buku.php" class="active"><i class="bi bi-book-half"></i> Genre Buku</a></li>
            <li class="nav-item"><a href="rekomendasi.php"><i class="bi bi-stars"></i> Hasil Rekomendasi</a></li>
            <li class="nav-item"><a href="cetak.php" target="_blank"><i class="bi bi-printer-fill"></i> Cetak Laporan</a></li>
        </ul>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php"><button class="btn-logout"><i class="bi bi-box-arrow-left me-2"></i>Keluar</button></a>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 style="font-size:1.3rem;font-weight:700;color:#1a2a4a;margin-bottom:4px;">Kelola Genre Buku</h2>
            <p class="text-muted mb-0" style="font-size:0.9rem;">Tambah genre buku dan contoh bacaan yang tersedia di perpustakaan.</p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>" role="alert">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="card-custom">
        <h5 style="font-size:0.95rem;font-weight:700;color:#1a2a4a;margin-bottom:16px;"><i class="bi bi-plus-circle me-2 text-primary"></i>Tambah Genre Baru</h5>
        <form method="post">
            <input type="hidden" name="action" value="create_genre">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Genre</label>
                    <input type="text" name="nama_genre" class="form-control" placeholder="Contoh: Fantasi & Sihir" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Icon Bootstrap</label>
                    <input type="text" name="icon" class="form-control" value="bi-book" placeholder="bi-stars">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Warna</label>
                    <input type="color" name="warna" class="form-control form-control-color" value="#0057B8" title="Pilih warna">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Contoh Bacaan</label>
                    <textarea name="contoh_buku" class="form-control" rows="3" placeholder="Contoh: Harry Potter, Narnia, Eragon"></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan genre buku ini secara singkat"></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-save me-2"></i>Simpan Genre</button>
        </form>
    </div>

    <div class="card-custom">
        <h5 style="font-size:0.95rem;font-weight:700;color:#1a2a4a;margin-bottom:16px;"><i class="bi bi-bookshelf me-2 text-warning"></i>Daftar Genre Yang Tersedia</h5>
        <?php if ($genres->num_rows === 0): ?>
            <p class="text-muted mb-0">Belum ada genre yang ditambahkan.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php while ($g = $genres->fetch_assoc()): ?>
                    <div class="col-md-6">
                        <div class="genre-card">
                            <div class="d-flex align-items-start gap-3">
                                <div class="genre-icon" style="background:<?= htmlspecialchars($g['warna']) ?>">
                                    <i class="bi <?= htmlspecialchars($g['icon']) ?>"></i>
                                </div>
                                <div style="flex:1;">
                                    <h6 class="mb-1" style="font-weight:700;color:#1a2a4a;">
                                        <?= htmlspecialchars($g['nama_genre']) ?>
                                    </h6>
                                    <p class="mb-2 text-muted" style="font-size:0.82rem;">
                                        <?= htmlspecialchars($g['deskripsi'] ?: 'Belum ada deskripsi') ?>
                                    </p>

                                    <?php $books = normalizeExampleBooks($g['contoh_buku']); ?>
                                    <div class="small text-primary fw-semibold">Contoh bacaan saat ini:</div>
                                    <?php if (!empty($books)): ?>
                                        <div class="mt-2">
                                            <?php foreach ($books as $book): ?>
                                                <span class="badge bg-light text-dark me-2 mb-2">📖 <?= htmlspecialchars($book) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="small text-muted mt-2">Belum ada contoh bacaan</div>
                                    <?php endif; ?>

                                    <form method="post" class="mt-3">
                                        <input type="hidden" name="action" value="update_examples">
                                        <input type="hidden" name="genre_id" value="<?= $g['id'] ?>">
                                        <label class="form-label">Tambah / edit / hapus contoh bacaan</label>
                                        <textarea name="contoh_buku_text[<?= $g['id'] ?>]" class="form-control" rows="4" placeholder="Satu contoh per baris"><?= htmlspecialchars(implode("\n", $books)) ?></textarea>
                                        <div class="form-text">Hapus baris yang tidak dipakai untuk menghapus contoh bacaan.</div>
                                        <button type="submit" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-pencil-square me-1"></i>Simpan contoh</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $db->close(); ?>
