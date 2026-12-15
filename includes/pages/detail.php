<?php
declare(strict_types=1);

$title = 'Detail Transaksi';
$activeNav = 'transaksi';
$statusList = ['baru', 'proses', 'selesai', 'diambil'];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID transaksi tidak valid.');
    redirect_to('transaksi.php');
}

if (is_outlet_scoped_role()) {
    $outletId = current_outlet_id();
    $stmt = $conn->prepare(
        'SELECT t.*, d.qty, d.total_harga, d.total_bayar, d.keterangan,
                COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                COALESCE(o.nama_outlet, "Outlet dihapus") AS nama_outlet,
                COALESCE(pk.nama_paket, "Paket dihapus") AS nama_paket
         FROM transaksi t
         INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         LEFT JOIN outlet o ON o.id_outlet = t.outlet_id
         LEFT JOIN paket_cuci pk ON pk.id_paket = d.id_paket
         WHERE t.id_transaksi = ? AND t.outlet_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('ii', $id, $outletId);
} else {
    $stmt = $conn->prepare(
        'SELECT t.*, d.qty, d.total_harga, d.total_bayar, d.keterangan,
                COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                COALESCE(o.nama_outlet, "Outlet dihapus") AS nama_outlet,
                COALESCE(pk.nama_paket, "Paket dihapus") AS nama_paket
         FROM transaksi t
         INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         LEFT JOIN outlet o ON o.id_outlet = t.outlet_id
         LEFT JOIN paket_cuci pk ON pk.id_paket = d.id_paket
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('detail.php?id=' . $id);

    $statusBaru = (string) ($_POST['status'] ?? '');
    if (!in_array($statusBaru, $statusList, true)) {
        set_flash('danger', 'Status transaksi tidak valid.');
        redirect_to('detail.php?id=' . $id);
    }

    if (!can_update_transaction_status($statusBaru, (string) $data['status_bayar'])) {
        set_flash('danger', 'Transaksi yang belum dibayar tidak dapat diubah ke status Diambil. Selesaikan pembayaran terlebih dahulu.');
        redirect_to('detail.php?id=' . $id);
    }

    try {
        $paymentGuard = $statusBaru === 'diambil' ? " AND status_bayar = 'dibayar'" : '';
        if (is_outlet_scoped_role()) {
            $outletId = current_outlet_id();
            $stmtUp = $conn->prepare('UPDATE transaksi SET status = ? WHERE id_transaksi = ? AND outlet_id = ?' . $paymentGuard);
            $stmtUp->bind_param('sii', $statusBaru, $id, $outletId);
        } else {
            $stmtUp = $conn->prepare('UPDATE transaksi SET status = ? WHERE id_transaksi = ?' . $paymentGuard);
            $stmtUp->bind_param('si', $statusBaru, $id);
        }
        $stmtUp->execute();
        $stmtUp->close();

        set_flash('success', 'Status transaksi berhasil diperbarui.');
        redirect_to('transaksi.php');
    } catch (Throwable $e) {
        set_flash('danger', 'Gagal mengubah status transaksi.');
        redirect_to('detail.php?id=' . $id);
    }
}

$isPaid = ($data['status_bayar'] ?? '') === 'dibayar';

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
            <li class="nav-item"><span><?= e($title); ?></span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <h2 class="card-title h4 mb-0">Rincian Transaksi: <?= e($data['kode_invoice']); ?></h2>
                        <a href="struk.php?id=<?= $id; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm ml-auto">
                            <i class="fas fa-print mr-1" aria-hidden="true"></i>Cetak Struk
                        </a>
                    </div>
                </div>
                <form action="detail.php?id=<?= $id; ?>" method="post">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="detail_invoice">Kode Invoice</label>
                            <input type="text" id="detail_invoice" class="form-control" value="<?= e($data['kode_invoice']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="detail_outlet">Outlet</label>
                            <input type="text" id="detail_outlet" class="form-control" value="<?= e($data['nama_outlet']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="detail_pelanggan">Pelanggan</label>
                            <input type="text" id="detail_pelanggan" class="form-control" value="<?= e($data['nama_pelanggan']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="detail_paket">Paket Cuci</label>
                            <input type="text" id="detail_paket" class="form-control" value="<?= e($data['nama_paket']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="detail_qty">Jumlah</label>
                            <input type="text" id="detail_qty" class="form-control" value="<?= e((string) $data['qty']); ?>" readonly>
                        </div>
                        <div class="row">
                            <div class="col-12 col-md-4">
                                <div class="form-group">
                                    <label for="detail_biaya">Biaya Tambahan</label>
                                    <input type="text" id="detail_biaya" class="form-control" value="<?= e(format_rupiah($data['biaya_tambahan'] ?? 0)); ?>" readonly>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="form-group">
                                    <label for="detail_diskon">Diskon</label>
                                    <input type="text" id="detail_diskon" class="form-control" value="<?= e((string) ($data['diskon'] ?? 0)); ?>%" readonly>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="form-group">
                                    <label for="detail_pajak">Pajak</label>
                                    <input type="text" id="detail_pajak" class="form-control" value="<?= e(format_rupiah($data['pajak'] ?? 0)); ?>" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="detail_total">Total Harga</label>
                            <input type="text" id="detail_total" class="form-control" value="<?= e(format_rupiah($data['total_harga'])); ?>" readonly>
                        </div>
                        <?php if (!empty($data['keterangan'])) : ?>
                            <div class="form-group">
                                <label for="detail_keterangan">Keterangan</label>
                                <textarea id="detail_keterangan" class="form-control" rows="2" readonly><?= e($data['keterangan']); ?></textarea>
                            </div>
                        <?php endif; ?>
                        <?php if ($isPaid) : ?>
                            <div class="form-group">
                                <label for="detail_bayar">Total Bayar</label>
                                <input type="text" id="detail_bayar" class="form-control" value="<?= e(format_rupiah($data['total_bayar'])); ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label for="detail_tgl_bayar">Tanggal Dibayar</label>
                                <input type="text" id="detail_tgl_bayar" class="form-control" value="<?= e((string) ($data['tgl_pembayaran'] ?? '')); ?>" readonly>
                            </div>
                        <?php else : ?>
                            <div class="form-group">
                                <label for="detail_status_bayar">Status Pembayaran</label>
                                <input type="text" id="detail_status_bayar" class="form-control" value="Belum Melakukan Pembayaran" readonly>
                            </div>
                            <div class="form-group">
                                <label for="detail_batas_waktu">Batas Waktu Pembayaran</label>
                                <input type="text" id="detail_batas_waktu" class="form-control" value="<?= e((string) ($data['batas_waktu'] ?? '')); ?>" readonly>
                            </div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="detail_status">Status Transaksi</label>
                            <select name="status" id="detail_status" class="form-control" aria-describedby="status-help" required>
                                <?php foreach ($statusList as $key) : ?>
                                    <?php $disabledOption = ($key === 'diambil' && !$isPaid && $data['status'] !== 'diambil'); ?>
                                    <option value="<?= e($key); ?>" <?= $key === $data['status'] ? 'selected' : ''; ?> <?= $disabledOption ? 'disabled' : ''; ?>>
                                        <?= e(ucfirst($key)); ?><?= $disabledOption ? ' (Wajib lunas terlebih dahulu)' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$isPaid) : ?>
                                <small id="status-help" class="form-text text-muted">Status Diambil hanya dapat dipilih setelah pembayaran lunas.</small>
                            <?php else : ?>
                                <small id="status-help" class="form-text text-muted">Pilih status pengerjaan cucian terbaru.</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-action d-flex flex-wrap" style="gap: 8px;">
                        <button type="submit" name="btn-simpan" class="btn btn-success">Simpan Status</button>
                        <?php if (!$isPaid) : ?>
                            <a href="bayar.php?id=<?= $id; ?>" class="btn btn-primary">Bayar Transaksi</a>
                        <?php endif; ?>
                        <a href="struk.php?id=<?= $id; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary">Cetak Struk</a>
                        <a href="transaksi.php" class="btn btn-danger">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php';
