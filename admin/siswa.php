<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();
$msg = '';
$error = '';

// Tambah Siswa
if (isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $nis = sanitize($_POST['nis']);
    $nama = sanitize($_POST['nama']);
    $kelas = sanitize($_POST['kelas']);
    $username = sanitize($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $cek = $db->prepare("SELECT id FROM siswa WHERE nis=? OR username=?");
    $cek->bind_param("ss", $nis, $username);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        $error = 'NIS atau Username sudah terdaftar!';
    } else {
        $ins = $db->prepare("INSERT INTO siswa (nis, nama, kelas, username, password) VALUES (?,?,?,?,?)");
        $ins->bind_param("sssss", $nis, $nama, $kelas, $username, $password);
        if ($ins->execute()) $msg = 'Siswa berhasil ditambahkan!';
        else $error = 'Gagal menambahkan siswa.';
    }
}

// Hapus Siswa
if (isset($_POST['action']) && $_POST['action'] == 'hapus') {
    $id = (int)$_POST['siswa_id'];
    $db->query("DELETE FROM siswa WHERE id=$id");
    $msg = 'Siswa berhasil dihapus!';
}

// Reset Kuesioner Siswa
if (isset($_POST['action']) && $_POST['action'] == 'reset') {
    $id = (int)$_POST['siswa_id'];
    $db->query("DELETE FROM jawaban_siswa WHERE siswa_id=$id");
    $db->query("DELETE FROM hasil_rekomendasi WHERE siswa_id=$id");
    $msg = 'Kuesioner siswa berhasil direset!';
}

// Edit Siswa
if (isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id = (int)$_POST['siswa_id'];
    $nama = sanitize($_POST['nama']);
    $kelas = sanitize($_POST['kelas']);
    $upd = $db->prepare("UPDATE siswa SET nama=?, kelas=? WHERE id=?");
    $upd->bind_param("ssi", $nama, $kelas, $id);
    if ($upd->execute()) $msg = 'Data siswa berhasil diperbarui!';
}

// Ambil data siswa
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$where = $search ? "WHERE s.nama LIKE '%$search%' OR s.nis LIKE '%$search%' OR s.kelas LIKE '%$search%'" : '';

