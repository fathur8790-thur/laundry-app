<?php
declare(strict_types=1);

$title = 'Tambah Data Paket';
$activeNav = 'paket';
require __DIR__ . '/koneksi.php';

$jenisList = ['kiloan', 'selimut', 'bedcover', 'kaos', 'lain'];
$outlets = $conn->query('SELECT id_outlet, nama_outlet FROM outlet ORDER BY nama_outlet ASC')->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('tambah_paket.php');

    $nama = trim((string) ($_POST['nama_paket'] ?? ''));
    $jenis = (string) ($_POST['jenis_paket'] ?? '');
    $harga = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_INT);
    $idOutlet = filter_input(INPUT_POST, 'outlet_id', FILTER_VALIDATE_INT);

    if (
        $nama === '' ||
        !in_array($jenis, $jenisList, true) ||
        $harga === false || $harga === null || $harga <= 0 ||
        $idOutlet === false || $idOutlet === null || $idOutlet <= 0
    ) {
        set_flash('danger', 'Isi semua data paket dengan benar dan pastikan harga lebih dari 0.');
        redirect_to('tambah_paket.php');
    }

    try {
        $stmt = $conn->prepare('INSERT INTO paket_cuci (nama_paket, jenis_paket, harga, outlet_id) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssii', $nama, $jenis, $harga, $idOutlet);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Paket cuci baru berhasil ditambahkan.');
        redirect_to('paket.php');
    } catch (Throwable $e) {
        set_flash('danger', 'Gagal menambahkan paket cuci baru.');
        redirect_to('paket.php');
    }
}

require __DIR__ . '/header.php';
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
            <li class="nav-item"><a href="paket.php">Paket</a></li>
            <li class="separator"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
            <li class="nav-item"><span>Tambah Paket</span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../includes/layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h4 mb-0">Form Paket Cuci Baru</h2>
                </div>
                <?php if (empty($outlets)) : ?>
                    <div class="card-body">
                        <div class="alert alert-warning mb-3" role="alert">
                            Belum ada outlet terdaftar. Tambahkan outlet terlebih dahulu sebelum membuat paket cuci.
                        </div>
                        <a href="tambah_outlet.php" class="btn btn-primary">Tambah Outlet</a>
                    </div>
                <?php else : ?>
                    <form action="" method="post">
                        <?= csrf_field(); ?>
                        <div class="card-body">
                            <div class="form-group">
                                <label for="nama_paket">Nama Paket</label>
                                <input type="text" name="nama_paket" id="nama_paket" class="form-control" placeholder="Masukkan nama paket" maxlength="228" required>
                            </div>
                            <div class="form-group">
                                <label for="jenis_paket">Jenis Paket</label>
                                <select name="jenis_paket" id="jenis_paket" class="form-control" required>
                                    <?php foreach ($jenisList as $jenisItem) : ?>
                                        <option value="<?= e($jenisItem); ?>"><?= e(ucfirst($jenisItem)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="harga">Harga (Rp)</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="number" class="form-control" id="harga" name="harga" min="1" step="1" placeholder="Contoh: 7000" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="outlet_id">Pilih Outlet</label>
                                <select name="outlet_id" id="outlet_id" class="form-control" required>
                                    <?php foreach ($outlets as $outlet) : ?>
                                        <option value="<?= (int) $outlet['id_outlet']; ?>"><?= e($outlet['nama_outlet']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="card-action">
                            <button type="submit" name="btn-simpan" class="btn btn-success">Simpan</button>
                            <a href="paket.php" class="btn btn-danger">Batal</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/footer.php';
