-- =============================================
-- DATABASE: Sistem Rekomendasi Buku SMPN 3 Pagedongan
-- =============================================

CREATE DATABASE IF NOT EXISTS rekomendasi_buku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rekomendasi_buku;

-- Tabel Admin
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Siswa
CREATE TABLE IF NOT EXISTS siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(20) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Pertanyaan Kuesioner
CREATE TABLE IF NOT EXISTS pertanyaan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teks_pertanyaan TEXT NOT NULL,
    urutan INT NOT NULL
);

-- Tabel Pilihan Jawaban
CREATE TABLE IF NOT EXISTS pilihan_jawaban (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pertanyaan_id INT NOT NULL,
    teks_pilihan VARCHAR(255) NOT NULL,
    genre_id INT NOT NULL,
    FOREIGN KEY (pertanyaan_id) REFERENCES pertanyaan(id) ON DELETE CASCADE
);

-- Tabel Genre Buku
CREATE TABLE IF NOT EXISTS genre (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_genre VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    icon VARCHAR(50),
    warna VARCHAR(20),
    contoh_buku TEXT
);

-- Tabel Jawaban Siswa
CREATE TABLE IF NOT EXISTS jawaban_siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT NOT NULL,
    pertanyaan_id INT NOT NULL,
    pilihan_id INT NOT NULL,
    genre_id INT NOT NULL,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (pertanyaan_id) REFERENCES pertanyaan(id),
    FOREIGN KEY (pilihan_id) REFERENCES pilihan_jawaban(id)
);

-- Tabel Hasil Rekomendasi
CREATE TABLE IF NOT EXISTS hasil_rekomendasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT NOT NULL,
    genre_id INT NOT NULL,
    skor_probabilitas DECIMAL(10,6) NOT NULL,
    peringkat INT NOT NULL,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (genre_id) REFERENCES genre(id)
);

-- =============================================
-- DATA AWAL
-- =============================================

-- Admin default (password: admin123)
INSERT INTO admin (username, password, nama) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator');

-- Genre Buku
INSERT INTO genre (id, nama_genre, deskripsi, icon, warna, contoh_buku) VALUES
(1, 'Novel Petualangan & Aksi', 'Buku dengan cerita petualangan seru, aksi menegangkan, dan eksplorasi dunia yang penuh tantangan.', 'bi-compass', '#0d6efd', 'Percy Jackson, The Hunger Games, Harry Potter'),
(2, 'Fantasi & Sihir', 'Buku dengan dunia imajinatif penuh keajaiban, sihir, makhluk mitologi, dan petualangan magis.', 'bi-stars', '#6f42c1', 'Lord of The Rings, Narnia, Eragon'),
(3, 'Novel Grafis & Komik', 'Cerita yang disajikan dalam format visual menarik dengan gambar dan balon dialog yang menghibur.', 'bi-book-half', '#fd7e14', 'Doraemon, One Piece, Wimpy Kid'),
(4, 'Misteri & Detektif', 'Cerita penuh teka-teki, kejahatan yang harus dipecahkan, dan investigasi yang menegangkan.', 'bi-search', '#dc3545', 'Sherlock Holmes, Hardy Boys, Nancy Drew'),
(5, 'Fiksi Remaja', 'Cerita yang relate dengan kehidupan remaja: persahabatan, cinta pertama, identitas diri, dan tantangan masa muda.', 'bi-people', '#20c997', 'Laskar Pelangi, Dilan, Negeri 5 Menara'),
(6, 'Non Fiksi Populer & Self Improvement', 'Buku pengetahuan, pengembangan diri, biografi inspiratif, dan ilmu pengetahuan yang disajikan menarik.', 'bi-lightbulb', '#ffc107', 'Atomic Habits, Rich Dad Poor Dad, 7 Habits');

-- Pertanyaan Kuesioner (10 Pertanyaan)
INSERT INTO pertanyaan (id, teks_pertanyaan, urutan) VALUES
(1, 'Jika kamu memiliki waktu luang, kegiatan apa yang paling kamu sukai?', 1),
(2, 'Karakter utama dalam buku favoritmu biasanya seperti apa?', 2),
(3, 'Latar cerita seperti apa yang paling menarik bagimu?', 3),
(4, 'Apa yang paling kamu sukai dari sebuah buku?', 4),
(5, 'Bagaimana gaya bercerita yang kamu sukai?', 5),
(6, 'Tema cerita apa yang paling ingin kamu baca?', 6),
(7, 'Jika kamu adalah tokoh dalam buku, kamu ingin menjadi...', 7),
(8, 'Buku seperti apa yang membuat kamu tidak bisa berhenti membaca?', 8),
(9, 'Apa alasanmu membaca buku?', 9),
(10, 'Suasana buku yang paling kamu nikmati adalah...', 10);

-- Pilihan Jawaban
-- Pertanyaan 1
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(1, 'Berpetualang ke tempat baru atau olahraga seru', 1),
(1, 'Bermain game fantasi atau menonton film animasi', 2),
(1, 'Menggambar, membuat komik, atau menonton anime', 3),
(1, 'Memecahkan teka-teki atau bermain escape room', 4),
(1, 'Nongkrong bareng teman atau nonton drama', 5),
(1, 'Membaca artikel, menonton dokumenter, atau belajar hal baru', 6);

