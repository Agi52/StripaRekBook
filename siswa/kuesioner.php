<?php
require_once '../includes/config.php';
requireSiswa();
require_once '../includes/naive_bayes.php';

$siswa_id = $_SESSION['siswa_id'];
$db = getDB();

// Proses submit kuesioner
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_kuesioner'])) {
    // Hapus jawaban lama
    $db->query("DELETE FROM jawaban_siswa WHERE siswa_id = $siswa_id");
    $db->query("DELETE FROM hasil_rekomendasi WHERE siswa_id = $siswa_id");

    // Simpan jawaban baru
    $valid = true;
    for ($i = 1; $i <= 10; $i++) {
        if (!isset($_POST["jawaban_$i"])) { $valid = false; break; }
        $pilihan_id = (int)$_POST["jawaban_$i"];

        // Ambil genre dari pilihan
        $pj = $db->query("SELECT * FROM pilihan_jawaban WHERE id = $pilihan_id")->fetch_assoc();
        if (!$pj) { $valid = false; break; }

        $stmt = $db->prepare("INSERT INTO jawaban_siswa (siswa_id, pertanyaan_id, pilihan_id, genre_id) VALUES (?,?,?,?)");
        $stmt->bind_param("iiii", $siswa_id, $pj['pertanyaan_id'], $pilihan_id, $pj['genre_id']);
        $stmt->execute();
    }

    if ($valid) {
        // Hitung rekomendasi Naive Bayes
        hitungNaiveBayes($siswa_id);
        redirect('hasil.php');
    }
}

