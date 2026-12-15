<?php
declare(strict_types=1);

$title = 'Tambah Data Pelanggan';
$activeNav = 'pelanggan';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('tambah_pelanggan.php');

    $nama = trim((string) ($_POST['nama_pelanggan'] ?? ''));
    $alamat = trim((string) ($_POST['alamat_pelanggan'] ?? ''));
    $noKtp = trim((string) ($_POST['no_ktp'] ?? ''));
    $telp = trim((string) ($_POST['telp_pelanggan'] ?? ''));
    $jenisKelamin = (string) ($_POST['jenis_kelamin'] ?? '');

    if ($nama === '' || $alamat === '' || $telp === '' || !in_array($jenisKelamin, ['L', 'P'], true)) {
        set_flash('danger', 'Nama, alamat, nomor telepon, dan jenis kelamin wajib diisi.');
        redirect_to('tambah_pelanggan.php');
    }

    try {
        $stmt = $conn->prepare(
            'INSERT INTO pelanggan (nama_pelanggan, alamat_pelanggan, no_ktp, telp_pelanggan, jenis_kelamin)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('sssss', $nama, $alamat, $noKtp, $telp, $jenisKelamin);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Berhasil menambahkan pelanggan baru.');
        redirect_to('pelanggan.php');
    } catch (Throwable $e) {
        set_flash('danger', 'Gagal menambahkan data pelanggan.');
        redirect_to('pelanggan.php');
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
            <li class="nav-item"><a href="pelanggan.php">Pelanggan</a></li>
            <li class="separator"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
            <li class="nav-item"><span>Tambah Pelanggan</span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h4 mb-0">Form Pelanggan Baru</h2>
                </div>
                <form action="" method="post">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="nama_pelanggan">Nama Pelanggan</label>
                            <input type="text" name="nama_pelanggan" id="nama_pelanggan" class="form-control" placeholder="Masukkan nama lengkap" maxlength="228" required>
                        </div>
                        <div class="form-group">
                            <label for="telp_pelanggan">No Telepon</label>
                            <input type="tel" name="telp_pelanggan" id="telp_pelanggan" class="form-control" placeholder="Contoh: 081234567890" maxlength="15" required>
                        </div>
                        <div class="form-group">
                            <label for="alamat_pelanggan">Alamat Pelanggan</label>
                            <textarea class="form-control" rows="4" id="alamat_pelanggan" name="alamat_pelanggan" placeholder="Masukkan alamat lengkap" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="jenis_kelamin">Jenis Kelamin</label>
                            <select name="jenis_kelamin" id="jenis_kelamin" class="form-control" required>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="no_ktp">No KTP (opsional)</label>
                            <input type="text" name="no_ktp" id="no_ktp" class="form-control" placeholder="Kosongkan jika tidak diperlukan" maxlength="30">
                        </div>
                    </div>
                    <div class="card-action">
                        <button type="submit" name="btn-simpan" class="btn btn-success">Simpan</button>
                        <a href="pelanggan.php" class="btn btn-danger">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php';
