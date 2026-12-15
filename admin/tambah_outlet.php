<?php
declare(strict_types=1);

$title = 'Tambah Data Outlet';
$activeNav = 'outlet';
require __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('tambah_outlet.php');

    $nama = trim((string) ($_POST['nama_outlet'] ?? ''));
    $alamat = trim((string) ($_POST['alamat_outlet'] ?? ''));
    $telp = trim((string) ($_POST['telp_outlet'] ?? ''));

    if ($nama === '' || $alamat === '' || $telp === '') {
        set_flash('danger', 'Nama, alamat, dan nomor telepon outlet wajib diisi.');
        redirect_to('tambah_outlet.php');
    }

    try {
        $stmt = $conn->prepare('INSERT INTO outlet (nama_outlet, alamat_outlet, telp_outlet) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $nama, $alamat, $telp);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Data outlet berhasil disimpan.');
        redirect_to('outlet.php');
    } catch (Throwable $e) {
        set_flash('danger', 'Gagal menambahkan data outlet baru.');
        redirect_to('outlet.php');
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
            <li class="nav-item"><a href="outlet.php">Outlet</a></li>
            <li class="separator"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
            <li class="nav-item"><span>Tambah Outlet</span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../includes/layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h4 mb-0">Form Outlet Baru</h2>
                </div>
                <form action="" method="post">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="nama_outlet">Nama Outlet</label>
                            <input type="text" name="nama_outlet" id="nama_outlet" class="form-control" placeholder="Masukkan nama outlet" maxlength="228" required>
                        </div>
                        <div class="form-group">
                            <label for="alamat_outlet">Alamat Outlet</label>
                            <textarea class="form-control" rows="4" id="alamat_outlet" name="alamat_outlet" placeholder="Masukkan alamat lengkap outlet" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="telp_outlet">No Telepon</label>
                            <input type="tel" name="telp_outlet" id="telp_outlet" class="form-control" placeholder="Contoh: 081234567890" maxlength="15" required>
                        </div>
                    </div>
                    <div class="card-action">
                        <button type="submit" name="btn-simpan" class="btn btn-success">Simpan</button>
                        <a href="outlet.php" class="btn btn-danger">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/footer.php';
