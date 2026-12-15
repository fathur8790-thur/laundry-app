<?php
declare(strict_types=1);

$title = 'Transaksi Sukses';
$activeNav = 'transaksi';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID transaksi tidak valid.');
    redirect_to('transaksi.php');
}

if (is_outlet_scoped_role()) {
    $outletId = current_outlet_id();
    $stmt = $conn->prepare(
        'SELECT t.id_transaksi, t.kode_invoice,
                COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                d.total_harga
         FROM transaksi t
         INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         WHERE t.id_transaksi = ? AND t.outlet_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('ii', $id, $outletId);
} else {
    $stmt = $conn->prepare(
        'SELECT t.id_transaksi, t.kode_invoice,
                COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                d.total_harga
         FROM transaksi t
         INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         WHERE t.id_transaksi = ?
         LIMIT 1'
    );
    $stmt->bind_param('i', $id);
}

$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($data === null) {
    set_flash('danger', 'Data transaksi tidak ditemukan.');
    redirect_to('transaksi.php');
}

require __DIR__ . '/../layout/header.php';
?>
<div class="page-inner">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h1 class="card-title h4 mb-0"><?= e($title); ?></h1>
                </div>
                <div class="card-body text-center py-5">
                    <div class="d-inline-flex align-items-center justify-content-center bg-success text-white rounded-circle mb-4" style="width: 96px; height: 96px;">
                        <i class="fa fa-check fa-3x" aria-hidden="true"></i>
                    </div>
                    <p class="h5 mb-1">Pesanan Atas Nama</p>
                    <h2 class="font-weight-bold mb-2"><?= e($data['nama_pelanggan']); ?></h2>
                    <p class="h5 mb-3">Berhasil Disimpan</p>
                    <p class="h4 font-weight-bold mb-1">Kode Invoice: <?= e($data['kode_invoice']); ?></p>
                    <p class="h4 font-weight-bold mb-4">Total Tagihan: <?= e(format_rupiah($data['total_harga'])); ?></p>
                    <div class="d-flex justify-content-center flex-wrap" style="gap: 10px;">
                        <a href="bayar.php?id=<?= (int) $data['id_transaksi']; ?>" class="btn btn-success">Bayar Sekarang</a>
                        <a href="struk.php?id=<?= (int) $data['id_transaksi']; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary">Cetak Struk</a>
                        <a href="transaksi.php" class="btn btn-primary">Kembali ke Daftar Transaksi</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php';
