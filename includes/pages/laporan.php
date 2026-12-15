<?php
declare(strict_types=1);

$title = 'Data Laporan';
$activeNav = 'laporan';
$rows = [];

if (is_outlet_scoped_role()) {
    $outletId = current_outlet_id();
    if ($outletId !== null) {
        $stmt = $conn->prepare(
            'SELECT t.kode_invoice, t.status, t.status_bayar, t.tgl,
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
        'SELECT t.kode_invoice, t.status, t.status_bayar, t.tgl,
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

require __DIR__ . '/../layout/header.php';
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h1 class="text-white pb-2 fw-bold"><?= e($title); ?></h1>
            </div>
        </div>
        <?php require __DIR__ . '/../layout/flash.php'; ?>
    </div>
</div>
<div class="page-inner mt--5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center flex-wrap">
                        <h2 class="card-title h4 mb-0">Laporan Transaksi</h2>
                        <a href="cetak.php" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-round ml-auto">
                            <i class="fas fa-print mr-1" aria-hidden="true"></i>
                            Cetak Laporan
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="basic-datatables" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 7%">#</th>
                                    <th scope="col">Kode Invoice</th>
                                    <th scope="col">Nama Pelanggan</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Pembayaran</th>
                                    <th scope="col">Total</th>
                                    <th scope="col">Outlet</th>
                                </tr>
                            </thead>
                            <tbody>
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
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php';
