<?php

require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/auth.php';
requirePermission($pdo, 'dashboard.view');

$user = currentUser();
$punyaAnggota = isRole('Anggota') && !empty($user['anggota_id']);
$paramsAnggota = $punyaAnggota ? [(int) $user['anggota_id']] : [];

$title = $punyaAnggota ? 'Pinjaman Saya' : 'Meja Pustakawan';
$subtitle = tglIndo(date('Y-m-d'));

$totalBuku    = (int) $pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn();
$totalAnggota = (int) $pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();
$pinjamAktif  = (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam' AND tanggal_kembali IS NULL")->fetchColumn();
$terlambat    = (int) $pdo->query(
    "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam' AND tanggal_kembali IS NULL AND tanggal_jatuh_tempo < CURDATE()"
)->fetchColumn();
$totalDenda   = (int) $pdo->query('SELECT COALESCE(SUM(denda),0) FROM peminjaman')->fetchColumn();

if ($punyaAnggota) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE anggota_id = ? AND status = 'dipinjam' AND tanggal_kembali IS NULL");
    $stmt->execute([(int) $user['anggota_id']]);
    $pinjamAktif = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE anggota_id = ? AND status = 'dipinjam' AND tanggal_kembali IS NULL AND tanggal_jatuh_tempo < CURDATE()");
    $stmt->execute([(int) $user['anggota_id']]);
    $terlambat = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE anggota_id = ?');
    $stmt->execute([(int) $user['anggota_id']]);
    $totalDenda = (int) $stmt->fetchColumn();
}

$dendaBerjalan = (int) $pdo->query(
    'SELECT COALESCE(SUM(DATEDIFF(CURDATE(), tanggal_jatuh_tempo) * ' . DENDA_PER_HARI . '),0) FROM peminjaman WHERE status = \'dipinjam\' AND tanggal_kembali IS NULL AND tanggal_jatuh_tempo < CURDATE()'
    . ($punyaAnggota ? ' AND anggota_id = ' . (int) $user['anggota_id'] : '')
)->fetchColumn();

$baseSelect = 'SELECT p.*, a.nama AS nama_anggota, b.judul AS judul_buku
     FROM peminjaman p
     JOIN anggota a ON a.id = p.anggota_id
     JOIN buku b ON b.id = p.buku_id';

$stmt = $pdo->prepare($baseSelect . ' WHERE p.status = \'dipinjam\' AND p.tanggal_kembali IS NULL AND p.tanggal_jatuh_tempo = CURDATE()'
    . ($punyaAnggota ? ' AND p.anggota_id = ?' : '') . ' ORDER BY a.nama LIMIT 5');
$stmt->execute($paramsAnggota);
$hariIni = $stmt->fetchAll();
$hariIniTotal = (int) $pdo->query(
    'SELECT COUNT(*) FROM peminjaman WHERE status = \'dipinjam\' AND tanggal_kembali IS NULL AND tanggal_jatuh_tempo = CURDATE()'
    . ($punyaAnggota ? ' AND anggota_id = ' . (int) $user['anggota_id'] : '')
)->fetchColumn();

$stmt = $pdo->prepare($baseSelect . ' WHERE p.status = \'dipinjam\' AND p.tanggal_kembali IS NULL AND p.tanggal_jatuh_tempo < CURDATE()'
    . ($punyaAnggota ? ' AND p.anggota_id = ?' : '') . ' ORDER BY p.tanggal_jatuh_tempo ASC LIMIT 5');
$stmt->execute($paramsAnggota);
$terlambatList = $stmt->fetchAll();

$stmt = $pdo->prepare($baseSelect . ' WHERE p.status = \'dipinjam\' AND p.tanggal_kembali IS NULL'
    . ($punyaAnggota ? ' AND p.anggota_id = ?' : '') . ' ORDER BY p.tanggal_pinjam DESC, p.created_at DESC LIMIT 5');
