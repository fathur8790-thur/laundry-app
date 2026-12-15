<?php
declare(strict_types=1);

$title = 'Data Transaksi';
$activeNav = 'transaksi';
$rows = [];

if (is_outlet_scoped_role()) {
    $outletId = current_outlet_id();
    if ($outletId !== null) {
        $stmt = $conn->prepare(
            'SELECT t.id_transaksi, t.kode_invoice, t.status, t.status_bayar,
                    COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                    d.total_harga
             FROM transaksi t
             INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
             LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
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
        'SELECT t.id_transaksi, t.kode_invoice, t.status, t.status_bayar,
                COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                d.total_harga
         FROM transaksi t
         INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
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
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <h2 class="card-title h4 mb-0">Daftar Transaksi</h2>
                        <div class="ml-auto d-flex flex-wrap" style="gap: 8px;">
                            <a href="cari.php" class="btn btn-primary btn-round">
                                <i class="fa fa-plus mr-1" aria-hidden="true"></i>
                                Tambah Transaksi
                            </a>
                            <a href="konfirmasi.php" class="btn btn-primary btn-round">
                                <i class="fas fa-user-check mr-1" aria-hidden="true"></i>
                                Konfirmasi Pembayaran
                            </a>
                        </div>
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
                                    <th scope="col" style="width: 12%;">Aksi</th>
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
                                        <td>
                                            <a href="detail.php?id=<?= (int) $trans['id_transaksi']; ?>" class="btn btn-primary btn-sm">
                                                <i class="far fa-eye mr-1" aria-hidden="true"></i>Detail
                                            </a>
                                        </td>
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
