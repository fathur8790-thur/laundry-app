<?php
declare(strict_types=1);

$title = 'Tambah Transaksi';
$activeNav = 'transaksi';

$idPelanggan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idPelanggan === false || $idPelanggan === null || $idPelanggan <= 0) {
    set_flash('danger', 'Pilih pelanggan terlebih dahulu.');
    redirect_to('cari.php');
}

$stmtPlg = $conn->prepare('SELECT id_pelanggan, nama_pelanggan FROM pelanggan WHERE id_pelanggan = ? LIMIT 1');
$stmtPlg->bind_param('i', $idPelanggan);
$stmtPlg->execute();
$pelanggan = $stmtPlg->get_result()->fetch_assoc();
$stmtPlg->close();

if ($pelanggan === null) {
    set_flash('danger', 'Data pelanggan tidak ditemukan.');
    redirect_to('cari.php');
}

$scopedOutletId = is_outlet_scoped_role() ? current_outlet_id() : null;
$outletNama = '';
$paketList = [];

if (is_outlet_scoped_role()) {
    if ($scopedOutletId === null) {
        set_flash('danger', 'Akun kasir belum terhubung ke outlet. Hubungi administrator.');
        redirect_to('transaksi.php');
    }

    $stmtOut = $conn->prepare('SELECT nama_outlet FROM outlet WHERE id_outlet = ? LIMIT 1');
    $stmtOut->bind_param('i', $scopedOutletId);
    $stmtOut->execute();
    $outRow = $stmtOut->get_result()->fetch_assoc();
    $stmtOut->close();
    $outletNama = (string) ($outRow['nama_outlet'] ?? '');

    $stmtPkg = $conn->prepare(
        'SELECT p.id_paket, p.nama_paket, p.jenis_paket, p.harga, p.outlet_id, o.nama_outlet
         FROM paket_cuci p
         INNER JOIN outlet o ON o.id_outlet = p.outlet_id
         WHERE p.outlet_id = ?
         ORDER BY p.nama_paket ASC'
    );
    $stmtPkg->bind_param('i', $scopedOutletId);
    $stmtPkg->execute();
    $paketList = $stmtPkg->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtPkg->close();
} else {
    $resultPkg = $conn->query(
        'SELECT p.id_paket, p.nama_paket, p.jenis_paket, p.harga, p.outlet_id, o.nama_outlet
         FROM paket_cuci p
         INNER JOIN outlet o ON o.id_outlet = p.outlet_id
         ORDER BY o.nama_outlet ASC, p.nama_paket ASC'
    );
    $paketList = $resultPkg->fetch_all(MYSQLI_ASSOC);
    $outletNama = 'Sesuai paket yang dipilih';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('tambah_transaksi.php?id=' . $idPelanggan);

    $idPaket = filter_input(INPUT_POST, 'id_paket', FILTER_VALIDATE_INT);
    $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_FLOAT);
    $biayaTambah = filter_input(INPUT_POST, 'biaya_tambahan', FILTER_VALIDATE_INT);
    $diskon = filter_input(INPUT_POST, 'diskon', FILTER_VALIDATE_FLOAT);
    $pajak = filter_input(INPUT_POST, 'pajak', FILTER_VALIDATE_INT);
    $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

    if (
        $idPaket === false || $idPaket === null || $idPaket <= 0 ||
        $qty === false || $qty === null ||
        $biayaTambah === false || $biayaTambah === null ||
        $diskon === false || $diskon === null ||
        $pajak === false || $pajak === null
    ) {
        set_flash('danger', 'Input transaksi harus berupa angka yang valid.');
        redirect_to('tambah_transaksi.php?id=' . $idPelanggan);
    }

    if (is_outlet_scoped_role()) {
        $stmtGetPkg = $conn->prepare('SELECT id_paket, harga, outlet_id FROM paket_cuci WHERE id_paket = ? AND outlet_id = ? LIMIT 1');
        $stmtGetPkg->bind_param('ii', $idPaket, $scopedOutletId);
    } else {
        $stmtGetPkg = $conn->prepare('SELECT id_paket, harga, outlet_id FROM paket_cuci WHERE id_paket = ? LIMIT 1');
        $stmtGetPkg->bind_param('i', $idPaket);
    }
    $stmtGetPkg->execute();
    $paketDipilih = $stmtGetPkg->get_result()->fetch_assoc();
    $stmtGetPkg->close();

    if ($paketDipilih === null) {
        set_flash('danger', 'Paket cuci tidak ditemukan atau tidak tersedia untuk outlet Anda.');
        redirect_to('tambah_transaksi.php?id=' . $idPelanggan);
    }

    try {
        $totalHarga = hitung_total_transaksi(
            (float) $paketDipilih['harga'],
            (float) $qty,
            (float) $biayaTambah,
            (float) $diskon,
            (float) $pajak
        );
    } catch (InvalidArgumentException $e) {
        set_flash('danger', $e->getMessage());
        redirect_to('tambah_transaksi.php?id=' . $idPelanggan);
    }

    $idOutlet = (int) $paketDipilih['outlet_id'];
    $idUser = (int) ($_SESSION['user_id'] ?? 0);
    $tgl = date('Y-m-d H:i:s');
    $batasWaktu = date('Y-m-d H:i:s', strtotime('+7 days'));
    $kodeInvoice = generate_invoice_code();

    $conn->begin_transaction();
    try {
        $stmtTrx = $conn->prepare(
            "INSERT INTO transaksi
                (outlet_id, kode_invoice, id_pelanggan, tgl, batas_waktu, biaya_tambahan, diskon, pajak, status, status_bayar, id_user)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'baru', 'belum', ?)"
        );
        $stmtTrx->bind_param(
            'isissidii',
            $idOutlet,
            $kodeInvoice,
            $idPelanggan,
            $tgl,
            $batasWaktu,
            $biayaTambah,
            $diskon,
            $pajak,
            $idUser
        );
        $stmtTrx->execute();
        $idTransaksi = (int) $conn->insert_id;
        $stmtTrx->close();

        $totalBayarAwal = 0;
        $stmtDetail = $conn->prepare(
            'INSERT INTO detail_transaksi (id_transaksi, id_paket, qty, total_harga, keterangan, total_bayar)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmtDetail->bind_param('iiddsi', $idTransaksi, $idPaket, $qty, $totalHarga, $keterangan, $totalBayarAwal);
        $stmtDetail->execute();
        $stmtDetail->close();

        $conn->commit();
        redirect_to('transaksi_sukses.php?id=' . $idTransaksi);
    } catch (Throwable $e) {
        $conn->rollback();
        set_flash('danger', 'Gagal menyimpan transaksi baru. Silakan coba lagi.');
        redirect_to('tambah_transaksi.php?id=' . $idPelanggan);
    }
}

