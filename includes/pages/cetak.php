<?php
declare(strict_types=1);

$rows = [];
$outletLabel = 'Semua Outlet';

if (is_outlet_scoped_role()) {
    $outletId = current_outlet_id();
    if ($outletId !== null) {
        $stmtOut = $conn->prepare('SELECT nama_outlet FROM outlet WHERE id_outlet = ? LIMIT 1');
        $stmtOut->bind_param('i', $outletId);
        $stmtOut->execute();
        $outRow = $stmtOut->get_result()->fetch_assoc();
        $stmtOut->close();
        $outletLabel = (string) ($outRow['nama_outlet'] ?? 'Outlet');

        $stmt = $conn->prepare(
            'SELECT t.kode_invoice, t.status, t.status_bayar,
                    COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                    d.total_harga,
                    COALESCE(o.nama_outlet, "Outlet dihapus") AS nama_outlet
             FROM transaksi t
             INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
             LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
             LEFT JOIN outlet o ON o.id_outlet = t.outlet_id
             WHERE t.outlet_id = ?
             ORDER BY t.tgl DESC, t.id_transaksi DESC'
        );
        $stmt->bind_param('i', $outletId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
} else {
    $result = $conn->query(
        'SELECT t.kode_invoice, t.status, t.status_bayar,
                COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                d.total_harga,
                COALESCE(o.nama_outlet, "Outlet dihapus") AS nama_outlet
         FROM transaksi t
         INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         LEFT JOIN outlet o ON o.id_outlet = t.outlet_id
         ORDER BY t.tgl DESC, t.id_transaksi DESC'
    );
    $rows = $result->fetch_all(MYSQLI_ASSOC);
}

$totalDibayar = 0.0;
foreach ($rows as $row) {
    if (($row['status_bayar'] ?? '') === 'dibayar') {
        $totalDibayar += (float) $row['total_harga'];
    }
}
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
        <p class="mb-0">Outlet: <?= e($outletLabel); ?> | Dicetak oleh: <?= e($_SESSION['username'] ?? ''); ?></p>
    </header>

    <div class="mb-3 no-print text-right">
        <button type="button" class="btn btn-primary" onclick="window.print();">Cetak</button>
    </div>

    <main>
        <table class="table table-bordered">
            <thead class="thead-light">
                <tr>
                    <th scope="col" style="width: 5%">#</th>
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
                        <td colspan="7" class="text-center">Belum ada transaksi yang tercatat.</td>
                    </tr>
                <?php else : ?>
                    <?php $no = 1; ?>
                    <?php foreach ($rows as $trans) : ?>
                        <tr>
                            <td><?= $no++; ?></td>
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
                    <th colspan="5" class="text-right">Total Pendapatan (Dibayar)</th>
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
