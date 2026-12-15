<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

/**
 * Load key=value pairs from a local .env file without overriding real env vars.
 */
function load_env_file(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if ($key === '') {
            continue;
        }
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }
        if (getenv($key) === false) {
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
        }
    }
}

function env_value(string $key, string $default = ''): string
{
    $val = getenv($key);
    return ($val === false) ? $default : (string) $val;
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function get_db_connection(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    load_env_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $host = env_value('DB_HOST', 'localhost');
    $user = env_value('DB_USER', 'root');
    $pass = env_value('DB_PASS', '');
    $name = env_value('DB_NAME', 'db_laundry');
    $port = (int) env_value('DB_PORT', '3306');

    try {
        $conn = mysqli_init();
        if ($conn === false) {
            throw new RuntimeException('Gagal menginisialisasi koneksi database.');
        }
        $conn->real_connect($host, $user, $pass, $name, $port);
        $conn->set_charset('utf8mb4');
    } catch (Throwable $e) {
        http_response_code(500);
        exit('Koneksi ke database gagal. Periksa konfigurasi database pada file .env.');
    }

    return $conn;
}

function require_role(string $role): mysqli
{
    start_secure_session();

    if (empty($_SESSION['role']) || $_SESSION['role'] !== $role) {
        header('Location: ../index.php');
        exit;
    }

    return get_db_connection();
}

function is_outlet_scoped_role(): bool
{
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['kasir', 'owner'], true);
}

function current_outlet_id(): ?int
{
    if (!isset($_SESSION['outlet_id']) || $_SESSION['outlet_id'] === '' || $_SESSION['outlet_id'] === null) {
        return null;
    }
    return (int) $_SESSION['outlet_id'];
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function is_valid_csrf(?string $submitted): bool
{
    start_secure_session();
    if (!is_string($submitted) || $submitted === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals((string) $_SESSION['csrf_token'], $submitted);
}

function verify_csrf_or_redirect(string $redirectTo): void
{
    $submitted = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_valid_csrf($submitted)) {
        set_flash('danger', 'Permintaan tidak valid atau sesi form telah kedaluwarsa. Silakan coba lagi.');
        redirect_to($redirectTo);
    }
}

function set_flash(string $type, string $message): void
{
    start_secure_session();
    $allowed = ['success', 'danger', 'warning', 'info'];
    $_SESSION['flash'] = [
        'type' => in_array($type, $allowed, true) ? $type : 'info',
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    start_secure_session();
    if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function redirect_to(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/**
 * Verify bcrypt/argon2 hashes, with one-time transparent upgrade for legacy MD5 seed rows.
 */
function verify_and_upgrade_password(mysqli $conn, array $user, string $plainPassword): bool
{
    $stored = (string) ($user['password'] ?? '');
    if ($stored === '' || $plainPassword === '') {
        return false;
    }

    if (password_verify($plainPassword, $stored)) {
        if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
            $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE user SET password = ? WHERE id_user = ?');
            $userId = (int) $user['id_user'];
            $stmt->bind_param('si', $newHash, $userId);
            $stmt->execute();
            $stmt->close();
        }
        return true;
    }

    // Legacy 32-char hex MD5 migration path for existing local databases.
    if (preg_match('/^[a-f0-9]{32}$/i', $stored) === 1 && hash_equals(strtolower($stored), md5($plainPassword))) {
        $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE user SET password = ? WHERE id_user = ?');
        $userId = (int) $user['id_user'];
        $stmt->bind_param('si', $newHash, $userId);
        $stmt->execute();
        $stmt->close();
        return true;
    }

    return false;
}

function hitung_total_transaksi(
    float $hargaPaket,
    float $qty,
    float $biayaTambahan = 0.0,
    float $diskonPersen = 0.0,
    float $pajak = 0.0
): float {
    if ($hargaPaket < 0 || $qty <= 0) {
        throw new InvalidArgumentException('Harga paket tidak valid atau jumlah harus lebih dari 0.');
    }
    if ($biayaTambahan < 0 || $pajak < 0) {
        throw new InvalidArgumentException('Biaya tambahan dan pajak tidak boleh negatif.');
    }
    if ($diskonPersen < 0 || $diskonPersen > 100) {
        throw new InvalidArgumentException('Diskon harus berada di antara 0 sampai 100 persen.');
    }

    $subtotal = $hargaPaket * $qty;
    $potongan = $subtotal * ($diskonPersen / 100.0);
    $total = ($subtotal - $potongan) + $biayaTambahan + $pajak;

    return round(max(0.0, $total), 2);
}

function format_rupiah(mixed $amount): string
{
    $value = is_numeric($amount) ? (float) $amount : 0.0;
    return 'Rp ' . number_format($value, 0, ',', '.');
}

function nama_bulan_id(int $month): string
{
    $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
    return $bulan[$month] ?? '';
}

function nama_hari_id(int $dayOfWeek): string
{
    $hari = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];
    return $hari[$dayOfWeek] ?? '';
}

function format_tanggal_id(?DateTimeInterface $date = null): string
{
    $dt = $date ?? new DateTimeImmutable('now');
    $hari = nama_hari_id((int) $dt->format('w'));
    $tanggal = $dt->format('d');
    $bulan = nama_bulan_id((int) $dt->format('n'));
    $tahun = $dt->format('Y');
    return sprintf('%s, %s %s %s', $hari, $tanggal, $bulan, $tahun);
}

function generate_invoice_code(): string
{
    return 'CLN' . date('YmdHis') . str_pad((string) random_int(0, 99), 2, '0', STR_PAD_LEFT);
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Administrator',
        'kasir' => 'Kasir',
        'owner' => 'Owner',
        default => ucfirst($role),
    };
}
