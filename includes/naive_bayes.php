<?php
require_once __DIR__ . '/config.php';

// =============================================
// METODE NAIVE BAYES UNTUK REKOMENDASI BUKU
// =============================================

/**
 * Hitung probabilitas Naive Bayes untuk setiap genre
 * berdasarkan jawaban kuesioner siswa
 */
function hitungNaiveBayes($siswa_id) {
    $db = getDB();

    // Ambil semua jawaban siswa
    $sql = "SELECT js.genre_id, g.nama_genre 
            FROM jawaban_siswa js
            JOIN genre g ON js.genre_id = g.id
            WHERE js.siswa_id = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $siswa_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $jawaban = [];
    while ($row = $result->fetch_assoc()) {
        $jawaban[] = $row['genre_id'];
    }

    if (empty($jawaban)) return [];

    // Total jawaban
    $total_jawaban = count($jawaban);

    // Hitung frekuensi setiap genre dalam jawaban
    $frekuensi_genre = array_count_values($jawaban);

    // Ambil semua genre
    $genres = [];
    $res = $db->query("SELECT * FROM genre ORDER BY id");
    while ($row = $res->fetch_assoc()) {
        $genres[$row['id']] = $row;
    }

    // Jumlah total kelas genre
    $total_genre = count($genres);

    // ==============================
    // PRIOR PROBABILITY P(Genre)
    // ==============================
    // P(Ci) = jumlah dokumen kelas Ci / total dokumen
    // Untuk kuesioner: P(Genre_i) = frekuensi genre_i / total_jawaban
    $prior = [];
    foreach ($genres as $gid => $g) {
        $frek = isset($frekuensi_genre[$gid]) ? $frekuensi_genre[$gid] : 0;
        // Laplace smoothing: tambah 1 agar tidak ada probabilitas 0
        $prior[$gid] = ($frek + 1) / ($total_jawaban + $total_genre);
    }

    // ==============================
    // LIKELIHOOD P(X|Genre)
    // ==============================
    // Untuk setiap pertanyaan, hitung P(jawaban_j | Genre_i)
    // menggunakan Laplace smoothing

    // Hitung dari data historis semua siswa (training data)
    $likelihoods = [];

    // Ambil semua jawaban dari semua siswa sebagai training data
    foreach ($genres as $gid => $g) {
        // Jumlah siswa yang mendapat jawaban mengarah ke genre ini
        $sql_train = "SELECT COUNT(*) as cnt FROM jawaban_siswa WHERE genre_id = ?";
        $s = $db->prepare($sql_train);
        $s->bind_param("i", $gid);
        $s->execute();
        $total_kelas = $s->get_result()->fetch_assoc()['cnt'];

        foreach ($jawaban as $idx => $genre_jawaban) {
            // P(jawaban ini | genre ini)
            // Hitung berapa kali jawaban dengan genre = genre_jawaban muncul
            // bersama label genre = gid dalam data training
            $sql_like = "SELECT COUNT(*) as cnt FROM jawaban_siswa 
                         WHERE pertanyaan_id = ? AND genre_id = ? AND genre_id = ?";
            // Sederhanakan: likelihood berdasarkan frekuensi pilihan genre per pertanyaan
            if ($genre_jawaban == $gid) {
                $likelihoods[$gid][] = ($frekuensi_genre[$gid] + 1) / ($total_jawaban + $total_genre);
            } else {
                $likelihoods[$gid][] = 1 / ($total_jawaban + $total_genre);
            }
        }
    }

    // ==============================
    // POSTERIOR PROBABILITY
    // ==============================
    // P(Genre|X) ∝ P(Genre) × ∏P(xi|Genre)
    // Gunakan log untuk menghindari underflow

    $posterior = [];
    foreach ($genres as $gid => $g) {
        $frek = isset($frekuensi_genre[$gid]) ? $frekuensi_genre[$gid] : 0;

        // Skor berdasarkan proporsi jawaban menuju genre ini
        // dengan Laplace smoothing
        $log_posterior = log($prior[$gid]);

        // Tambahkan log likelihood setiap jawaban
        foreach ($jawaban as $genre_jawaban) {
            if ($genre_jawaban == $gid) {
                $p_xi_given_c = ($frek + 1) / ($total_jawaban + $total_genre);
            } else {
                $p_xi_given_c = 1 / ($total_jawaban + $total_genre);
            }
            $log_posterior += log($p_xi_given_c);
        }

        $posterior[$gid] = $log_posterior;
    }

    // Konversi dari log ke nilai probabilitas relatif
    // Normalisasi menggunakan softmax
    $max_log = max($posterior);
    $exp_vals = [];
    $sum_exp = 0;
    foreach ($posterior as $gid => $lp) {
        $exp_vals[$gid] = exp($lp - $max_log);
        $sum_exp += $exp_vals[$gid];
    }

    $probabilitas = [];
    foreach ($exp_vals as $gid => $ev) {
        $probabilitas[$gid] = $ev / $sum_exp;
    }

    // Urutkan dari probabilitas tertinggi
    arsort($probabilitas);

    // Simpan hasil rekomendasi ke database
    // Hapus hasil lama dulu
    $del = $db->prepare("DELETE FROM hasil_rekomendasi WHERE siswa_id = ?");
    $del->bind_param("i", $siswa_id);
    $del->execute();

    $peringkat = 1;
    $hasil = [];
    foreach ($probabilitas as $gid => $prob) {
        $ins = $db->prepare("INSERT INTO hasil_rekomendasi (siswa_id, genre_id, skor_probabilitas, peringkat) VALUES (?, ?, ?, ?)");
        $ins->bind_param("iidd", $siswa_id, $gid, $prob, $peringkat);
        $ins->execute();

        $hasil[] = [
            'genre_id' => $gid,
            'genre' => $genres[$gid],
            'probabilitas' => $prob,
            'peringkat' => $peringkat,
            'persentase' => round($prob * 100, 2)
        ];
        $peringkat++;
    }

    $db->close();
    return $hasil;
}

/**
 * Ambil hasil rekomendasi dari database
 */
function getHasilRekomendasi($siswa_id) {
    $db = getDB();
    $sql = "SELECT hr.*, g.nama_genre, g.deskripsi, g.icon, g.warna, g.contoh_buku
            FROM hasil_rekomendasi hr
            JOIN genre g ON hr.genre_id = g.id
            WHERE hr.siswa_id = ?
            ORDER BY hr.peringkat ASC";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $siswa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    $db->close();
    return $data;
}

/**
 * Cek apakah siswa sudah mengisi kuesioner
 */
function sudahIsiKuesioner($siswa_id) {
    $db = getDB();
    $sql = "SELECT COUNT(DISTINCT pertanyaan_id) as cnt FROM jawaban_siswa WHERE siswa_id = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $siswa_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $db->close();
    return $row['cnt'] >= 10;
}
?>