$siswa_list = $db->query("
    SELECT s.*,
        CASE WHEN hr.siswa_id IS NOT NULL THEN 1 ELSE 0 END as sudah_isi,
        g.nama_genre as rekomendasi
    FROM siswa s
    LEFT JOIN (SELECT DISTINCT siswa_id FROM hasil_rekomendasi WHERE peringkat=1) hr ON s.id = hr.siswa_id
    LEFT JOIN hasil_rekomendasi hrr ON s.id = hrr.siswa_id AND hrr.peringkat = 1
    LEFT JOIN genre g ON hrr.genre_id = g.id
    $where
    ORDER BY s.kelas, s.nama
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Siswa - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #0057B8; --sidebar-w: 260px; }
        body { font-family: 'Poppins', sans-serif; background: #f0f6ff; margin: 0; }
        .sidebar {
            width: var(--sidebar-w); height: 100vh; position: fixed; top: 0; left: 0;
            background: linear-gradient(180deg, #003d82, #0057B8);
            display: flex; flex-direction: column; z-index: 100;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
        }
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
        .table th { font-size: 0.78rem; font-weight: 700; color: #7a8aaa; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f4ff; padding: 12px 14px; }
        .table td { font-size: 0.83rem; padding: 10px 14px; vertical-align: middle; border-bottom: 1px solid #f8f9ff; }
        .badge-kelas { background: #e8f0ff; color: #0057B8; border-radius: 6px; padding: 3px 8px; font-size: 0.75rem; font-weight: 600; }
        .badge-sudah { background: #d4edda; color: #155724; border-radius: 6px; padding: 3px 8px; font-size: 0.75rem; font-weight: 600; }
        .badge-belum { background: #fff3cd; color: #856404; border-radius: 6px; padding: 3px 8px; font-size: 0.75rem; font-weight: 600; }
        .btn-sm { font-size: 0.75rem; padding: 4px 10px; border-radius: 6px; }
        .form-control, .form-select { border: 2px solid #e0e8f5; border-radius: 10px; font-size: 0.85rem; }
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
            <li class="nav-item"><a href="siswa.php" class="active"><i class="bi bi-people-fill"></i> Kelola Siswa</a></li>
            <li class="nav-item"><a href="genre_buku.php"><i class="bi bi-book-half"></i> Genre Buku</a></li>
            <li class="nav-item"><a href="rekomendasi.php"><i class="bi bi-stars"></i> Hasil Rekomendasi</a></li>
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
    <div class="page-header d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-people-fill me-2 text-primary"></i>Kelola Data Siswa</h1>
            <p>Tambah, edit, dan kelola akun siswa peserta kuesioner</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah" style="border-radius:10px;font-size:0.85rem;">
            <i class="bi bi-plus-lg me-1"></i> Tambah Siswa
        </button>
    </div>

    <?php if ($msg): ?><div class="alert alert-success alert-dismissible fade show" style="border-radius:12px;font-size:0.85rem;"><i class="bi bi-check-circle-fill me-2"></i><?= $msg ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger" style="border-radius:12px;font-size:0.85rem;"><i class="bi bi-exclamation-circle-fill me-2"></i><?= $error ?></div><?php endif; ?>

    <div class="card-custom p-3">
        <!-- Search -->
        <form method="GET" class="mb-3">
            <div class="input-group" style="max-width:380px;">
                <span class="input-group-text" style="border:2px solid #e0e8f5;border-right:none;background:#f8faff;"><i class="bi bi-search text-primary"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Cari nama, NIS, atau kelas..." value="<?= $search ?>" style="border-left:none;">
                <button class="btn btn-primary" type="submit" style="border-radius:0 10px 10px 0;">Cari</button>
            </div>
        </form>

        <table class="table table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Username</th>
                    <th>Status Kuesioner</th>
                    <th>Rekomendasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $no = 1;
            $found = false;
            while ($s = $siswa_list->fetch_assoc()):
                $found = true;
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= $s['nis'] ?></td>
                <td><strong><?= $s['nama'] ?></strong></td>
                <td><span class="badge-kelas"><?= $s['kelas'] ?></span></td>
                <td><?= $s['username'] ?></td>
                <td>
                    <?php if ($s['sudah_isi']): ?>
                        <span class="badge-sudah"><i class="bi bi-check2 me-1"></i>Sudah Isi</span>
                    <?php else: ?>
                        <span class="badge-belum"><i class="bi bi-clock me-1"></i>Belum Isi</span>
                    <?php endif; ?>
                </td>
                <td><?= $s['rekomendasi'] ? '<span style="font-size:0.78rem;color:#0057B8;font-weight:600">' . $s['rekomendasi'] . '</span>' : '<span style="color:#ccc;font-size:0.78rem">-</span>' ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="detail_siswa.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        <button class="btn btn-sm btn-outline-secondary" onclick="editSiswa(<?= $s['id'] ?>, '<?= addslashes($s['nama']) ?>', '<?= $s['kelas'] ?>')"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-warning" onclick="resetKuesioner(<?= $s['id'] ?>, '<?= addslashes($s['nama']) ?>')"><i class="bi bi-arrow-counterclockwise"></i></button>
                        <button class="btn btn-sm btn-outline-danger" onclick="hapusSiswa(<?= $s['id'] ?>, '<?= addslashes($s['nama']) ?>')"><i class="bi bi-trash"></i></button>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if (!$found): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data siswa<?= $search ? ' dengan kata kunci "' . $search . '"' : '' ?>.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah">
    <div class="modal-dialog"><div class="modal-content" style="border-radius:16px;border:none;">
        <div class="modal-header" style="border-bottom:1px solid #f0f4ff;">
            <h5 class="modal-title" style="font-size:1rem;font-weight:700;color:#1a2a4a;"><i class="bi bi-person-plus-fill me-2 text-primary"></i>Tambah Siswa Baru</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body p-4">
                <div class="mb-3"><label class="form-label fw-semibold" style="font-size:0.82rem;">NIS</label><input type="text" name="nis" class="form-control" required placeholder="Nomor Induk Siswa"></div>
                <div class="mb-3"><label class="form-label fw-semibold" style="font-size:0.82rem;">Nama Lengkap</label><input type="text" name="nama" class="form-control" required placeholder="Nama lengkap siswa"></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:0.82rem;">Kelas</label>
                    <select name="kelas" class="form-select" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach(['7','8','9'] as $k): ?>
                        <option value="<?= $k ?>"><?= $k ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label fw-semibold" style="font-size:0.82rem;">Username</label><input type="text" name="username" class="form-control" required placeholder="Username untuk login"></div>
                <div class="mb-3"><label class="form-label fw-semibold" style="font-size:0.82rem;">Password</label><input type="password" name="password" class="form-control" required placeholder="Password login"></div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #f0f4ff;">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" style="border-radius:8px;"><i class="bi bi-plus-lg me-1"></i>Tambah Siswa</button>
            </div>
        </form>
    </div></div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit">
    <div class="modal-dialog"><div class="modal-content" style="border-radius:16px;border:none;">
        <div class="modal-header" style="border-bottom:1px solid #f0f4ff;">
            <h5 class="modal-title" style="font-size:1rem;font-weight:700;color:#1a2a4a;"><i class="bi bi-pencil-fill me-2 text-primary"></i>Edit Data Siswa</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="siswa_id" id="edit_id">
            <div class="modal-body p-4">
                <div class="mb-3"><label class="form-label fw-semibold" style="font-size:0.82rem;">Nama Lengkap</label><input type="text" name="nama" id="edit_nama" class="form-control" required></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:0.82rem;">Kelas</label>
                    <select name="kelas" id="edit_kelas" class="form-select" required>
                        <?php foreach(['7A','7B','8A','8B','9A','9B'] as $k): ?>
                        <option value="<?= $k ?>"><?= $k ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #f0f4ff;">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" style="border-radius:8px;"><i class="bi bi-check-lg me-1"></i>Simpan</button>
            </div>
        </form>
    </div></div>
</div>

<!-- Form hapus & reset hidden -->
<form method="POST" id="formHapus" style="display:none;">
    <input type="hidden" name="action" value="hapus">
    <input type="hidden" name="siswa_id" id="hapus_id">
</form>
<form method="POST" id="formReset" style="display:none;">
    <input type="hidden" name="action" value="reset">
    <input type="hidden" name="siswa_id" id="reset_id">
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editSiswa(id, nama, kelas) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_kelas').value = kelas;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
function hapusSiswa(id, nama) {
    if (confirm('Hapus siswa "' + nama + '"? Semua data termasuk kuesioner akan ikut terhapus!')) {
        document.getElementById('hapus_id').value = id;
        document.getElementById('formHapus').submit();
    }
}
function resetKuesioner(id, nama) {
    if (confirm('Reset kuesioner siswa "' + nama + '"? Siswa perlu mengisi ulang kuesioner.')) {
        document.getElementById('reset_id').value = id;
        document.getElementById('formReset').submit();
    }
}
</script>
</body>
</html>
<?php $db->close(); ?>
