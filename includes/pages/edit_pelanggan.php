<?php
declare(strict_types=1);

$title = 'Edit Data Pelanggan';
$activeNav = 'pelanggan';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID pelanggan tidak valid.');
    redirect_to('pelanggan.php');
}

$stmt = $conn->prepare('SELECT id_pelanggan, nama_pelanggan, alamat_pelanggan, no_ktp, telp_pelanggan, jenis_kelamin FROM pelanggan WHERE id_pelanggan = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$edit = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($edit === null) {
    set_flash('danger', 'Data pelanggan tidak ditemukan.');
    redirect_to('pelanggan.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('edit_pelanggan.php?id=' . $id);

    $nama = trim((string) ($_POST['nama_pelanggan'] ?? ''));
    $alamat = trim((string) ($_POST['alamat_pelanggan'] ?? ''));
    $noKtp = trim((string) ($_POST['no_ktp'] ?? ''));
    $telp = trim((string) ($_POST['telp_pelanggan'] ?? ''));
    $jenisKelamin = (string) ($_POST['jenis_kelamin'] ?? '');

    if ($nama === '' || $alamat === '' || $telp === '' || !in_array($jenisKelamin, ['L', 'P'], true)) {
        set_flash('danger', 'Nama, alamat, nomor telepon, dan jenis kelamin wajib diisi.');
        redirect_to('edit_pelanggan.php?id=' . $id);
    }

    try {
        $stmtUp = $conn->prepare(
            'UPDATE pelanggan
             SET nama_pelanggan = ?, alamat_pelanggan = ?, no_ktp = ?, telp_pelanggan = ?, jenis_kelamin = ?
             WHERE id_pelanggan = ?'
        );
        $stmtUp->bind_param('sssssi', $nama, $alamat, $noKtp, $telp, $jenisKelamin, $id);
        $stmtUp->execute();
        $stmtUp->close();

        set_flash('success', 'Data pelanggan berhasil diperbarui.');
        redirect_to('pelanggan.php');
    } catch (Throwable $e) {
        set_flash('danger', 'Gagal memperbarui data pelanggan.');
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
            <li class="nav-item"><span>Edit Pelanggan</span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h4 mb-0">Edit Pelanggan: <?= e($edit['nama_pelanggan']); ?></h2>
                </div>
                <form action="" method="post">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="nama_pelanggan">Nama Pelanggan</label>
                            <input type="text" name="nama_pelanggan" id="nama_pelanggan" class="form-control" value="<?= e($edit['nama_pelanggan']); ?>" maxlength="228" required>
                        </div>
                        <div class="form-group">
                            <label for="telp_pelanggan">No Telepon</label>
                            <input type="tel" name="telp_pelanggan" id="telp_pelanggan" class="form-control" value="<?= e($edit['telp_pelanggan']); ?>" maxlength="15" required>
                        </div>
                        <div class="form-group">
                            <label for="alamat_pelanggan">Alamat Pelanggan</label>
                            <textarea class="form-control" rows="4" id="alamat_pelanggan" name="alamat_pelanggan" required><?= e($edit['alamat_pelanggan']); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="jenis_kelamin">Jenis Kelamin</label>
                            <select name="jenis_kelamin" id="jenis_kelamin" class="form-control" required>
                                <option value="L" <?= $edit['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="P" <?= $edit['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="no_ktp">No KTP (opsional)</label>
                            <input type="text" name="no_ktp" id="no_ktp" class="form-control" value="<?= e($edit['no_ktp'] ?? ''); ?>" placeholder="Kosongkan jika tidak diperlukan" maxlength="30">
                        </div>
                    </div>
                    <div class="card-action">
                        <button type="submit" name="btn-simpan" class="btn btn-success">Simpan Perubahan</button>
                        <a href="pelanggan.php" class="btn btn-danger">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php';