$stmt->execute($paramsAnggota);
$baruDipinjam = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT p.*, a.nama AS nama_anggota, a.nomor_anggota, b.judul AS judul_buku, b.stok AS stok_buku,
      (SELECT COUNT(*) FROM peminjaman x WHERE x.anggota_id = p.anggota_id AND x.status = 'dipinjam' AND x.tanggal_kembali IS NULL) AS pinjam_aktif,
      (SELECT COUNT(*) FROM peminjaman x WHERE x.anggota_id = p.anggota_id AND x.status = 'dipinjam' AND x.tanggal_kembali IS NULL AND x.tanggal_jatuh_tempo < CURDATE()) AS terlambat_aktif,
      (SELECT COALESCE(SUM(x.denda),0) FROM peminjaman x WHERE x.anggota_id = p.anggota_id) AS total_denda
     FROM peminjaman p
     JOIN anggota a ON a.id = p.anggota_id
     JOIN buku b ON b.id = p.buku_id
     WHERE p.status = 'menunggu'"
    . ($punyaAnggota ? ' AND p.anggota_id = ?' : '') . ' ORDER BY p.created_at ASC');
$stmt->execute($paramsAnggota);
$menunggu = $stmt->fetchAll();

$pengajuanSaya = [];
if ($punyaAnggota) {
    $stmt = $pdo->prepare(
        "SELECT p.*, b.judul AS judul_buku FROM peminjaman p
         JOIN buku b ON b.id = p.buku_id
         WHERE p.anggota_id = ? AND p.status IN ('menunggu','ditolak')
         ORDER BY p.created_at DESC LIMIT 5"
    );
    $stmt->execute([(int) $user['anggota_id']]);
    $pengajuanSaya = $stmt->fetchAll();
}

$jatuhTempoSegera = [];
if ($punyaAnggota) {
    $stmt = $pdo->prepare(
        "SELECT b.judul AS judul_buku, p.tanggal_jatuh_tempo FROM peminjaman p
         JOIN buku b ON b.id = p.buku_id
         WHERE p.anggota_id = ? AND p.status = 'dipinjam' AND p.tanggal_kembali IS NULL
           AND p.tanggal_jatuh_tempo IN (DATE_ADD(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 2 DAY))
         ORDER BY p.tanggal_jatuh_tempo ASC"
    );
    $stmt->execute([(int) $user['anggota_id']]);
    $jatuhTempoSegera = $stmt->fetchAll();
}

$terpopuler = $pdo->query(
    "SELECT b.judul, b.penulis, COUNT(*) AS jml FROM peminjaman p
     JOIN buku b ON b.id = p.buku_id
     WHERE p.status IN ('dipinjam','dikembalikan')
     GROUP BY b.id, b.judul, b.penulis ORDER BY jml DESC, b.judul ASC LIMIT 5"
)->fetchAll();

$jam = (int) date('G');
$sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 19 ? 'Selamat sore' : 'Selamat malam'));
$namaDepan = explode(' ', trim($user['name']))[0];
if ($punyaAnggota) {
    $ringkasan = $terlambat > 0
        ? "Kamu meminjam {$pinjamAktif} buku, {$terlambat} terlambat dengan denda " . rupiah($dendaBerjalan) . '.'
        : "Kamu meminjam {$pinjamAktif} buku, tidak ada yang terlambat.";
} else {
    $bagian = [];
    if ($terlambat > 0) $bagian[] = "{$terlambat} buku terlambat (denda " . rupiah($dendaBerjalan) . ')';
    if ($hariIniTotal > 0) $bagian[] = "{$hariIniTotal} buku jatuh tempo hari ini";
    $ringkasan = $bagian ? 'Hari ini: ' . implode(', ', $bagian) . '.' : 'Hari ini tidak ada yang jatuh tempo atau terlambat.';
}

$rak = $pdo->query('SELECT b.judul, k.id AS kategori_id, k.nama AS kategori FROM buku b JOIN kategori k ON k.id = b.kategori_id ORDER BY b.judul LIMIT 20')->fetchAll();
$kategoriList = $pdo->query('SELECT k.id, k.nama, COUNT(b.id) AS jml FROM kategori k LEFT JOIN buku b ON b.kategori_id = k.id GROUP BY k.id, k.nama ORDER BY k.nama')->fetchAll();
$warnaRak = ['Fiksi' => 'hijau', 'Non-Fiksi' => 'tinta', 'Teknologi' => 'kuning', 'Sains' => 'bata', 'Sejarah' => 'hijau', 'Pendidikan' => 'tinta', 'Agama' => 'kuning', 'Komik' => 'bata', 'Biografi' => 'hijau', 'Ekonomi' => 'tinta', 'Hukum' => 'kuning', 'Kesehatan' => 'bata', 'Sastra' => 'hijau', 'Seni' => 'tinta', 'Filsafat' => 'kuning', 'Psikologi' => 'bata', 'Anak-anak' => 'hijau', 'Referensi' => 'tinta'];