// Ambil semua pertanyaan dan pilihan
$pertanyaan_list = [];
$res = $db->query("SELECT * FROM pertanyaan ORDER BY urutan");
while ($p = $res->fetch_assoc()) {
    $p['pilihan'] = [];
    $pj = $db->query("SELECT * FROM pilihan_jawaban WHERE pertanyaan_id = {$p['id']} ORDER BY id");
    while ($row = $pj->fetch_assoc()) {
        $p['pilihan'][] = $row;
    }
    $pertanyaan_list[] = $p;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuesioner Minat Baca - SMPN 3 Pagedongan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #0057B8; --primary-dark: #003d82; }
        body { font-family: 'Poppins', sans-serif; background: #f0f6ff; margin: 0; }
        .topbar { background: linear-gradient(135deg, #003d82, #0057B8); padding: 0 28px; height: 60px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 20px rgba(0,0,0,0.15); }
        .topbar-brand { display: flex; align-items: center; gap: 10px; }
        .topbar-logo { width: 36px; height: 36px; background: linear-gradient(135deg, #FFD700, #FFA500); border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .topbar-logo img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .topbar-brand span { color: white; font-size: 0.88rem; font-weight: 700; }
        .topbar-right { display: flex; align-items: center; gap: 10px; }
        .topbar-right a { color: rgba(255,255,255,0.85); text-decoration: none; font-size: 0.83rem; }

        .quiz-container { max-width: 720px; margin: 0 auto; padding: 28px 20px; }

        /* PROGRESS */
        .progress-area { background: white; border-radius: 16px; padding: 20px 24px; margin-bottom: 24px; box-shadow: 0 2px 16px rgba(0,87,184,0.08); }
        .progress-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .progress-header .q-label { font-size: 0.82rem; font-weight: 700; color: #0057B8; }
        .progress-header .q-count { font-size: 0.82rem; color: #888; }
        .progress { height: 8px; border-radius: 8px; background: #e8f0ff; }
        .progress-bar { border-radius: 8px; background: linear-gradient(135deg, #0057B8, #003d82); transition: width 0.4s ease; }
        .step-dots { display: flex; gap: 6px; margin-top: 12px; flex-wrap: wrap; }
        .step-dot { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 700; cursor: pointer; transition: all 0.2s; border: 2px solid #e8f0ff; color: #aaa; background: #f8faff; }
        .step-dot.answered { background: #0057B8; border-color: #0057B8; color: white; }
        .step-dot.current { background: white; border-color: #0057B8; color: #0057B8; box-shadow: 0 0 0 3px rgba(0,87,184,0.2); }

        /* QUESTION CARD */
        .question-card { background: white; border-radius: 20px; box-shadow: 0 4px 24px rgba(0,87,184,0.1); overflow: hidden; display: none; }
        .question-card.active { display: block; animation: slideIn 0.3s ease; }
        @keyframes slideIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .q-header { background: linear-gradient(135deg, #0057B8, #003d82); padding: 24px 28px; color: white; }
        .q-header .q-number { font-size: 0.75rem; opacity: 0.75; margin-bottom: 6px; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; }
        .q-header .q-text { font-size: 1.05rem; font-weight: 700; line-height: 1.4; }

        .q-options { padding: 20px 24px; }
        .option-label { display: block; cursor: pointer; margin-bottom: 10px; }
        .option-inner {
            border: 2px solid #e8f0ff;
            border-radius: 12px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s;
            background: #f8faff;
        }
        .option-label input[type="radio"] { display: none; }
        .option-label input[type="radio"]:checked + .option-inner {
            border-color: #0057B8;
            background: linear-gradient(135deg, #e8f0ff, #d6e8ff);
        }
        .option-inner:hover { border-color: #0057B8; background: #f0f6ff; }
        .option-letter {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: #e8f0ff;
            color: #0057B8;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.8rem; font-weight: 800;
            flex-shrink: 0;
            transition: all 0.2s;
        }
        .option-label input[type="radio"]:checked ~ .option-inner .option-letter,
        .option-label input[type="radio"]:checked + .option-inner .option-letter {
            background: #0057B8; color: white;
        }
        .option-text { font-size: 0.88rem; color: #333; font-weight: 500; }

        .q-nav { padding: 16px 24px 20px; display: flex; justify-content: space-between; border-top: 1px solid #f0f4ff; }
        .btn-nav {
            border-radius: 12px; font-size: 0.85rem; font-weight: 600;
            padding: 10px 24px; border: none; cursor: pointer; transition: all 0.2s;
        }
        .btn-prev { background: #f0f4ff; color: #0057B8; }
        .btn-prev:hover { background: #e0e8ff; }
        .btn-next { background: linear-gradient(135deg, #0057B8, #003d82); color: white; box-shadow: 0 4px 14px rgba(0,87,184,0.3); }
        .btn-next:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0,87,184,0.4); }
        .btn-next:disabled { background: #ccc; box-shadow: none; cursor: not-allowed; }
        .btn-submit { background: linear-gradient(135deg, #2ecc71, #27ae60); color: white; box-shadow: 0 4px 14px rgba(46,204,113,0.3); }

        .warning-text { color: #dc3545; font-size: 0.78rem; text-align: center; padding: 6px; display: none; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="topbar-brand">
        <div class="topbar-logo"><img src="../assets/logostripa.jpeg" alt="Logo SMPN 3 Pagedongan"></div>
        <span>RekomendasiBuku SMPN 3 Pagedongan</span>
    </div>
    <div class="topbar-right">
        <a href="dashboard.php"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    </div>
</div>

<div class="quiz-container">
    <h4 style="font-size:1.1rem;font-weight:700;color:#1a2a4a;margin-bottom:6px;">📝 Kuesioner Minat Baca</h4>
    <p style="color:#888;font-size:0.83rem;margin-bottom:18px;">Pilih jawaban yang paling menggambarkan dirimu! Tidak ada jawaban benar atau salah.</p>

    <!-- Progress -->
    <div class="progress-area">
        <div class="progress-header">
            <span class="q-label">Pertanyaan <span id="current-q">1</span> dari 10</span>
            <span class="q-count"><span id="answered-count">0</span> terjawab</span>
        </div>
        <div class="progress">
            <div class="progress-bar" id="progress-bar" style="width:10%"></div>
        </div>
        <div class="step-dots" id="step-dots">
            <?php for($i=1;$i<=10;$i++): ?>
            <div class="step-dot <?= $i==1?'current':'' ?>" id="dot-<?= $i ?>" onclick="goTo(<?= $i ?>)"><?= $i ?></div>
            <?php endfor; ?>
        </div>
    </div>

    <form method="POST" id="kuisionerForm">
        <input type="hidden" name="submit_kuesioner" value="1">

        <?php $letters = ['A','B','C','D','E','F']; ?>
        <?php foreach ($pertanyaan_list as $idx => $p): ?>
        <div class="question-card <?= $idx==0?'active':'' ?>" id="q-card-<?= $p['id'] ?>" data-q="<?= $idx+1 ?>">
            <div class="q-header">
                <div class="q-number">Pertanyaan <?= $idx+1 ?> dari 10</div>
                <div class="q-text"><?= $p['teks_pertanyaan'] ?></div>
            </div>
            <div class="q-options">
                <?php foreach ($p['pilihan'] as $pi => $pj): ?>
                <label class="option-label">
                    <input type="radio" name="jawaban_<?= $p['urutan'] ?>" value="<?= $pj['id'] ?>" onchange="onAnswer(<?= $idx+1 ?>)">
                    <div class="option-inner">
                        <div class="option-letter"><?= $letters[$pi] ?></div>
                        <div class="option-text"><?= $pj['teks_pilihan'] ?></div>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
            <div class="warning-text" id="warn-<?= $idx+1 ?>">⚠️ Pilih salah satu jawaban terlebih dahulu!</div>
            <div class="q-nav">
                <?php if ($idx > 0): ?>
                <button type="button" class="btn-nav btn-prev" onclick="goTo(<?= $idx ?>)"><i class="bi bi-arrow-left me-1"></i>Sebelumnya</button>
                <?php else: ?>
                <div></div>
                <?php endif; ?>

                <?php if ($idx < 9): ?>
                <button type="button" class="btn-nav btn-next" id="btn-next-<?= $idx+1 ?>" onclick="nextQ(<?= $idx+1 ?>)">Selanjutnya <i class="bi bi-arrow-right ms-1"></i></button>
                <?php else: ?>
                <button type="button" class="btn-nav btn-next btn-submit" onclick="submitForm()"><i class="bi bi-check-lg me-1"></i>Lihat Hasil Rekomendasi!</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </form>
</div>

<script>
let currentQ = 1;
const answered = new Set();

function showQ(n) {
    document.querySelectorAll('.question-card').forEach(c => c.classList.remove('active'));
    document.getElementById('q-card-' + getQId(n)).classList.add('active');
    currentQ = n;
    document.getElementById('current-q').textContent = n;

    // Update dots
    document.querySelectorAll('.step-dot').forEach((d, i) => {
        d.classList.remove('current');
        if (answered.has(i+1)) d.classList.add('answered');
        else d.classList.remove('answered');
    });
    document.getElementById('dot-' + n).classList.add('current');
    document.getElementById('dot-' + n).classList.remove('answered');

    // Progress
    const pct = Math.max(10, (n / 10) * 100);
    document.getElementById('progress-bar').style.width = pct + '%';
}

function getQId(n) {
    const cards = document.querySelectorAll('.question-card');
    return cards[n-1].id.replace('q-card-', '');
}

function goTo(n) {
    showQ(n);
}

function onAnswer(q) {
    answered.add(q);
    document.getElementById('answered-count').textContent = answered.size;
    document.getElementById('dot-' + q).classList.add('answered');
    if (document.getElementById('warn-' + q))
        document.getElementById('warn-' + q).style.display = 'none';
}

function nextQ(n) {
    // Check if answered
    const radios = document.querySelectorAll(`input[name="jawaban_${n}"]`);
    const checked = Array.from(radios).some(r => r.checked);
    if (!checked) {
        document.getElementById('warn-' + n).style.display = 'block';
        return;
    }
    if (n < 10) showQ(n + 1);
}

function submitForm() {
    // Check all answered
    let missing = [];
    for (let i = 1; i <= 10; i++) {
        const radios = document.querySelectorAll(`input[name="jawaban_${i}"]`);
        const checked = Array.from(radios).some(r => r.checked);
        if (!checked) missing.push(i);
    }
    if (missing.length > 0) {
        alert('Masih ada ' + missing.length + ' pertanyaan yang belum dijawab: No. ' + missing.join(', '));
        showQ(missing[0]);
        return;
    }
    document.getElementById('kuisionerForm').submit();
}

// Init
showQ(1);
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $db->close(); ?>
