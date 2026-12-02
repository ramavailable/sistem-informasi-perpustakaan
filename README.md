# Ruang Baca Pamulang - Sistem Informasi Perpustakaan

Aplikasi web buat ngelola perpustakaan: data buku, anggota, peminjaman, pengembalian, sama denda.

Dibuat buat UAS, S1 Teknik Informatika, Universitas Pamulang.

Nama: RAMA NITTIA KHADIFA
NIM: 231011403642
Kelas: 07TPLE004

Bahasa antarmuka: Indonesia.

## Teknologi

- PHP Native + PDO MySQL
- MySQL / MariaDB
- Bootstrap 5 (CDN) + Bootstrap Icons
- Login pakai PHP Session, password pakai password_hash / password_verify

## Fitur

- Dashboard: total buku, anggota, peminjaman aktif, yang terlambat, sama total denda
- Data Buku (CRUD): judul, penulis, penerbit, tahun, kategori, stok, cover, sama pencarian
- Data Anggota (CRUD): nama, nomor anggota otomatis (AG-001, AG-002, ...), telepon, alamat
- Peminjaman (CRUD): anggota, buku yang stoknya ada, tanggal pinjam, jatuh tempo 7 hari, stok berkurang otomatis
- Pengajuan Peminjaman: anggota ngajuin pinjam dari katalog, pustakawan yang setujuin atau nolak. Dicek dulu stoknya, ada pinjaman terlambat atau nggak, sama pinjaman aktifnya udah 3 atau belum.
- Pengembalian: proses kembali + denda otomatis Rp1.000 per hari telat, stok nambah lagi
- Struk Peminjaman: bukti cetak, isinya nama anggota, judul buku, tanggal pinjam, jatuh tempo, tanggal kembali, sama denda
- Denda: ada status Lunas / Belum lunas, pustakawan atau admin bisa nandain udah lunas
- Notifikasi: lonceng di atas halaman, nunjukin notifikasi yang belum dibaca
- Laporan: laporan peminjaman per periode, bisa dicetak
- Pendaftaran Anggota: calon anggota daftar sendiri pakai nomor anggotanya (misal AG-020)
- Ganti Password: user yang udah login bisa ganti password sendiri
- Manajemen User (Admin): tambah / edit / hapus akun, atur role
- Role & Hak Akses (Admin): atur permission tiap role

## Role & Hak Akses

Permission dicek di server tiap halaman pakai fungsi requirePermission(), bukan cuma sembunyiin menu. Kalau nggak punya izin, langsung ditolak halaman 403.

- Admin: bisa semuanya, termasuk ngatur user sama role
- Pustakawan: bisa ngelola buku, anggota, peminjaman, pengembalian, sama laporan
- Anggota: bisa lihat katalog, ngajuin pinjam, sama lihat peminjamannya sendiri

## Akun Demo

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Pustakawan | `pustakawan` | `pustaka123` |
| Anggota | `anggota` | `anggota123` |

Akun Anggota nyambung ke data anggota Akhmad Maulana Fadil (AG-001), jadi dia cuma lihat peminjamannya sendiri.

## Isi Database

- 50 buku, 38 pakai cover gambar, sisanya cover CSS
- 30 anggota (AG-001 sampai AG-030)
- Denda Rp1.000 per hari, maks 3 buku aktif, lama pinjam 7 hari

## Struktur Folder

```
uas-perpustakaan/
├── database.sql            # Skema database + data awal (seed)
├── migrasi.sql             # Untuk database lama
├── README.md               # File ini
└── source/
    ├── index.php           # Redirect ke login / dashboard
    ├── login.php
    ├── logout.php
    ├── register.php        # Pendaftaran anggota
    ├── dashboard.php
    ├── config/
    │   └── database.php    # Pengaturan koneksi database
    ├── includes/
    │   ├── auth.php        # Session, RBAC, helper
    │   ├── header.php      # Layout + sidebar
    │   └── footer.php
    ├── buku/               # CRUD buku: index, tambah, edit, hapus
    ├── anggota/            # CRUD anggota: index, tambah, edit, hapus
    ├── peminjaman/         # CRUD peminjaman: index, tambah, edit, hapus, validasi, ajukan, struk
    ├── pengembalian/       # Proses pengembalian + denda
    ├── notifikasi/         # Daftar notifikasi pengguna
    ├── laporan/            # Laporan peminjaman per periode
    ├── profil/             # Ganti password
    ├── users/              # Manajemen user (Admin)
    └── roles/              # Manajemen role & permission (Admin)
```
