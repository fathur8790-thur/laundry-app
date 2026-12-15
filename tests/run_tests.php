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
    assert_true($expected === $actual, $label . ($expected === $actual ? '' : ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')'));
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

// 1. Unit tests: transaction pricing calculation
assert_same(44000.0, hitung_total_transaksi(2200, 20), 'Pricing: basic harga * qty');
assert_same(104000.0, hitung_total_transaksi(10000, 10, 5000, 10, 9000), 'Pricing: applies discount, additional fee, and tax');
assert_same(5000.0, hitung_total_transaksi(10000, 2, 5000, 100, 0), 'Pricing: 100% discount leaves only additional fee');
assert_same(16500.0, hitung_total_transaksi(5000, 3.3), 'Pricing: fractional kg quantity');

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

// 2. Unit tests: formatting & escaping (PHP 8.2 null safety)
assert_same('Rp 0', format_rupiah(null), 'Rupiah formatter handles null safely');
assert_same('Rp 125.000', format_rupiah(125000), 'Rupiah formatter formats thousands');
assert_same('Desember', nama_bulan_id(12), 'Indonesian month name for December');
assert_same('Selasa, 15 Desember 2026', format_tanggal_id(new DateTimeImmutable('2026-12-15')), 'Indonesian date formatting without strftime');
assert_same('&lt;script&gt;&quot;x&quot;&lt;/script&gt;', e('<script>"x"</script>'), 'HTML escaping neutralizes script tags');
assert_same('', e(null), 'HTML escaping handles null');
assert_true(preg_match('/^CLN\d{16}$/', generate_invoice_code()) === 1, 'Invoice code follows CLN + 16 digits format');

// 3. Unit test: .env file loader
$tmpEnv = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'laundry_test_' . bin2hex(random_bytes(4)) . '.env';
file_put_contents($tmpEnv, "# comment\nLAUNDRY_TEST_KEY=\"hello_world\"\n");
load_env_file($tmpEnv);
@unlink($tmpEnv);
assert_same('hello_world', env_value('LAUNDRY_TEST_KEY'), 'Env loader parses quoted key=value pairs');

// 4. Static security, architecture & UI regression checks
$root = dirname(__DIR__);
assert_true(!file_exists($root . '/kasir/tambah_outlet.php'), 'Security: kasir/tambah_outlet.php removed');
assert_true(!file_exists($root . '/kasir/tambah_paket.php'), 'Security: kasir/tambah_paket.php removed');
assert_true(!is_dir($root . '/assets/plugins'), 'Assets: unused assets/plugins directory removed');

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

// 5. SQL schema integrity checks
$sql = (string) file_get_contents($root . '/database/db_laundry.sql');
assert_true(!str_contains($sql, 'paket_cuci_ibfk_2'), 'SQL: contradictory duplicate FK paket_cuci_ibfk_2 removed');
assert_true(str_contains($sql, 'uq_user_username'), 'SQL: UNIQUE index on user.username present');
assert_true(str_contains($sql, '`total_bayar` int(11) NOT NULL DEFAULT 0'), 'SQL: strict-mode default on detail_transaksi.total_bayar');
assert_true(substr_count($sql, '$2y$10$') >= 4, 'SQL: demo user accounts use bcrypt hashes');

// 6. WCAG AA contrast verification on app-overrides.css palette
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
