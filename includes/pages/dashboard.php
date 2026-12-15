<?php
declare(strict_types=1);

$title = 'Selamat Datang di Aplikasi Pengelolaan Laundry';
$activeNav = 'dashboard';
$role = (string) ($_SESSION['role'] ?? '');
$scopedOutletId = is_outlet_scoped_role() ? current_outlet_id() : null;
$outletName = '';

$jumlahOutletAtauPaket = 0;
$labelKartuPertama = $scopedOutletId !== null || is_outlet_scoped_role() ? 'Jumlah Paket Outlet' : 'Jumlah Outlet';
$jumlahPelanggan = 0;
$jumlahTransaksi = 0;
$totalPenghasilan = 0.0;
$penghasilanTahun = 0.0;
$penghasilanBulan = 0.0;
$penghasilanMinggu = 0.0;

$rowPlg = $conn->query('SELECT COUNT(id_pelanggan) AS total FROM pelanggan')->fetch_assoc();
$jumlahPelanggan = (int) ($rowPlg['total'] ?? 0);

if (is_outlet_scoped_role()) {
    if ($scopedOutletId !== null) {
        $stmtOutlet = $conn->prepare('SELECT nama_outlet FROM outlet WHERE id_outlet = ? LIMIT 1');
        $stmtOutlet->bind_param('i', $scopedOutletId);
        $stmtOutlet->execute();
        $outletRow = $stmtOutlet->get_result()->fetch_assoc();
        $stmtOutlet->close();
        $outletName = (string) ($outletRow['nama_outlet'] ?? '');

        $stmtPaket = $conn->prepare('SELECT COUNT(id_paket) AS total FROM paket_cuci WHERE outlet_id = ?');
        $stmtPaket->bind_param('i', $scopedOutletId);
        $stmtPaket->execute();
        $jumlahOutletAtauPaket = (int) ($stmtPaket->get_result()->fetch_assoc()['total'] ?? 0);
        $stmtPaket->close();

        $stmtTrx = $conn->prepare('SELECT COUNT(id_transaksi) AS total FROM transaksi WHERE outlet_id = ?');
        $stmtTrx->bind_param('i', $scopedOutletId);
        $stmtTrx->execute();
        $jumlahTransaksi = (int) ($stmtTrx->get_result()->fetch_assoc()['total'] ?? 0);
        $stmtTrx->close();

        $stmtTotal = $conn->prepare(
            "SELECT COALESCE(SUM(d.total_harga), 0) AS total
             FROM detail_transaksi d
             INNER JOIN transaksi t ON t.id_transaksi = d.id_transaksi
             WHERE t.status_bayar = 'dibayar' AND t.outlet_id = ?"
        );
        $stmtTotal->bind_param('i', $scopedOutletId);
        $stmtTotal->execute();
        $totalPenghasilan = (float) ($stmtTotal->get_result()->fetch_assoc()['total'] ?? 0);
        $stmtTotal->close();

        $stmtTahun = $conn->prepare(
            "SELECT COALESCE(SUM(d.total_harga), 0) AS total
             FROM detail_transaksi d
             INNER JOIN transaksi t ON t.id_transaksi = d.id_transaksi
             WHERE t.status_bayar = 'dibayar' AND t.outlet_id = ? AND YEAR(t.tgl_pembayaran) = YEAR(NOW())"
        );
        $stmtTahun->bind_param('i', $scopedOutletId);
        $stmtTahun->execute();
        $penghasilanTahun = (float) ($stmtTahun->get_result()->fetch_assoc()['total'] ?? 0);
        $stmtTahun->close();

        $stmtBulan = $conn->prepare(
            "SELECT COALESCE(SUM(d.total_harga), 0) AS total
             FROM detail_transaksi d
             INNER JOIN transaksi t ON t.id_transaksi = d.id_transaksi
             WHERE t.status_bayar = 'dibayar' AND t.outlet_id = ?
               AND YEAR(t.tgl_pembayaran) = YEAR(NOW())
               AND MONTH(t.tgl_pembayaran) = MONTH(NOW())"
        );
        $stmtBulan->bind_param('i', $scopedOutletId);
        $stmtBulan->execute();
        $penghasilanBulan = (float) ($stmtBulan->get_result()->fetch_assoc()['total'] ?? 0);
        $stmtBulan->close();

        $stmtMinggu = $conn->prepare(
            "SELECT COALESCE(SUM(d.total_harga), 0) AS total
             FROM detail_transaksi d
             INNER JOIN transaksi t ON t.id_transaksi = d.id_transaksi
             WHERE t.status_bayar = 'dibayar' AND t.outlet_id = ?
               AND YEAR(t.tgl_pembayaran) = YEAR(NOW())
               AND WEEK(t.tgl_pembayaran, 1) = WEEK(NOW(), 1)"
        );
        $stmtMinggu->bind_param('i', $scopedOutletId);
        $stmtMinggu->execute();
        $penghasilanMinggu = (float) ($stmtMinggu->get_result()->fetch_assoc()['total'] ?? 0);
        $stmtMinggu->close();
    }
} else {
    $rowOut = $conn->query('SELECT COUNT(id_outlet) AS total FROM outlet')->fetch_assoc();
    $jumlahOutletAtauPaket = (int) ($rowOut['total'] ?? 0);

    $rowTrx = $conn->query('SELECT COUNT(id_transaksi) AS total FROM transaksi')->fetch_assoc();
    $jumlahTransaksi = (int) ($rowTrx['total'] ?? 0);

    $rowTotal = $conn->query(
        "SELECT COALESCE(SUM(d.total_harga), 0) AS total
         FROM detail_transaksi d
         INNER JOIN transaksi t ON t.id_transaksi = d.id_transaksi
         WHERE t.status_bayar = 'dibayar'"
    )->fetch_assoc();
    $totalPenghasilan = (float) ($rowTotal['total'] ?? 0);

    $rowTahun = $conn->query(
        "SELECT COALESCE(SUM(d.total_harga), 0) AS total
         FROM detail_transaksi d
         INNER JOIN transaksi t ON t.id_transaksi = d.id_transaksi
         WHERE t.status_bayar = 'dibayar' AND YEAR(t.tgl_pembayaran) = YEAR(NOW())"
    )->fetch_assoc();
    $penghasilanTahun = (float) ($rowTahun['total'] ?? 0);

    $rowBulan = $conn->query(
        "SELECT COALESCE(SUM(d.total_harga), 0) AS total
         FROM detail_transaksi d
         INNER JOIN transaksi t ON t.id_transaksi = d.id_transaksi
         WHERE t.status_bayar = 'dibayar'
           AND YEAR(t.tgl_pembayaran) = YEAR(NOW())
           AND MONTH(t.tgl_pembayaran) = MONTH(NOW())"
    )->fetch_assoc();
    $penghasilanBulan = (float) ($rowBulan['total'] ?? 0);

    $rowMinggu = $conn->query(
        "SELECT COALESCE(SUM(d.total_harga), 0) AS total
         FROM detail_transaksi d
         INNER JOIN transaksi t ON t.id_transaksi = d.id_transaksi
         WHERE t.status_bayar = 'dibayar'
           AND YEAR(t.tgl_pembayaran) = YEAR(NOW())
           AND WEEK(t.tgl_pembayaran, 1) = WEEK(NOW(), 1)"
    )->fetch_assoc();
    $penghasilanMinggu = (float) ($rowMinggu['total'] ?? 0);
}