-- Pertanyaan 2
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(2, 'Pemberani, tangguh, dan suka tantangan', 1),
(2, 'Punya kekuatan ajaib atau terpilih untuk misi luar biasa', 2),
(2, 'Lucu, ekspresif, dan selalu bikin situasi seru', 3),
(2, 'Cerdas, analitis, dan jago memecahkan masalah', 4),
(2, 'Biasa-biasa aja tapi punya kisah hidup yang relate', 5),
(2, 'Inspiratif dan punya pencapaian nyata dalam hidupnya', 6);

-- Pertanyaan 3
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(3, 'Hutan belantara, gunung tinggi, atau lautan luas', 1),
(3, 'Kerajaan sihir, dunia paralel, atau negeri ajaib', 2),
(3, 'Kota modern atau sekolah yang penuh drama lucu', 3),
(3, 'Kota kuno dengan banyak rahasia dan misteri tersembunyi', 4),
(3, 'Sekolah, rumah, atau lingkungan yang mirip kehidupan nyata', 5),
(3, 'Dunia nyata dengan fakta-fakta menarik yang bisa dipelajari', 6);

-- Pertanyaan 4
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(4, 'Adegan aksi dan ketegangan yang bikin deg-degan', 1),
(4, 'Dunia yang diciptakan sangat detail dan imajinatif', 2),
(4, 'Gambar-gambar lucu dan ekspresi karakter yang kocak', 3),
(4, 'Twist ending yang mengejutkan dan tidak terduga', 4),
(4, 'Karakter yang terasa nyata dan bisa aku rasakan emosinya', 5),
(4, 'Fakta dan pelajaran baru yang bisa langsung aku terapkan', 6);

-- Pertanyaan 5
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(5, 'Cepat, penuh energi, dan langsung ke aksi', 1),
(5, 'Membangun dunia perlahan dengan detail yang kaya', 2),
(5, 'Visual yang kuat dengan dialog singkat dan humor', 3),
(5, 'Penuh petunjuk tersembunyi yang membuat penasaran', 4),
(5, 'Emosional, jujur, dan terasa personal', 5),
(5, 'Informatif tapi tetap mudah dipahami dan tidak membosankan', 6);

-- Pertanyaan 6
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(6, 'Bertahan hidup dan menghadapi rintangan alam', 1),
(6, 'Pertarungan antara kebaikan dan kejahatan di dunia sihir', 2),
(6, 'Persahabatan dan petualangan lucu sehari-hari', 3),
(6, 'Siapa pelakunya? Mengungkap kejahatan tersembunyi', 4),
(6, 'Cinta, persahabatan, dan menemukan jati diri', 5),
(6, 'Kisah sukses nyata atau cara meningkatkan kemampuan diri', 6);

-- Pertanyaan 7
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(7, 'Penjelajah yang menaklukkan setiap rintangan di depan', 1),
(7, 'Penyihir atau pahlawan dengan kekuatan istimewa', 2),
(7, 'Karakter komedi yang selalu bikin orang tertawa', 3),
(7, 'Detektif jenius yang memecahkan semua kasus', 4),
(7, 'Remaja biasa dengan kisah hidup yang menyentuh hati', 5),
(7, 'Mentor atau tokoh yang menginspirasi banyak orang', 6);

-- Pertanyaan 8
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(8, 'Buku dengan kejutan di setiap bab dan tidak ada waktu istirahat', 1),
(8, 'Buku yang membangun dunia baru yang luar biasa', 2),
(8, 'Buku bergambar seru yang bisa habis dalam sekali duduk', 3),
(8, 'Buku yang penuh teka-teki dan aku tidak bisa menebak endingnya', 4),
(8, 'Buku yang karakternya terasa seperti teman sendiri', 5),
(8, 'Buku yang memberikan wawasan baru dan mengubah cara pandangku', 6);

-- Pertanyaan 9
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(9, 'Merasakan sensasi petualangan tanpa harus keluar rumah', 1),
(9, 'Melarikan diri ke dunia lain yang lebih ajaib', 2),
(9, 'Hiburan ringan yang menghibur dan menyenangkan', 3),
(9, 'Melatih kemampuan berpikir logis dan analitis', 4),
(9, 'Menemukan diri sendiri dan belajar dari pengalaman orang lain', 5),
(9, 'Menambah pengetahuan dan mengembangkan kemampuan diri', 6);

-- Pertanyaan 10
INSERT INTO pilihan_jawaban (pertanyaan_id, teks_pilihan, genre_id) VALUES
(10, 'Menegangkan dengan banyak kejadian tak terduga', 1),
(10, 'Penuh keajaiban dan imajinasi yang tidak terbatas', 2),
(10, 'Santai, ringan, dan penuh tawa', 3),
(10, 'Gelap, misterius, dan penuh teka-teki', 4),
(10, 'Hangat, emosional, dan penuh makna', 5),
(10, 'Inspiratif, memotivasi, dan penuh pelajaran hidup', 6);
