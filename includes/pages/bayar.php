<?php
declare(strict_types=1);

$title = 'Pembayaran';
$activeNav = 'transaksi';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID transaksi tidak valid.');
    redirect_to('konfirmasi.php');
}

if (is_outlet_scoped_role()) {
    $outletId = current_outlet_id();
    $stmt = $conn->prepare(
        'SELECT t.id_transaksi, t.kode_invoice, t.status_bayar,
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
        'SELECT t.id_transaksi, t.kode_invoice, t.status_bayar,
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
    set_flash('danger', 'Transaksi tidak ditemukan.');
    redirect_to('konfirmasi.php');
}

if ($data['status_bayar'] === 'dibayar') {
    set_flash('info', 'Transaksi ini sudah dibayar.');
    redirect_to('detail.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('bayar.php?id=' . $id);

    $totalBayar = filter_input(INPUT_POST, 'total_bayar', FILTER_VALIDATE_INT);
    $totalHarga = (float) $data['total_harga'];

    if ($totalBayar === false || $totalBayar === null || $totalBayar < $totalHarga) {
        set_flash('danger', 'Jumlah uang pembayaran kurang dari total tagihan.');
        redirect_to('bayar.php?id=' . $id);
    }

    $tglPembayaran = date('Y-m-d H:i:s');

    $conn->begin_transaction();
    try {
        if (is_outlet_scoped_role()) {
            $outletId = current_outlet_id();
            $stmtUpTrx = $conn->prepare(
                "UPDATE transaksi SET status_bayar = 'dibayar', tgl_pembayaran = ? WHERE id_transaksi = ? AND outlet_id = ? AND status_bayar = 'belum'"
            );
            $stmtUpTrx->bind_param('sii', $tglPembayaran, $id, $outletId);
        } else {
            $stmtUpTrx = $conn->prepare(
                "UPDATE transaksi SET status_bayar = 'dibayar', tgl_pembayaran = ? WHERE id_transaksi = ? AND status_bayar = 'belum'"
            );
            $stmtUpTrx->bind_param('si', $tglPembayaran, $id);
        }
        $stmtUpTrx->execute();
        $updated = $stmtUpTrx->affected_rows;
        $stmtUpTrx->close();

        if ($updated !== 1) {
            throw new RuntimeException('Transaksi sudah dibayar sebelumnya.');
        }

        $stmtUpDetail = $conn->prepare('UPDATE detail_transaksi SET total_bayar = ? WHERE id_transaksi = ?');
        $stmtUpDetail->bind_param('ii', $totalBayar, $id);
        $stmtUpDetail->execute();
        $stmtUpDetail->close();

        $conn->commit();
        redirect_to('transaksi_dibayar.php?id=' . $id);
    } catch (Throwable $e) {
        $conn->rollback();
        set_flash('danger', 'Gagal memproses pembayaran. Silakan coba lagi.');
        redirect_to('bayar.php?id=' . $id);
    }
}

require __DIR__ . '/../layout/header.php';
?>
<div class="page-inner">
    <div class="page-header">
        <h1 class="page-title h4"><?= e($title); ?></h1>
        <ul class="breadcrumbs">
            <li class="nav-home">
                <a href="index.php" aria-label="Dashboard">
                    <i class="flaticon-home" aria-hidden="true"></i>
                </a>
            </li>
            <li class="separator"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
            <li class="nav-item"><a href="transaksi.php">Transaksi</a></li>
            <li class="separator"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
            <li class="nav-item"><a href="konfirmasi.php">Konfirmasi Pembayaran</a></li>
            <li class="separator"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
            <li class="nav-item"><span><?= e($title); ?></span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h4 mb-0">Form Pembayaran</h2>
                </div>
                <form action="bayar.php?id=<?= (int) $data['id_transaksi']; ?>" id="form-submit" method="post">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="kode_invoice">Kode Invoice</label>
                            <input type="text" id="kode_invoice" class="form-control" value="<?= e($data['kode_invoice']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="nama_pelanggan">Nama Pelanggan</label>
                            <input type="text" id="nama_pelanggan" class="form-control" value="<?= e($data['nama_pelanggan']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="total_harga">Total yang Harus Dibayarkan</label>
                            <input type="text" id="total_harga" class="form-control" value="<?= e(format_rupiah($data['total_harga'])); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="total_bayar">Masukkan Jumlah Pembayaran (Rp)</label>
                            <input type="number" name="total_bayar" id="total_bayar" class="form-control" min="<?= (int) ceil((float) $data['total_harga']); ?>" step="1" required>
                        </div>
                    </div>
                    <div class="card-action">
                        <button type="submit" name="btn-simpan" class="btn btn-success">Konfirmasi Bayar</button>
                        <a href="konfirmasi.php" class="btn btn-danger">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php';
