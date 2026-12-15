<?php
declare(strict_types=1);

$title = 'Edit Data Paket';
$activeNav = 'paket';
require __DIR__ . '/koneksi.php';

$jenisList = ['kiloan', 'selimut', 'bedcover', 'kaos', 'lain'];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID paket tidak valid.');
    redirect_to('paket.php');
}

$stmt = $conn->prepare('SELECT id_paket, jenis_paket, nama_paket, harga, outlet_id FROM paket_cuci WHERE id_paket = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$edit = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($edit === null) {
    set_flash('danger', 'Data paket tidak ditemukan.');
    redirect_to('paket.php');
}

$outlets = $conn->query('SELECT id_outlet, nama_outlet FROM outlet ORDER BY nama_outlet ASC')->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('edit_paket.php?id=' . $id);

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
        redirect_to('edit_paket.php?id=' . $id);
    }

    try {
        $stmtUp = $conn->prepare('UPDATE paket_cuci SET nama_paket = ?, jenis_paket = ?, harga = ?, outlet_id = ? WHERE id_paket = ?');
        $stmtUp->bind_param('ssiii', $nama, $jenis, $harga, $idOutlet, $id);
        $stmtUp->execute();
        $stmtUp->close();

        set_flash('success', 'Data paket berhasil diperbarui.');
        redirect_to('paket.php');
    } catch (Throwable $e) {
        set_flash('danger', 'Gagal mengubah data paket.');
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
            <li class="nav-item"><span>Edit Paket</span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../includes/layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h4 mb-0">Edit Paket: <?= e($edit['nama_paket']); ?></h2>
                </div>
                <form action="edit_paket.php?id=<?= $id; ?>" method="post">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="nama_paket">Nama Paket</label>
                            <input type="text" name="nama_paket" id="nama_paket" class="form-control" value="<?= e($edit['nama_paket']); ?>" maxlength="228" required>
                        </div>
                        <div class="form-group">
                            <label for="jenis_paket">Jenis Paket</label>
                            <select name="jenis_paket" id="jenis_paket" class="form-control" required>
                                <?php foreach ($jenisList as $key) : ?>
                                    <option value="<?= e($key); ?>" <?= $key === $edit['jenis_paket'] ? 'selected' : ''; ?>>
                                        <?= e(ucfirst($key)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="harga">Harga (Rp)</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">Rp</span>
                                </div>
                                <input type="number" class="form-control" id="harga" name="harga" min="1" step="1" value="<?= (int) $edit['harga']; ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="outlet_id">Pilih Outlet</label>
                            <select name="outlet_id" id="outlet_id" class="form-control" required>
                                <?php foreach ($outlets as $outlet) : ?>
                                    <option value="<?= (int) $outlet['id_outlet']; ?>" <?= (int) $outlet['id_outlet'] === (int) $edit['outlet_id'] ? 'selected' : ''; ?>>
                                        <?= e($outlet['nama_outlet']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="card-action">
                        <button type="submit" name="btn-simpan" class="btn btn-success">Simpan Perubahan</button>
                        <a href="paket.php" class="btn btn-danger">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/footer.php';
