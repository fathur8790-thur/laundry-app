<?php
declare(strict_types=1);

$filters = parse_report_filters($_GET);
$rows = [];
$outletLabel = 'Semua Outlet';

$scopedOutletId = is_outlet_scoped_role() ? current_outlet_id() : null;
if (is_outlet_scoped_role() && $scopedOutletId !== null) {
    $stmtOut = $conn->prepare('SELECT nama_outlet FROM outlet WHERE id_outlet = ? LIMIT 1');
    $stmtOut->bind_param('i', $scopedOutletId);
    $stmtOut->execute();
    $outRow = $stmtOut->get_result()->fetch_assoc();
    $stmtOut->close();
    $outletLabel = (string) ($outRow['nama_outlet'] ?? 'Outlet');
}

if ($filters['error'] === null && (!is_outlet_scoped_role() || $scopedOutletId !== null)) {
    $rows = fetch_report_rows($conn, $filters, $scopedOutletId);
}

$totalDibayar = 0.0;
foreach ($rows as $row) {
    if (($row['status_bayar'] ?? '') === 'dibayar') {
        $totalDibayar += (float) $row['total_harga'];
    }
}

$periodeLabel = 'Semua Tanggal';
if ($filters['date_from'] !== null && $filters['date_to'] !== null) {
    $periodeLabel = $filters['date_from'] . ' s.d. ' . $filters['date_to'];
} elseif ($filters['date_from'] !== null) {
    $periodeLabel = 'Mulai ' . $filters['date_from'];
} elseif ($filters['date_to'] !== null) {
    $periodeLabel = 'Sampai ' . $filters['date_to'];
}

$statusLabel = match ($filters['status_bayar']) {
    'dibayar' => 'Dibayar',
    'belum' => 'Belum Dibayar',
    default => 'Semua Status',
};
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Transaksi Laundry</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body class="p-4">
    <header class="text-center mb-4">
        <h1 class="h3 font-weight-bold mb-1">DATA LAPORAN TRANSAKSI LAUNDRY</h1>
        <p class="mb-1"><?= e(format_tanggal_id()); ?></p>
        <p class="mb-1">Outlet: <?= e($outletLabel); ?> | Periode: <?= e($periodeLabel); ?> | Pembayaran: <?= e($statusLabel); ?></p>
        <p class="mb-0">Dicetak oleh: <?= e($_SESSION['username'] ?? ''); ?></p>
    </header>

    <div class="mb-3 no-print text-right">
        <button type="button" class="btn btn-primary" onclick="window.print();">Cetak</button>
    </div>

    <main>
        <?php if ($filters['error'] !== null) : ?>
            <div class="alert alert-danger" role="alert">
                <?= e($filters['error']); ?>
            </div>
        <?php endif; ?>

        <table class="table table-bordered">
            <thead class="thead-light">
                <tr>
                    <th scope="col" style="width: 5%">#</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Kode Invoice</th>
                    <th scope="col">Nama Pelanggan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Pembayaran</th>
                    <th scope="col">Total</th>
                    <th scope="col">Outlet</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)) : ?>
                    <tr>
                        <td colspan="8" class="text-center">Belum ada transaksi yang sesuai filter.</td>
                    </tr>
                <?php else : ?>
                    <?php $no = 1; ?>
                    <?php foreach ($rows as $trans) : ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= e((string) ($trans['tgl'] ?? '-')); ?></td>
                            <td><?= e($trans['kode_invoice']); ?></td>
                            <td><?= e($trans['nama_pelanggan']); ?></td>
                            <td><?= e(ucfirst((string) $trans['status'])); ?></td>
                            <td><?= e(ucfirst((string) $trans['status_bayar'])); ?></td>
                            <td><?= e(format_rupiah($trans['total_harga'])); ?></td>
                            <td><?= e($trans['nama_outlet']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-right">Total Pendapatan (Dibayar)</th>
                    <th colspan="2"><?= e(format_rupiah($totalDibayar)); ?></th>
                </tr>
            </tfoot>
        </table>
    </main>

    <script>
        window.print();
    </script>
</body>

</html>
