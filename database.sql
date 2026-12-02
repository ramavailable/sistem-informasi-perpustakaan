-- Sistem Informasi Perpustakaan
-- UAS S1 Teknik Informatika, Universitas Pamulang
-- RAMA NITTIA KHADIFA (231011403642), 07TPLE004


CREATE DATABASE IF NOT EXISTS perpustakaan
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpustakaan;

CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    penerbit VARCHAR(100) NULL,
    tahun INT NULL,
    kategori_id INT NULL,
    stok INT NOT NULL DEFAULT 0,
    cover_url VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS anggota (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_anggota VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    telepon VARCHAR(20) NULL,
    alamat TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    anggota_id INT NOT NULL,
    buku_id INT NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    tanggal_jatuh_tempo DATE NOT NULL,
    tanggal_kembali DATE NULL,
    status ENUM('dipinjam','dikembalikan','terlambat','menunggu','ditolak') NOT NULL DEFAULT 'dipinjam',
    denda INT NOT NULL DEFAULT 0,
    denda_lunas TINYINT(1) NOT NULL DEFAULT 0,
    alasan_tolak TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (anggota_id) REFERENCES anggota (id),
    FOREIGN KEY (buku_id) REFERENCES buku (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    anggota_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles (id),
    FOREIGN KEY (anggota_id) REFERENCES anggota (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    judul VARCHAR(255),
    pesan TEXT,
    tautan VARCHAR(255) NULL,
    dibaca TINYINT(1) DEFAULT 0,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;


INSERT INTO roles (id, name, description) VALUES
(1, 'Admin', 'Mengelola seluruh sistem, user, dan hak akses'),
(2, 'Pustakawan', 'Mengelola buku, anggota, peminjaman, dan pengembalian'),
(3, 'Anggota', 'Melihat katalog buku dan riwayat peminjaman sendiri');

INSERT INTO permissions (id, name, description) VALUES
(1,  'dashboard.view',        'Melihat dashboard'),
(2,  'buku.view',             'Melihat data buku'),
(3,  'buku.create',           'Menambah data buku'),
(4,  'buku.edit',             'Mengubah data buku'),
(5,  'buku.delete',           'Menghapus data buku'),
(6,  'anggota.view',          'Melihat data anggota'),
(7,  'anggota.create',        'Menambah data anggota'),
(8,  'anggota.edit',          'Mengubah data anggota'),
(9,  'anggota.delete',        'Menghapus data anggota'),
(10, 'peminjaman.view',       'Melihat data peminjaman'),
(11, 'peminjaman.create',     'Mencatat peminjaman baru'),
(12, 'peminjaman.edit',       'Mengubah data peminjaman'),
(13, 'peminjaman.delete',     'Menghapus data peminjaman'),
(14, 'pengembalian.process',  'Memproses pengembalian buku dan denda'),
(15, 'users.manage',          'Mengelola akun user'),
(16, 'roles.manage',          'Mengelola role dan hak akses (RBAC)'),
(17, 'peminjaman.ajukan',     'Mengajukan peminjaman buku (Anggota)'),
(18, 'peminjaman.validasi',   'Menyetujui atau menolak pengajuan peminjaman');

INSERT INTO role_permissions (role_id, permission_id) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),(1,15),(1,16),(1,18);

INSERT INTO role_permissions (role_id, permission_id) VALUES
(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,12),(2,13),(2,14),(2,18);

INSERT INTO role_permissions (role_id, permission_id) VALUES
(3,1),(3,2),(3,10),(3,17);

INSERT INTO kategori (id, nama) VALUES
(1, 'Fiksi'),
(2, 'Non-Fiksi'),
(3, 'Teknologi'),
(4, 'Sains'),
(5, 'Sejarah'),
(6, 'Pendidikan'),
(7, 'Agama'),
(8, 'Komik'),
(9, 'Biografi'),
(10, 'Ekonomi'),
(11, 'Hukum'),
(12, 'Kesehatan'),
(13, 'Sastra'),
(14, 'Seni'),
(15, 'Filsafat'),
(16, 'Psikologi'),
(17, 'Anak-anak'),
(18, 'Referensi');

INSERT INTO buku (id, judul, penulis, penerbit, tahun, kategori_id, stok, cover_url) VALUES
('Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 1, 4, 'assets/covers/1.jpg'),
('Bumi Manusia', 'Pramoedya Ananta Toer', 'Hasta Mitra', 1980, 1, 2, 'assets/covers/2.jpg'),
('Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 3, 4, 'assets/covers/3.jpg'),
('Pemrograman Web dengan PHP dan MySQL', 'Budi Raharjo', 'Informatika', 2019, 3, 5, NULL),
('Algoritma dan Pemrograman', 'Rinaldi Munir', 'Informatika', 2011, 6, 6, 'assets/covers/5.jpg'),
('Basis Data', 'Fathansyah', 'Informatika', 2018, 3, 3, NULL),
('Fisika Dasar', 'Halliday, Resnick, Walker', 'Erlangga', 2010, 4, 4, NULL),
('Sejarah Indonesia Modern', 'M.C. Ricklefs', 'Serambi', 2008, 5, 2, NULL),
('Petualangan Tintin: Rahasia Unicorn', 'Hergé', 'Gramedia', 2011, 8, 5, NULL),
('Manajemen Keuangan', 'Brigham & Houston', 'Salemba Empat', 2018, 2, 3, 'assets/covers/10.jpg'),
('Habibie & Ainun', 'B.J. Habibie', 'THC Mandiri', 2010, 9, 2, 'assets/covers/11.jpg'),
('Rich Dad Poor Dad', 'Robert T. Kiyosaki', 'Gramedia Pustaka Utama', 1997, 10, 3, 'assets/covers/12.jpg'),
('Pengantar Ilmu Hukum', 'Soerjono Soekanto', 'Ghalia Indonesia', 1982, 11, 2, 'assets/covers/13.jpg'),
('The Body: A Guide for Occupants', 'Bill Bryson', 'Gramedia Pustaka Utama', 2019, 12, 2, 'assets/covers/14.jpg'),
('Sitti Nurbaya', 'Marah Rusli', 'Balai Pustaka', 1922, 13, 3, 'assets/covers/15.jpg'),
('The Story of Art', 'E.H. Gombrich', 'Phaidon', 1950, 14, 2, 'assets/covers/16.jpg'),
('Dunia Sophie', 'Jostein Gaarder', 'Mizan', 1991, 15, 3, NULL),
('Thinking, Fast and Slow', 'Daniel Kahneman', 'Gramedia Pustaka Utama', 2011, 16, 2, 'assets/covers/18.jpg'),
('Petualangan Tom Sawyer', 'Mark Twain', 'Gramedia Pustaka Utama', 1876, 17, 3, NULL),
('Kamus Besar Bahasa Indonesia', 'Badan Bahasa', 'Badan Bahasa', 2016, 18, 2, NULL),
('Ayat-Ayat Cinta', 'Habiburrahman El Shirazy', 'Republika', 2004, 1, 3, 'assets/covers/21.jpg'),
('Negeri 5 Menara', 'Ahmad Fuadi', 'Gramedia Pustaka Utama', 2009, 1, 3, 'assets/covers/22.jpg'),
('Sapiens', 'Yuval Noah Harari', 'Gramedia Pustaka Utama', 2011, 2, 2, 'assets/covers/23.jpg'),
('Atomic Habits', 'James Clear', 'Gramedia Pustaka Utama', 2018, 2, 3, 'assets/covers/24.jpg'),
('The Pragmatic Programmer', 'Andrew Hunt & David Thomas', 'Addison-Wesley', 1999, 3, 3, 'assets/covers/25.jpg'),
('Introduction to Algorithms', 'Thomas H. Cormen', 'MIT Press', 2009, 3, 2, 'assets/covers/26.jpg'),
('A Brief History of Time', 'Stephen Hawking', 'Bantam Books', 1988, 4, 3, 'assets/covers/27.jpg'),
('Cosmos', 'Carl Sagan', 'Random House', 1980, 4, 2, 'assets/covers/28.jpg'),
('Api Sejarah', 'Ahmad Mansur Suryanegara', 'Salamadani', 2009, 5, 2, 'assets/covers/29.jpg'),
('Kuasa Ramalan', 'Peter Carey', 'Gramedia Pustaka Utama', 2007, 5, 2, NULL),
('Psikologi Pendidikan', 'John W. Santrock', 'Kencana', 2011, 6, 3, 'assets/covers/31.jpg'),
('Pendidikan Karakter', 'Doni Koesoema', 'Grasindo', 2010, 6, 2, NULL),
('Tafsir Al-Mishbah', 'M. Quraish Shihab', 'Lentera Hati', 2000, 7, 2, NULL),
('One Piece', 'Eiichiro Oda', 'Elex Media Komputindo', 1997, 8, 5, 'assets/covers/34.jpg'),
('Steve Jobs', 'Walter Isaacson', 'Bentang Pustaka', 2011, 9, 2, 'assets/covers/35.jpg'),
('The Intelligent Investor', 'Benjamin Graham', 'Gramedia Pustaka Utama', 1949, 10, 2, 'assets/covers/36.jpg'),
('Pengantar Hukum Indonesia', 'C.S.T. Kansil', 'Balai Pustaka', 1989, 11, 2, 'assets/covers/37.jpg'),
('Why We Sleep', 'Matthew Walker', 'Gramedia Pustaka Utama', 2017, 12, 2, 'assets/covers/38.jpg'),
('The Blue Zones', 'Dan Buettner', 'Gramedia Pustaka Utama', 2008, 12, 2, 'assets/covers/39.jpg'),
('Ronggeng Dukuh Paruk', 'Ahmad Tohari', 'Gramedia Pustaka Utama', 1982, 13, 3, 'assets/covers/40.jpg'),
('Tenggelamnya Kapal Van Der Wijck', 'Hamka', 'Balai Pustaka', 1939, 13, 2, 'assets/covers/41.jpg'),
('The Design of Everyday Things', 'Don Norman', 'Basic Books', 1988, 14, 2, 'assets/covers/42.jpg'),
('Ways of Seeing', 'John Berger', 'Penguin Books', 1972, 14, 2, 'assets/covers/43.jpg'),
('Meditations', 'Marcus Aurelius', 'Gramedia Pustaka Utama', 180, 15, 2, 'assets/covers/44.jpg'),
('Thus Spoke Zarathustra', 'Friedrich Nietzsche', 'Gramedia Pustaka Utama', 1883, 15, 2, 'assets/covers/45.jpg'),
('Man''s Search for Meaning', 'Viktor E. Frankl', 'Noura Books', 1946, 16, 3, 'assets/covers/46.jpg'),
('The Psychology of Money', 'Morgan Housel', 'Baca', 2020, 16, 3, 'assets/covers/47.jpg'),
('Harry Potter dan Batu Bertuah', 'J.K. Rowling', 'Gramedia Pustaka Utama', 1997, 17, 4, NULL),
('Charlotte''s Web', 'E.B. White', 'Gramedia Pustaka Utama', 1952, 17, 3, 'assets/covers/49.jpg'),
('Kamus Inggris-Indonesia', 'John M. Echols', 'Gramedia Pustaka Utama', 1975, 18, 2, 'assets/covers/50.jpg');

INSERT INTO anggota (id, nomor_anggota, nama, telepon, alamat) VALUES
(1, 'AG-001', 'Akhmad Maulana Fadil', NULL, NULL),
(2, 'AG-002', 'Ariel Modjo Satriawan', NULL, NULL),
(3, 'AG-003', 'Artha Mauludani', NULL, NULL),
(4, 'AG-004', 'Azacky Habibilah Syahlan', NULL, NULL),
(5, 'AG-005', 'Rayhan Numa Shaquille Then', NULL, NULL),
(6, 'AG-006', 'Abdul Hafizh Ar Rasyid', NULL, NULL),
(7, 'AG-007', 'Aditya Eka Purnama', NULL, NULL),
(8, 'AG-008', 'Bagas Afrizal', NULL, NULL),
(9, 'AG-009', 'Syaifa Maulana', NULL, NULL),
(10, 'AG-010', 'Zulkifli', NULL, NULL),
(11, 'AG-011', 'Gifari Arliansyah', NULL, NULL),
(12, 'AG-012', 'Haikal Ammánu', NULL, NULL),
(13, 'AG-013', 'Kaka Aditya Akbar Nur', NULL, NULL),
(14, 'AG-014', 'Rafi Hibban Hafizh', NULL, NULL),
(15, 'AG-015', 'Ridwan Abdillah', NULL, NULL),
(16, 'AG-016', 'Fabian Jason Song', NULL, NULL),
(17, 'AG-017', 'Mochamad Fachriz Azis Wantah', NULL, NULL),
(18, 'AG-018', 'Mohamad Taufik Wibowo', NULL, NULL),
(19, 'AG-019', 'Muhammad Sabilul Hikam Azzuhrie', NULL, NULL),
(20, 'AG-020', 'Rama Nittia Khadifa', NULL, NULL),
(21, 'AG-021', 'Demas Sandy Fratama', NULL, NULL),
(22, 'AG-022', 'Muhamad Wildan', NULL, NULL),
(23, 'AG-023', 'Nicholas', NULL, NULL),
(24, 'AG-024', 'Rama Achmad Fadillah', NULL, NULL),
(25, 'AG-025', 'Willy Saputro', NULL, NULL),
(26, 'AG-026', 'M. Dwi Reza Maulana', NULL, NULL),
(27, 'AG-027', 'Miftahul Hidayatullah', NULL, NULL),
(28, 'AG-028', 'Muhammad Rizki Asyakur', NULL, NULL),
(29, 'AG-029', 'Rivaldi', NULL, NULL),
(30, 'AG-030', 'Riyan Hidayat', NULL, NULL);

INSERT INTO peminjaman (id, anggota_id, buku_id, tanggal_pinjam, tanggal_jatuh_tempo, tanggal_kembali, status, denda) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY),  DATE_ADD(CURDATE(), INTERVAL 5 DAY),  NULL, 'dipinjam', 0),
(2, 4, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY),  NULL, 'dipinjam', 0),
(3, 2, 4, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY),  DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'dikembalikan', 2000);

-- Akun demo: admin/admin123, pustakawan/pustaka123, anggota/anggota123
INSERT INTO users (id, name, username, password, role_id, anggota_id) VALUES
(1, 'Administrator', 'admin', '$6$7NbvY7CApmHhbT/s$XhsnHsRQHIhvpbcpNtHEghM2i5GfQQTsPi303M3HU2Z4Xb8Wp5LR77VW62XT0D5Nr8cvA.iTyA/ZscbGejsry1', 1, NULL),
(2, 'Sari Pustakawan', 'pustakawan', '$6$VMoAGwY9Ut8In.vk$CqNVS0g/a/9nQz2jGZt.1ACH0FDmYSbyfoZ5PMzlkwkxy0.E4PsoTxbjlQPKsrrbGfkOKN3VUdrONWOWODd040', 2, NULL),
(3, 'Akhmad Maulana Fadil', 'anggota', '$6$MSyJpudoIjFowM/k$750kvYVURI1.wyi42b8Xw2UGHsV59R.EA9t0ikrYwUSJM.F5WKm4kyRj7Le2VytiizvSTv7TJFnMOBfdwT0hE/', 3, 1);