$dashboardHeading = 'Dashboard ' . role_label($role);
if ($outletName !== '') {
    $dashboardHeading .= ' (' . $outletName . ')';
}

require __DIR__ . '/../layout/header.php';
?>
<div class="panel-header bg-secondary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h1 class="text-white pb-2 fw-bold"><?= e($title); ?></h1>
                <p class="text-white mb-2 h5"><?= e($dashboardHeading); ?></p>
            </div>
        </div>
        <?php require __DIR__ . '/../layout/flash.php'; ?>
        <?php if (is_outlet_scoped_role() && $scopedOutletId === null) : ?>
            <div class="alert alert-warning mt-3 mb-0" role="alert">
                Akun Anda belum terhubung ke outlet mana pun. Hubungi administrator untuk menetapkan outlet.
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="page-inner mt--5">
    <div class="row">
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-primary bubble-shadow-small">
                                <i class="fas fa-shopping-basket" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category"><?= e($labelKartuPertama); ?></p>
                                <h2 class="card-title"><?= e((string) $jumlahOutletAtauPaket); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-info bubble-shadow-small">
                                <i class="fas fa-users" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Jumlah Pelanggan</p>
                                <h2 class="card-title"><?= e((string) $jumlahPelanggan); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                <i class="flaticon-success" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Jumlah Transaksi</p>
                                <h2 class="card-title"><?= e((string) $jumlahTransaksi); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-stats card-round">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-icon">
                            <div class="icon-big text-center icon-success bubble-shadow-small">
                                <i class="flaticon-graph" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div class="col col-stats ml-3 ml-sm-0">
                            <div class="numbers">
                                <p class="card-category">Total Penghasilan</p>
                                <h2 class="card-title"><?= e(format_rupiah($totalPenghasilan)); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-md-4">
            <div class="card card-secondary">
                <div class="card-body skew-shadow">
                    <p class="h2 text-white fw-bold mb-2"><?= e(format_rupiah($penghasilanTahun)); ?></p>
                    <h3 class="h5 text-white mb-0">Penghasilan Tahun <?= e(date('Y')); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card card-dark bg-secondary-gradient">
                <div class="card-body bubble-shadow">
                    <p class="h2 text-white fw-bold mb-2"><?= e(format_rupiah($penghasilanBulan)); ?></p>
                    <h3 class="h5 text-white mb-0">Penghasilan Bulan <?= e(nama_bulan_id((int) date('n'))); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card card-dark bg-secondary2">
                <div class="card-body curves-shadow">
                    <p class="h2 text-white fw-bold mb-2"><?= e(format_rupiah($penghasilanMinggu)); ?></p>
                    <h3 class="h5 text-white mb-0">Penghasilan Minggu Ini</h3>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php';
