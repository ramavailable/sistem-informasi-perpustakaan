<?php

session_start();

$__docRoot = '';
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $__rp = realpath($_SERVER['DOCUMENT_ROOT']);
    if ($__rp !== false) {
        $__docRoot = str_replace('\\', '/', $__rp);
    }
}
$__appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
if (!defined('BASE_PATH')) {
    define('BASE_PATH', ($__docRoot !== '' && strpos($__appRoot, $__docRoot) === 0)
        ? substr($__appRoot, strlen($__docRoot)) : '');
}

function url($path)
{
    if ($path === '' || $path[0] !== '/') {
        return BASE_PATH . '/' . ltrim($path, '/');
    }
    return BASE_PATH . $path;
}

function e($str)
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

function potong($teks, $batas)
{
    $teks = (string) $teks;
    if (mb_strlen($teks) <= $batas) {
        return $teks;
    }
    $pendek = mb_substr($teks, 0, $batas);
    $spasi = mb_strrpos($pendek, ' ');
    if ($spasi !== false && $spasi > 0) {
        $pendek = mb_substr($pendek, 0, $spasi);
    }
    return $pendek . '…';
}

function redirect($url)
{
    if (strpos($url, '/') === 0) {
        $url = url($url);
    }
    header('Location: ' . $url);
    exit;
}

function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash()
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function currentUser()
{
    return $_SESSION['user'] ?? null;
}

function requireLogin()
{
    if (!currentUser()) {
        setFlash('warning', 'Login dulu.');
        redirect('/login.php');
    }
}

function userPermissions(PDO $pdo)
{
    static $cache = [];
    $user = currentUser();
    if (!$user) {
        return [];
    }
    $key = (int) $user['role_id'];
    if (!isset($cache[$key])) {
        $stmt = $pdo->prepare(
            'SELECT p.name FROM permissions p
             JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = ?'
        );
        $stmt->execute([$key]);
        $cache[$key] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    return $cache[$key];
}

function can(PDO $pdo, $permission)
{
    return in_array($permission, userPermissions($pdo), true);
}

function requirePermission(PDO $pdo, $permission)
{
    requireLogin();
    if (!can($pdo, $permission)) {
        http_response_code(403);
        $title = 'Akses Ditolak';
        require __DIR__ . '/header.php';
        echo '<div class="alert alert-danger"><h4 class="alert-heading">Akses Ditolak (403)</h4>'
            . '<p>Role kamu (<strong>' . e(currentUser()['role_name']) . '</strong>) tidak punya izin '
            . '"<code>' . e($permission) . '</code>". Hubungi admin.</p>'
            . '<a href="' . url('/dashboard.php') . '" class="btn btn-primary">Kembali ke Dashboard</a></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

function isRole($roleName)
{
    $user = currentUser();
    return $user && $user['role_name'] === $roleName;
}

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf()
{
    $kirim = $_POST['csrf_token'] ?? '';
    return $kirim !== '' && hash_equals($_SESSION['csrf_token'] ?? '', $kirim);
}

function tglIndo($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($tanggal);
    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function rupiah($angka)
{
    return 'Rp' . number_format((int) $angka, 0, ',', '.');
}

function hitungDenda($tanggalJatuhTempo, $tanggalKembali)
{
    $due = new DateTime($tanggalJatuhTempo);
    $ret = new DateTime($tanggalKembali);
    if ($ret <= $due) {
        return 0;
    }
    $hari = (int) $due->diff($ret)->format('%a');
    return $hari * DENDA_PER_HARI;
}

function statusPeminjaman($row)
{
    if (($row['status'] ?? '') === 'menunggu') {
        return ['label' => 'Menunggu', 'class' => 'primary'];
    }
    if (($row['status'] ?? '') === 'ditolak') {
        return ['label' => 'Ditolak', 'class' => 'danger'];
    }
    if (!empty($row['tanggal_kembali'])) {
        return ['label' => 'Dikembalikan', 'class' => 'success'];
    }
    if (date('Y-m-d') > $row['tanggal_jatuh_tempo']) {
        return ['label' => 'Terlambat', 'class' => 'danger'];
    }
    return ['label' => 'Dipinjam', 'class' => 'primary'];
}
