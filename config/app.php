<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

const LOGIN_RL_WINDOW_SECONDS = 900;
const LOGIN_RL_MAX_ACCOUNT_ATTEMPTS = 5;
const LOGIN_RL_MAX_IP_ATTEMPTS = 20;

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

function env_bool(string $key, bool $default = false): bool
{
    $raw = strtolower(trim(env_value($key, $default ? 'true' : 'false')));
    return in_array($raw, ['1', 'true', 'yes', 'on'], true);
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
    $useSsl = env_bool('DB_SSL', false);
    $sslCa = trim(env_value('DB_SSL_CA', ''));

    try {
        $conn = mysqli_init();
        if ($conn === false) {
            throw new RuntimeException('Gagal menginisialisasi koneksi database.');
        }

        $flags = 0;
        if ($useSsl) {
            $conn->ssl_set(null, null, $sslCa !== '' ? $sslCa : null, null, null);
            $flags = MYSQLI_CLIENT_SSL;
        }

        $conn->real_connect($host, $user, $pass, $name, $port, null, $flags);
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

// shortcut: file-backed rate limiter per host; move to DB/Redis if horizontally scaled
function login_rate_limit_dir(?string $storeDir = null): string
{
    $dir = $storeDir ?? (sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'laundry_login_rl');
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

function login_rate_limit_bucket_path(string $bucketKey, ?string $storeDir = null): string
{
    return login_rate_limit_dir($storeDir) . DIRECTORY_SEPARATOR . hash('sha256', $bucketKey) . '.json';
}

function login_rate_limit_read_bucket(string $path, int $now): array
{
    if (!is_file($path)) {
        return [];
    }
    $fp = @fopen($path, 'rb');
    if ($fp === false) {
        return [];
    }
    $raw = '';
    if (flock($fp, LOCK_SH)) {
        $raw = (string) stream_get_contents($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }

    $cutoff = $now - LOGIN_RL_WINDOW_SECONDS;
    return array_values(array_filter(
        $decoded,
        static fn (mixed $ts): bool => is_int($ts) && $ts > $cutoff
    ));
}

function login_rate_limit_append_bucket(string $path, int $now): void
{
    $fp = @fopen($path, 'c+b');
    if ($fp === false) {
        return;
    }
    if (flock($fp, LOCK_EX)) {
        rewind($fp);
        $raw = (string) stream_get_contents($fp);
        $decoded = json_decode($raw, true);
        $cutoff = $now - LOGIN_RL_WINDOW_SECONDS;
        $entries = is_array($decoded)
            ? array_values(array_filter($decoded, static fn (mixed $ts): bool => is_int($ts) && $ts > $cutoff))
            : [];
        $entries[] = $now;

        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, (string) json_encode($entries));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

function login_rate_limit_check(string $username, string $ip, ?string $storeDir = null, ?int $now = null): int
{
    $ts = $now ?? time();
    $normUser = strtolower(trim($username));
    $normIp = trim($ip);

    $acctPath = login_rate_limit_bucket_path('acct:' . $normUser . '|' . $normIp, $storeDir);
    $ipPath = login_rate_limit_bucket_path('ip:' . $normIp, $storeDir);

    $retryAfter = 0;

    $acctHits = login_rate_limit_read_bucket($acctPath, $ts);
    if (count($acctHits) >= LOGIN_RL_MAX_ACCOUNT_ATTEMPTS) {
        $retryAfter = max($retryAfter, ($acctHits[0] + LOGIN_RL_WINDOW_SECONDS) - $ts);
    }

    $ipHits = login_rate_limit_read_bucket($ipPath, $ts);
    if (count($ipHits) >= LOGIN_RL_MAX_IP_ATTEMPTS) {
        $retryAfter = max($retryAfter, ($ipHits[0] + LOGIN_RL_WINDOW_SECONDS) - $ts);
    }

    return max(0, $retryAfter);
}

function login_rate_limit_record_failure(string $username, string $ip, ?string $storeDir = null, ?int $now = null): void
{
    $ts = $now ?? time();
    $normUser = strtolower(trim($username));
    $normIp = trim($ip);

    login_rate_limit_append_bucket(login_rate_limit_bucket_path('acct:' . $normUser . '|' . $normIp, $storeDir), $ts);
    login_rate_limit_append_bucket(login_rate_limit_bucket_path('ip:' . $normIp, $storeDir), $ts);
}

function login_rate_limit_clear(string $username, string $ip, ?string $storeDir = null): void
{
    $normUser = strtolower(trim($username));
    $normIp = trim($ip);
    $acctPath = login_rate_limit_bucket_path('acct:' . $normUser . '|' . $normIp, $storeDir);
    if (is_file($acctPath)) {
        @unlink($acctPath);
    }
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

    return (float) round(max(0.0, $total), 0);
}

function can_update_transaction_status(string $newStatus, string $paymentStatus): bool
{
    $allowed = ['baru', 'proses', 'selesai', 'diambil'];
    if (!in_array($newStatus, $allowed, true)) {
        return false;
    }
    if ($newStatus === 'diambil' && $paymentStatus !== 'dibayar') {
        return false;
    }
    return true;
}

function parse_valid_iso_date(?string $raw): ?string
{
    if ($raw === null) {
        return null;
    }
    $trimmed = trim($raw);
    if ($trimmed === '') {
        return null;
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
    if ($dt === false || $dt->format('Y-m-d') !== $trimmed) {
        return null;
    }
    return $trimmed;
}

function parse_report_filters(array $query): array
{
    $rawFrom = isset($query['date_from']) ? trim((string) $query['date_from']) : '';
    $rawTo = isset($query['date_to']) ? trim((string) $query['date_to']) : '';
    $rawStatus = isset($query['status_bayar']) ? trim((string) $query['status_bayar']) : '';

    $dateFrom = parse_valid_iso_date($rawFrom);
    $dateTo = parse_valid_iso_date($rawTo);
    $statusBayar = in_array($rawStatus, ['dibayar', 'belum'], true) ? $rawStatus : '';
    $error = null;

    if ($rawFrom !== '' && $dateFrom === null) {
        $error = 'Format tanggal awal tidak valid.';
    } elseif ($rawTo !== '' && $dateTo === null) {
        $error = 'Format tanggal akhir tidak valid.';
    } elseif ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
        $error = 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.';
    }

    return [
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'status_bayar' => $statusBayar,
        'error' => $error,
    ];
}

function fetch_report_rows(mysqli $conn, array $filters, ?int $scopedOutletId): array
{
    $where = [];
    $types = '';
    $params = [];

    if ($scopedOutletId !== null) {
        $where[] = 't.outlet_id = ?';
        $types .= 'i';
        $params[] = $scopedOutletId;
    }
    if (!empty($filters['date_from'])) {
        $where[] = 't.tgl >= ?';
        $types .= 's';
        $params[] = $filters['date_from'] . ' 00:00:00';
    }
    if (!empty($filters['date_to'])) {
        $where[] = 't.tgl <= ?';
        $types .= 's';
        $params[] = $filters['date_to'] . ' 23:59:59';
    }
    if (!empty($filters['status_bayar'])) {
        $where[] = 't.status_bayar = ?';
        $types .= 's';
        $params[] = $filters['status_bayar'];
    }

    $sql = 'SELECT t.id_transaksi, t.kode_invoice, t.status, t.status_bayar, t.tgl,
                   COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                   d.total_harga,
                   COALESCE(o.nama_outlet, "Outlet dihapus") AS nama_outlet
            FROM transaksi t
            INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
            LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
            LEFT JOIN outlet o ON o.id_outlet = t.outlet_id';

    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY t.tgl DESC, t.id_transaksi DESC';

    if ($types === '') {
        return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

function build_report_query_string(array $filters): string
{
    $params = [];
    if (!empty($filters['date_from'])) {
        $params['date_from'] = $filters['date_from'];
    }
    if (!empty($filters['date_to'])) {
        $params['date_to'] = $filters['date_to'];
    }
    if (!empty($filters['status_bayar'])) {
        $params['status_bayar'] = $filters['status_bayar'];
    }
    return http_build_query($params);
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
