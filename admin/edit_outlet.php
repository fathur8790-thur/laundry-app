<?php
declare(strict_types=1);

$title = 'Edit Data Outlet';
$activeNav = 'outlet';
require __DIR__ . '/koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID outlet tidak valid.');
    redirect_to('outlet.php');
}

$stmt = $conn->prepare(
    "SELECT o.id_outlet, o.nama_outlet, o.alamat_outlet, o.telp_outlet,
            u.id_user AS owner_id, u.nama_user AS nama_owner
     FROM outlet o
     LEFT JOIN user u ON u.outlet_id = o.id_outlet AND u.role = 'owner'
     WHERE o.id_outlet = ?
     LIMIT 1"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$edit = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($edit === null) {
    set_flash('danger', 'Data outlet tidak ditemukan.');
    redirect_to('outlet.php');
}

$owners = $conn->query(
    "SELECT u.id_user, u.nama_user, u.outlet_id, o.nama_outlet
     FROM user u
     LEFT JOIN outlet o ON o.id_outlet = u.outlet_id
     WHERE u.role = 'owner'
     ORDER BY u.nama_user ASC"
)->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('edit_outlet.php?id=' . $id);

    $nama = trim((string) ($_POST['nama_outlet'] ?? ''));
    $alamat = trim((string) ($_POST['alamat_outlet'] ?? ''));
    $telp = trim((string) ($_POST['telp_outlet'] ?? ''));
    $ownerRaw = trim((string) ($_POST['id_owner'] ?? ''));
    $ownerId = $ownerRaw !== '' ? (int) $ownerRaw : 0;

    if ($nama === '' || $alamat === '' || $telp === '') {
        set_flash('danger', 'Nama, alamat, dan nomor telepon outlet wajib diisi.');
        redirect_to('edit_outlet.php?id=' . $id);
    }

    $conn->begin_transaction();
    try {
        $stmtUp = $conn->prepare('UPDATE outlet SET nama_outlet = ?, alamat_outlet = ?, telp_outlet = ? WHERE id_outlet = ?');
        $stmtUp->bind_param('sssi', $nama, $alamat, $telp, $id);
        $stmtUp->execute();
        $stmtUp->close();

        // Only update role='owner' records so admin/kasir outlet assignments remain intact.
        $stmtClear = $conn->prepare("UPDATE user SET outlet_id = NULL WHERE outlet_id = ? AND role = 'owner'");
        $stmtClear->bind_param('i', $id);
        $stmtClear->execute();
        $stmtClear->close();

        if ($ownerId > 0) {
            $stmtAssign = $conn->prepare("UPDATE user SET outlet_id = ? WHERE id_user = ? AND role = 'owner'");
            $stmtAssign->bind_param('ii', $id, $ownerId);
            $stmtAssign->execute();
            $stmtAssign->close();
        }

        $conn->commit();
        set_flash('success', 'Data outlet berhasil diperbarui.');
        redirect_to('outlet.php');
    } catch (Throwable $e) {
        $conn->rollback();
        set_flash('danger', 'Gagal mengubah data outlet.');
        redirect_to('outlet.php');
    }
}

$currentOwnerId = $edit['owner_id'] !== null ? (int) $edit['owner_id'] : 0;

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
            <li class="nav-item"><span>Edit Outlet</span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../includes/layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h4 mb-0">Edit Outlet: <?= e($edit['nama_outlet']); ?></h2>
                </div>
                <form action="edit_outlet.php?id=<?= $id; ?>" method="post">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="nama_outlet">Nama Outlet</label>
                            <input type="text" name="nama_outlet" id="nama_outlet" class="form-control" value="<?= e($edit['nama_outlet']); ?>" maxlength="228" required>
                        </div>
                        <div class="form-group">
                            <label for="alamat_outlet">Alamat Outlet</label>
                            <textarea class="form-control" rows="4" id="alamat_outlet" name="alamat_outlet" required><?= e($edit['alamat_outlet']); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="telp_outlet">No Telepon</label>
                            <input type="tel" name="telp_outlet" id="telp_outlet" class="form-control" value="<?= e($edit['telp_outlet']); ?>" maxlength="15" required>
                        </div>
                        <div class="form-group">
                            <label for="id_owner">Owner Outlet</label>
                            <select name="id_owner" id="id_owner" class="form-control">
                                <option value="">Belum ditetapkan</option>
                                <?php foreach ($owners as $owner) : ?>
                                    <?php $oid = (int) $owner['id_user']; ?>
                                    <option value="<?= $oid; ?>" <?= $oid === $currentOwnerId ? 'selected' : ''; ?>>
                                        <?= e($owner['nama_user']); ?>
                                        <?php if ($owner['outlet_id'] === null) : ?>
                                            (Belum memiliki outlet)
                                        <?php else : ?>
                                            (Owner di <?= e($owner['nama_outlet']); ?>)
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="card-action">
                        <button type="submit" name="btn-simpan" class="btn btn-success">Simpan Perubahan</button>
                        <a href="outlet.php" class="btn btn-danger">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/footer.php';
