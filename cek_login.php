<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('index.php');
}

verify_csrf_or_redirect('index.php');

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    set_flash('danger', 'Username dan password wajib diisi.');
    redirect_to('index.php');
}

$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$retryAfter = login_rate_limit_check($username, $clientIp);
if ($retryAfter > 0) {
    $minutes = max(1, (int) ceil($retryAfter / 60));
    set_flash('danger', 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . $minutes . ' menit.');
    redirect_to('index.php');
}

$conn = get_db_connection();

$stmt = $conn->prepare('SELECT id_user, nama_user, username, password, outlet_id, role FROM user WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if ($user !== null && verify_and_upgrade_password($conn, $user, $password)) {
    $role = (string) $user['role'];
    if (!in_array($role, ['admin', 'kasir', 'owner'], true)) {
        set_flash('danger', 'Role akun tidak valid.');
        redirect_to('index.php');
    }

    login_rate_limit_clear($username, $clientIp);
    session_regenerate_id(true);
    $_SESSION['role'] = $role;
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['nama_user'] = (string) $user['nama_user'];
    $_SESSION['user_id'] = (int) $user['id_user'];
    $_SESSION['outlet_id'] = $user['outlet_id'] !== null ? (int) $user['outlet_id'] : null;

    redirect_to($role . '/index.php');
}

login_rate_limit_record_failure($username, $clientIp);
set_flash('danger', 'Username atau password salah.');
redirect_to('index.php');
