<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../config/app.php';

$passed = 0;
$failed = 0;

function assert_true(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

function assert_same(mixed $expected, mixed $actual, string $label): void
{
    assert_true(
        $expected === $actual,
        $label . ($expected === $actual ? '' : ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')')
    );
}

function wcag_luminance(string $hex): float
{
    $hex = ltrim($hex, '#');
    $channels = [
        hexdec(substr($hex, 0, 2)),
        hexdec(substr($hex, 2, 2)),
        hexdec(substr($hex, 4, 2)),
    ];
    $linear = array_map(static function (int $ch): float {
        $c = $ch / 255.0;
        return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }, $channels);
    return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
}

function wcag_contrast(string $fg, string $bg): float
{
    $la = wcag_luminance($fg);
    $lb = wcag_luminance($bg);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
}

// 1. Unit tests: transaction pricing calculation & Rupiah rounding
assert_same(44000.0, hitung_total_transaksi(2200, 20), 'Pricing: basic harga * qty');
assert_same(104000.0, hitung_total_transaksi(10000, 10, 5000, 10, 9000), 'Pricing: applies discount, additional fee, and tax');
assert_same(5000.0, hitung_total_transaksi(10000, 2, 5000, 100, 0), 'Pricing: 100% discount leaves only additional fee');
assert_same(16500.0, hitung_total_transaksi(5000, 3.3), 'Pricing: fractional kg quantity');
assert_same(9333.0, hitung_total_transaksi(3333, 3, 0, 6.66, 0), 'Pricing: rounds fractional Rupiah to nearest whole Rupiah');

$threwQty = false;
try {
    hitung_total_transaksi(5000, 0);
} catch (InvalidArgumentException) {
    $threwQty = true;
}
assert_true($threwQty, 'Pricing: rejects qty <= 0');

$threwDiskon = false;
try {
    hitung_total_transaksi(5000, 2, 0, 120, 0);
} catch (InvalidArgumentException) {
    $threwDiskon = true;
}
assert_true($threwDiskon, 'Pricing: rejects diskon > 100');

$threwNeg = false;
try {
    hitung_total_transaksi(5000, 2, -100, 0, 0);
} catch (InvalidArgumentException) {
    $threwNeg = true;
}
assert_true($threwNeg, 'Pricing: rejects negative additional fee');

// 2. Unit tests: transaction status payment gate (v1.1)
assert_true(!can_update_transaction_status('diambil', 'belum'), 'Status gate: blocks diambil when unpaid');
assert_true(can_update_transaction_status('diambil', 'dibayar'), 'Status gate: allows diambil when paid');
assert_true(can_update_transaction_status('selesai', 'belum'), 'Status gate: allows selesai before payment');
assert_true(can_update_transaction_status('proses', 'belum'), 'Status gate: allows proses before payment');
assert_true(!can_update_transaction_status('batal', 'dibayar'), 'Status gate: rejects unknown status');

// 3. Unit tests: login rate limiter (v1.1)
$rlDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'laundry_rl_test_' . bin2hex(random_bytes(4));
$t0 = 1700000000;
for ($i = 0; $i < 4; $i++) {
    login_rate_limit_record_failure('admin', '10.0.0.1', $rlDir, $t0 + $i);
}
assert_same(0, login_rate_limit_check('admin', '10.0.0.1', $rlDir, $t0 + 10), 'Rate limit: 4 failures do not lock');
login_rate_limit_record_failure('admin', '10.0.0.1', $rlDir, $t0 + 20);
assert_true(login_rate_limit_check('admin', '10.0.0.1', $rlDir, $t0 + 21) > 0, 'Rate limit: 5th failure locks (username, IP)');
assert_same(0, login_rate_limit_check('admin', '10.0.0.2', $rlDir, $t0 + 21), 'Rate limit: other IP is not locked out for same username');
assert_same(0, login_rate_limit_check('admin', '10.0.0.1', $rlDir, $t0 + LOGIN_RL_WINDOW_SECONDS + 1), 'Rate limit: lock expires after window');
login_rate_limit_clear('admin', '10.0.0.1', $rlDir);
assert_same(0, login_rate_limit_check('admin', '10.0.0.1', $rlDir, $t0 + 25), 'Rate limit: clear resets account+IP lock');
foreach (glob($rlDir . DIRECTORY_SEPARATOR . '*') ?: [] as $tmpFile) {
    @unlink($tmpFile);
}
@rmdir($rlDir);

// 4. Unit tests: report filter parsing (v1.1)
$fValid = parse_report_filters(['date_from' => '2026-12-01', 'date_to' => '2026-12-15', 'status_bayar' => 'dibayar']);
assert_same(null, $fValid['error'], 'Report filter: valid date range & status accepted');
assert_same('date_from=2026-12-01&date_to=2026-12-15&status_bayar=dibayar', build_report_query_string($fValid), 'Report filter: query string preserved for print');

$fSwap = parse_report_filters(['date_from' => '2026-12-20', 'date_to' => '2026-12-10']);
assert_true($fSwap['error'] !== null, 'Report filter: rejects date_from > date_to');

$fBadDate = parse_report_filters(['date_from' => '2026-02-30']);
assert_true($fBadDate['error'] !== null, 'Report filter: rejects impossible calendar date');

$fBadStatus = parse_report_filters(['status_bayar' => 'invalid']);
assert_same('', $fBadStatus['status_bayar'], 'Report filter: unknown status falls back to all');

// 5. Unit tests: formatting, escaping, env loader (PHP 8.2 null safety)
assert_same('Rp 0', format_rupiah(null), 'Rupiah formatter handles null safely');
assert_same('Rp 125.000', format_rupiah(125000), 'Rupiah formatter formats thousands');
assert_same('Desember', nama_bulan_id(12), 'Indonesian month name for December');
assert_same('Selasa, 15 Desember 2026', format_tanggal_id(new DateTimeImmutable('2026-12-15')), 'Indonesian date formatting without strftime');
assert_same('&lt;script&gt;&quot;x&quot;&lt;/script&gt;', e('<script>"x"</script>'), 'HTML escaping neutralizes script tags');
assert_same('', e(null), 'HTML escaping handles null');
assert_true(preg_match('/^CLN\d{16}$/', generate_invoice_code()) === 1, 'Invoice code follows CLN + 16 digits format');

$tmpEnv = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'laundry_test_' . bin2hex(random_bytes(4)) . '.env';
file_put_contents($tmpEnv, "# comment\nLAUNDRY_TEST_KEY=\"hello_world\"\nLAUNDRY_TEST_SSL=true\n");
load_env_file($tmpEnv);
@unlink($tmpEnv);
assert_same('hello_world', env_value('LAUNDRY_TEST_KEY'), 'Env loader parses quoted key=value pairs');
assert_true(env_bool('LAUNDRY_TEST_SSL', false), 'Env bool helper parses true');

// 6. Static security, architecture & UI regression checks
$root = dirname(__DIR__);
assert_true(!file_exists($root . '/kasir/tambah_outlet.php'), 'Security: kasir/tambah_outlet.php removed');
assert_true(!file_exists($root . '/kasir/tambah_paket.php'), 'Security: kasir/tambah_paket.php removed');
assert_true(!file_exists($root . '/kasir/hapus_pelanggan.php'), 'Security: kasir/hapus_pelanggan.php removed (admin-only delete)');
assert_true(file_exists($root . '/admin/struk.php') && file_exists($root . '/kasir/struk.php'), 'Receipts: admin/struk.php and kasir/struk.php present');
assert_true(file_exists($root . '/docs/PRD.md'), 'Docs: docs/PRD.md present');
assert_true(!is_dir($root . '/assets/plugins'), 'Assets: unused assets/plugins directory removed');

$hapusPlgCode = (string) file_get_contents($root . '/includes/pages/hapus_pelanggan.php');
assert_true(str_contains($hapusPlgCode, "!== 'admin'"), 'Security: includes/pages/hapus_pelanggan.php enforces admin role');

foreach (['admin', 'kasir', 'owner'] as $roleDir) {
    $koneksi = file_get_contents($root . '/' . $roleDir . '/koneksi.php');
    assert_true(is_string($koneksi) && str_contains($koneksi, "require_role('{$roleDir}')"), "Auth guard: {$roleDir}/koneksi.php enforces require_role()");
}

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$phpFiles = [];
foreach ($iterator as $fileInfo) {
    if (!$fileInfo->isFile() || $fileInfo->getExtension() !== 'php') {
        continue;
    }
    $path = str_replace('\\', '/', $fileInfo->getPathname());
    if (str_contains($path, '/.git/') || str_contains($path, '/tests/')) {
        continue;
    }
    $phpFiles[] = $path;
}

assert_true(count($phpFiles) > 30, 'Scan discovered project PHP files (' . count($phpFiles) . ')');

$badPatterns = [
    'strftime(' => 'No deprecated strftime() calls',
    '<diva' => 'No <diva> HTML typos',
    'href="index.html"' => 'No broken index.html logo links',
    'md5($_POST' => 'No unsalted MD5 password hashing',
];

foreach ($badPatterns as $needle => $description) {
    $hits = [];
    foreach ($phpFiles as $file) {
        $content = file_get_contents($file);
        if (is_string($content) && str_contains($content, $needle)) {
            $hits[] = basename($file);
        }
    }
    assert_true(empty($hits), $description . (empty($hits) ? '' : ' [found in: ' . implode(', ', $hits) . ']'));
}

// 7. SQL schema integrity checks
$sql = (string) file_get_contents($root . '/database/db_laundry.sql');
assert_true(!str_contains($sql, 'paket_cuci_ibfk_2'), 'SQL: contradictory duplicate FK paket_cuci_ibfk_2 removed');
assert_true(str_contains($sql, 'uq_user_username'), 'SQL: UNIQUE index on user.username present');
assert_true(str_contains($sql, '`total_bayar` int(11) NOT NULL DEFAULT 0'), 'SQL: strict-mode default on detail_transaksi.total_bayar');
assert_true(str_contains($sql, '`no_ktp` varchar(30) DEFAULT NULL'), 'SQL: pelanggan.no_ktp is optional (DEFAULT NULL)');
assert_true(substr_count($sql, '$2y$10$') >= 4, 'SQL: demo user accounts use bcrypt hashes');

// 8. WCAG AA contrast verification on app-overrides.css palette
$contrastChecks = [
    ['btn-success', '#ffffff', '#157347'],
    ['btn-danger', '#ffffff', '#c9302c'],
    ['card-category/muted', '#575f66', '#ffffff'],
    ['login-btn-start', '#ffffff', '#8b329b'],
    ['login-btn-mid', '#ffffff', '#b8145e'],
    ['login-btn-end', '#ffffff', '#a51256'],
];
foreach ($contrastChecks as [$name, $fg, $bg]) {
    $ratio = wcag_contrast($fg, $bg);
    assert_true($ratio >= 4.5, sprintf('WCAG AA (%s): %s on %s = %.2f:1 (>= 4.5:1)', $name, $fg, $bg, $ratio));
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
