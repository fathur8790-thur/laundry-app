<?php
declare(strict_types=1);

$title = 'Edit Data Pengguna';
$activeNav = 'pengguna';
require __DIR__ . '/koneksi.php';

$roleList = ['admin', 'kasir', 'owner'];

$idUser = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idUser === false || $idUser === null || $idUser <= 0) {
    set_flash('danger', 'ID pengguna tidak valid.');
    redirect_to('pengguna.php');
}

$stmt = $conn->prepare('SELECT id_user, nama_user, username, role, outlet_id FROM user WHERE id_user = ? LIMIT 1');
$stmt->bind_param('i', $idUser);
$stmt->execute();
$edit = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($edit === null) {
    set_flash('danger', 'Data pengguna tidak ditemukan.');
    redirect_to('pengguna.php');
}

$outlets = $conn->query('SELECT id_outlet, nama_outlet FROM outlet ORDER BY nama_outlet ASC')->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('edit_pengguna.php?id=' . $idUser);

    $nama = trim((string) ($_POST['nama_user'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $role = (string) ($_POST['role'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $outletRaw = trim((string) ($_POST['id_outlet'] ?? ''));
    $idOutlet = $outletRaw !== '' ? (int) $outletRaw : null;

    if ($nama === '' || $username === '' || !in_array($role, $roleList, true)) {
        set_flash('danger', 'Nama, username, dan role wajib diisi dengan benar.');
        redirect_to('edit_pengguna.php?id=' . $idUser);
    }

    if ($password !== '' && strlen($password) < 6) {
        set_flash('danger', 'Password baru minimal harus terdiri dari 6 karakter.');
        redirect_to('edit_pengguna.php?id=' . $idUser);
    }

    $stmtDup = $conn->prepare('SELECT id_user FROM user WHERE username = ? AND id_user <> ? LIMIT 1');
    $stmtDup->bind_param('si', $username, $idUser);
    $stmtDup->execute();
    $dup = $stmtDup->get_result()->fetch_assoc();
    $stmtDup->close();

    if ($dup !== null) {
        set_flash('danger', 'Username sudah digunakan oleh pengguna lain.');
        redirect_to('edit_pengguna.php?id=' . $idUser);
    }

    if ($role === 'owner' && $idOutlet !== null && $idOutlet > 0) {
        $stmtOwner = $conn->prepare("SELECT id_user FROM user WHERE role = 'owner' AND outlet_id = ? AND id_user <> ? LIMIT 1");
        $stmtOwner->bind_param('ii', $idOutlet, $idUser);
        $stmtOwner->execute();
        $existingOwner = $stmtOwner->get_result()->fetch_assoc();
        $stmtOwner->close();

        if ($existingOwner !== null) {
            set_flash('danger', 'Outlet tersebut sudah memiliki owner. Ubah penugasan owner melalui menu Edit Outlet.');
            redirect_to('edit_pengguna.php?id=' . $idUser);
        }
    }

    try {
        // Only update password hash when a non-empty password is explicitly provided.
        if ($password !== '') {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            if ($idOutlet !== null && $idOutlet > 0) {
                $stmtUp = $conn->prepare('UPDATE user SET nama_user = ?, username = ?, role = ?, outlet_id = ?, password = ? WHERE id_user = ?');
                $stmtUp->bind_param('sssisi', $nama, $username, $role, $idOutlet, $passwordHash, $idUser);
            } else {
                $stmtUp = $conn->prepare('UPDATE user SET nama_user = ?, username = ?, role = ?, outlet_id = NULL, password = ? WHERE id_user = ?');
                $stmtUp->bind_param('ssssi', $nama, $username, $role, $passwordHash, $idUser);
            }
        } else {
            if ($idOutlet !== null && $idOutlet > 0) {
                $stmtUp = $conn->prepare('UPDATE user SET nama_user = ?, username = ?, role = ?, outlet_id = ? WHERE id_user = ?');
                $stmtUp->bind_param('sssii', $nama, $username, $role, $idOutlet, $idUser);
            } else {
                $stmtUp = $conn->prepare('UPDATE user SET nama_user = ?, username = ?, role = ?, outlet_id = NULL WHERE id_user = ?');
                $stmtUp->bind_param('sssi', $nama, $username, $role, $idUser);
            }
        }

        $stmtUp->execute();
        $stmtUp->close();

        set_flash('success', 'Data pengguna berhasil diperbarui.');
        redirect_to('pengguna.php');
    } catch (Throwable $e) {
        set_flash('danger', 'Gagal memperbarui data pengguna.');
        redirect_to('pengguna.php');
    }
}

$currentOutletId = $edit['outlet_id'] !== null ? (int) $edit['outlet_id'] : 0;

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
            <li class="nav-item"><a href="pengguna.php">Pengguna</a></li>
            <li class="separator"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
            <li class="nav-item"><span>Edit Pengguna</span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../includes/layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h4 mb-0">Edit Pengguna: <?= e($edit['nama_user']); ?></h2>
                </div>
                <form action="edit_pengguna.php?id=<?= $idUser; ?>" method="post">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="nama_user">Nama Pengguna</label>
                            <input type="text" name="nama_user" id="nama_user" class="form-control" value="<?= e($edit['nama_user']); ?>" maxlength="228" required>
                        </div>
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" name="username" id="username" class="form-control" value="<?= e($edit['username']); ?>" maxlength="228" autocomplete="off" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password Baru</label>
                            <input type="password" name="password" id="password" class="form-control" minlength="6" autocomplete="new-password" aria-describedby="password-help">
                            <small id="password-help" class="form-text text-muted">Kosongkan jika tidak ingin mengubah password.</small>
                        </div>
                        <div class="form-group">
                            <label for="role">Role</label>
                            <select name="role" id="role" class="form-control" required>
                                <?php foreach ($roleList as $key) : ?>
                                    <option value="<?= e($key); ?>" <?= $key === $edit['role'] ? 'selected' : ''; ?>>
                                        <?= e(role_label($key)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="id_outlet">Pilih Outlet</label>
                            <select name="id_outlet" id="id_outlet" class="form-control">
                                <option value="">Belum ditetapkan</option>
                                <?php foreach ($outlets as $outlet) : ?>
                                    <option value="<?= (int) $outlet['id_outlet']; ?>" <?= (int) $outlet['id_outlet'] === $currentOutletId ? 'selected' : ''; ?>>
                                        <?= e($outlet['nama_outlet']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="card-action">
                        <button type="submit" name="btn-simpan" class="btn btn-success">Simpan Perubahan</button>
                        <a href="pengguna.php" class="btn btn-danger">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/footer.php';