require __DIR__ . '/includes/header.php';
?>

<p class="sapa"><?= $sapaan ?>, <strong><?= e($namaDepan) ?></strong>. <?= e($ringkasan) ?></p>

<?php if ($punyaAnggota && !empty($jatuhTempoSegera)): ?>
<div class="alert alert-warning">
    <strong><i class="bi bi-alarm"></i> Pengingat jatuh tempo:</strong>
    <?php foreach ($jatuhTempoSegera as $row): ?>
        <br><?= e($row['judul_buku']) ?>, jatuh tempo <?= tglIndo($row['tanggal_jatuh_tempo']) ?>.
    <?php endforeach; ?>
    Segera kembalikan supaya tidak kena denda.
</div>
<?php endif; ?>

<div class="desk">
    <section class="card desk-col">
        <div class="card-header">Kembali hari ini <span class="desk-count"><?= $hariIniTotal ?></span></div>
        <div class="card-body">
            <?php if (empty($hariIni)): ?>
                <p class="desk-empty"><i class="bi bi-check-circle"></i> Tidak ada buku yang jatuh tempo hari ini.</p>
            <?php else: ?>
                <?php foreach ($hariIni as $row): ?>
                <div class="desk-row">
                    <div class="desk-row-main">
                        <strong><?= e($punyaAnggota ? $row['judul_buku'] : $row['nama_anggota']) ?></strong>
                        <span class="desk-book"><?= e($punyaAnggota ? 'Jatuh tempo hari ini' : $row['judul_buku']) ?></span>
                    </div>
                    <?php if (!$punyaAnggota): ?>
                        <a href="<?= url('/pengembalian/index.php') ?>" class="btn btn-sm btn-outline-secondary">Proses</a>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php if ($hariIniTotal > count($hariIni)): ?>
                    <a href="<?= url('/pengembalian/index.php') ?>" class="desk-more">Lihat semua (<?= $hariIniTotal ?>)</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="card desk-col<?= $terlambat > 0 ? ' desk-col-hot' : '' ?>">
        <div class="card-header">Terlambat <span class="desk-count"><?= $terlambat ?></span></div>
        <div class="card-body">
            <?php if (empty($terlambatList)): ?>
                <p class="desk-empty"><i class="bi bi-check-circle"></i> Tidak ada yang terlambat. Semua kembali tepat waktu.</p>
            <?php else: ?>
                <?php foreach ($terlambatList as $row): $dendaRow = hitungDenda($row['tanggal_jatuh_tempo'], date('Y-m-d')); ?>
                <div class="desk-row slip">
                    <div class="desk-row-main">
                        <strong><?= e($punyaAnggota ? $row['judul_buku'] : $row['nama_anggota']) ?></strong>
                        <?php if (!$punyaAnggota): ?>
                            <span class="desk-book"><?= e($row['judul_buku']) ?></span>
                        <?php endif; ?>
                        <span class="desk-book">Jatuh tempo <?= tglIndo($row['tanggal_jatuh_tempo']) ?></span>
                    </div>
                    <span class="desk-meta"><span class="denda"><?= rupiah($dendaRow) ?></span></span>
                </div>
                <?php endforeach; ?>
                <a href="<?= url('/peminjaman/index.php') ?>?status=terlambat" class="desk-more">Lihat semua yang terlambat</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="card desk-col">
        <div class="card-header"><?= $punyaAnggota ? 'Sedang dipinjam' : 'Baru dipinjam' ?> <span class="desk-count"><?= $pinjamAktif ?></span></div>
        <div class="card-body">
            <?php if (empty($baruDipinjam)): ?>
                <p class="desk-empty"><?= $punyaAnggota ? 'Kamu tidak sedang meminjam buku.' : 'Belum ada peminjaman aktif.' ?></p>
                <?php if (!$punyaAnggota && can($pdo, 'peminjaman.create')): ?>
                    <p><a href="<?= url('/peminjaman/tambah.php') ?>" class="btn btn-primary btn-sm">Tambah Peminjaman</a></p>
                <?php endif; ?>
            <?php else: ?>
                <?php foreach ($baruDipinjam as $row): ?>
                <div class="desk-row">
                    <div class="desk-row-main">
                        <strong><?= e($punyaAnggota ? $row['judul_buku'] : $row['nama_anggota']) ?></strong>
                        <span class="desk-book"><?= e($punyaAnggota ? 'Jatuh tempo ' . tglIndo($row['tanggal_jatuh_tempo']) : $row['judul_buku']) ?></span>
                    </div>
                    <span class="desk-meta"><?= tglIndo($row['tanggal_pinjam']) ?></span>
                </div>
                <?php endforeach; ?>
                <a href="<?= url('/peminjaman/index.php') ?>" class="desk-more">Lihat semua</a>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php if (!$punyaAnggota && can($pdo, 'peminjaman.validasi')): ?>