$previewKode = generate_invoice_code();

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
                    <h2 class="card-title h4 mb-0">Form Transaksi Laundry</h2>
                </div>
                <?php if (empty($paketList)) : ?>
                    <div class="card-body">
                        <div class="alert alert-warning mb-3" role="alert">
                            Belum ada paket cuci yang tersedia untuk outlet ini. Tambahkan paket terlebih dahulu sebelum membuat transaksi.
                        </div>
                        <a href="transaksi.php" class="btn btn-primary">Kembali ke Transaksi</a>
                    </div>
                <?php else : ?>
                    <form action="tambah_transaksi.php?id=<?= $idPelanggan; ?>" method="post">
                        <?= csrf_field(); ?>
                        <div class="card-body">
                            <div class="form-group">
                                <label for="kode_invoice">Kode Invoice (otomatis saat disimpan)</label>
                                <input type="text" id="kode_invoice" class="form-control" value="<?= e($previewKode); ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label for="nama_outlet">Outlet</label>
                                <input type="text" id="nama_outlet" class="form-control" value="<?= e($outletNama); ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label for="nama_pelanggan">Pelanggan</label>
                                <input type="text" id="nama_pelanggan" class="form-control" value="<?= e($pelanggan['nama_pelanggan']); ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label for="id_paket">Pilih Paket</label>
                                <select name="id_paket" id="id_paket" class="form-control" required>
                                    <?php foreach ($paketList as $pkg) : ?>
                                        <option value="<?= (int) $pkg['id_paket']; ?>">
                                            <?= e($pkg['nama_paket']); ?>
                                            (<?= e($pkg['nama_outlet']); ?>) - <?= e(format_rupiah($pkg['harga'])); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="qty">Jumlah (kg / pcs)</label>
                                <input type="number" name="qty" id="qty" class="form-control" step="0.1" min="0.1" value="1" required>
                            </div>
                            <div class="form-group">
                                <label for="biaya_tambahan">Biaya Tambahan (Rp)</label>
                                <input type="number" name="biaya_tambahan" id="biaya_tambahan" class="form-control" min="0" step="1" value="0" required>
                            </div>
                            <div class="form-group">
                                <label for="diskon">Diskon (%)</label>
                                <input type="number" name="diskon" id="diskon" class="form-control" min="0" max="100" step="0.1" value="0" required>
                            </div>
                            <div class="form-group">
                                <label for="pajak">Pajak (Rp)</label>
                                <input type="number" name="pajak" id="pajak" class="form-control" min="0" step="1" value="0" required>
                            </div>
                            <div class="form-group">
                                <label for="keterangan">Keterangan (opsional)</label>
                                <textarea name="keterangan" id="keterangan" class="form-control" rows="2" placeholder="Catatan khusus cucian"></textarea>
                            </div>
                        </div>
                        <div class="card-action">
                            <button type="submit" name="btn-simpan" class="btn btn-success">Simpan Transaksi</button>
                            <a href="transaksi.php" class="btn btn-danger">Batal</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php';