<section class="card mb-4">
    <div class="card-header"><i class="bi bi-inbox"></i> Menunggu persetujuan <span class="desk-count"><?= count($menunggu) ?></span></div>
    <div class="card-body p-0">
        <?php if (empty($menunggu)): ?>
            <div class="empty-state"><p>Tidak ada pengajuan menunggu persetujuan.</p></div>
        <?php else: ?>
        <table class="table table-striped mb-0">
            <thead><tr><th>Anggota</th><th>Buku</th><th>Diajukan</th><th>Cek</th><th>Keputusan</th></tr></thead>
            <tbody>
            <?php foreach ($menunggu as $row): ?>
                <?php
                $blokir = [];
                if ((int) $row['stok_buku'] <= 0) $blokir[] = 'Stok habis';
                if ((int) $row['terlambat_aktif'] > 0) $blokir[] = 'Punya pinjaman terlambat';
                if ((int) $row['pinjam_aktif'] >= MAX_PINJAM_AKTIF) $blokir[] = 'Sudah meminjam ' . MAX_PINJAM_AKTIF . ' buku';
                ?>
                <tr>
                    <td><?= e($row['nama_anggota']) ?><br><small class="text-muted"><?= e($row['nomor_anggota']) ?></small></td>
                    <td><?= e($row['judul_buku']) ?></td>
                    <td><?= tglIndo($row['created_at']) ?></td>
                    <td>
                        <small class="text-muted">Stok <?= (int) $row['stok_buku'] ?>, pinjam aktif <?= (int) $row['pinjam_aktif'] ?>/<?= MAX_PINJAM_AKTIF ?>, denda <?= rupiah($row['total_denda']) ?></small>
                        <?php if ($blokir): ?><br><span class="denda"><?= e(implode('; ', $blokir)) ?></span><?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= url('/peminjaman/validasi.php') ?>" class="d-flex gap-1">
                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <input type="text" name="alasan" class="form-control form-control-sm" style="width: 170px;" placeholder="Alasan (wajib jika ditolak)">
                            <button type="submit" name="aksi" value="setujui" class="btn btn-sm btn-success"<?= $blokir ? ' disabled' : '' ?>><i class="bi bi-check-lg"></i> Setujui</button>
                            <button type="submit" name="aksi" value="tolak" class="btn btn-sm btn-danger"><i class="bi bi-x-lg"></i> Tolak</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($punyaAnggota && !empty($pengajuanSaya)): ?>
<section class="card mb-4">
    <div class="card-header"><i class="bi bi-send"></i> Pengajuan saya</div>
    <div class="card-body p-0">
        <table class="table table-striped mb-0">
            <thead><tr><th>Buku</th><th>Diajukan</th><th>Status</th><th>Catatan</th></tr></thead>
            <tbody>
            <?php foreach ($pengajuanSaya as $row): $st = statusPeminjaman($row); ?>
                <tr>
                    <td><?= e($row['judul_buku']) ?></td>
                    <td><?= tglIndo($row['created_at']) ?></td>
                    <td><span class="stamp stamp-<?= $st['class'] ?>"><?= $st['label'] ?></span></td>
                    <td><?= $row['status'] === 'ditolak' ? e($row['alasan_tolak'] ?? '-') : '<small class="text-muted">Menunggu persetujuan pustakawan.</small>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<div class="row mb-4">
    <section class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-journal-text"></i> Peraturan Peminjaman</div>
            <div class="card-body">
                <ul class="mb-0">
                    <li>Maksimal <?= MAX_PINJAM_AKTIF ?> buku aktif dalam satu waktu.</li>
                    <li>Lama pinjam <?= LAMA_PINJAM_HARI ?> hari, dihitung dari tanggal persetujuan.</li>
                    <li>Denda keterlambatan <?= rupiah(DENDA_PER_HARI) ?> per hari.</li>
                    <li>Pengajuan pinjam harus divalidasi pustakawan sebelum buku resmi dipinjam.</li>
                </ul>
            </div>
        </div>
    </section>
    <section class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bar-chart"></i> Buku Paling Sering Dipinjam</div>
            <div class="card-body">
                <?php if (empty($terpopuler)): ?>
                    <p class="desk-empty">Belum ada peminjaman.</p>
                <?php else: ?>
                    <ol class="mb-0">
                        <?php foreach ($terpopuler as $b): ?>
                        <li><?= e($b['judul']) ?> <small class="text-muted"><?= e($b['penulis']) ?> (<?= (int) $b['jml'] ?>x dipinjam)</small></li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<section class="rak">
    <h2 class="rak-title">Rak buku</h2>
    <div class="rak-chips">
        <button type="button" class="rak-chip aktif" data-kat="semua">Semua <span class="rak-count"><?= $totalBuku ?></span></button>
        <?php foreach ($kategoriList as $k): $kelas = $warnaRak[$k['nama']] ?? 'tinta'; ?>
        <button type="button" class="rak-chip" data-kat="<?= (int) $k['id'] ?>"><span class="rak-dot dot-<?= $kelas ?>"></span><?= e($k['nama']) ?> <span class="rak-count"><?= (int) $k['jml'] ?></span></button>
        <?php endforeach; ?>
    </div>
    <div class="rak-spines">
        <?php foreach ($rak as $i => $b): $kelas = $warnaRak[$b['kategori']] ?? 'tinta'; ?>
        <a href="<?= url('/buku/index.php') ?>?kategori=<?= (int) $b['kategori_id'] ?>" class="spine spine-<?= $kelas ?>" data-kat="<?= (int) $b['kategori_id'] ?>" style="--tinggi: <?= 118 + ($i % 3) * 14 ?>px" title="<?= e($b['judul']) ?>">
            <span><?= e(potong($b['judul'], 20)) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <p id="rak-empty" class="rak-empty" style="display: none;">Belum ada buku di kategori ini.</p>
    <div class="rak-line"></div>
    <a id="rak-link" class="rak-link" href="<?= url('/buku/index.php') ?>">Lihat di Data Buku <i class="bi bi-arrow-right"></i></a>
</section>
<script>
(function () {
    var chips = document.querySelectorAll('.rak-chip');
    var spines = document.querySelectorAll('.rak-spines .spine');
    var empty = document.getElementById('rak-empty');
    var link = document.getElementById('rak-link');
    var dasar = '<?= url('/buku/index.php') ?>';
    function pilih(kat) {
        var ada = false;
        spines.forEach(function (s) {
            var cocok = kat === 'semua' || s.dataset.kat === kat;
            s.style.display = cocok ? '' : 'none';
            if (cocok) ada = true;
        });
        empty.style.display = ada ? 'none' : '';
        link.href = kat === 'semua' ? dasar : dasar + '?kategori=' + kat;
        chips.forEach(function (c) { c.classList.toggle('aktif', c.dataset.kat === kat); });
    }
    chips.forEach(function (c) { c.addEventListener('click', function () { pilih(c.dataset.kat); }); });
})();
</script>

<p class="desk-totals text-muted">
    <?php if ($punyaAnggota): ?>
        Koleksi <?= $totalBuku ?> buku. Kamu meminjam <?= $pinjamAktif ?> buku, <?= $terlambat ?> terlambat, total denda <?= rupiah($totalDenda) ?>.
    <?php else: ?>
        Koleksi <?= $totalBuku ?> buku, <?= $totalAnggota ?> anggota, <?= $pinjamAktif ?> sedang dipinjam, <?= $terlambat ?> terlambat.
    <?php endif; ?>
</p>

<?php require __DIR__ . '/includes/footer.php'; ?>
