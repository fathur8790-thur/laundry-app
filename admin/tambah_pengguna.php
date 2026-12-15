<?php
declare(strict_types=1);

$title = 'Tambah Data Pengguna';
$activeNav = 'pengguna';
require __DIR__ . '/koneksi.php';

$roleList = ['admin', 'kasir', 'owner'];
$outlets = $conn->query('SELECT id_outlet, nama_outlet FROM outlet ORDER BY nama_outlet ASC')->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn-simpan'])) {
    verify_csrf_or_redirect('tambah_pengguna.php');

    $nama = trim((string) ($_POST['nama_user'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $role = (string) ($_POST['role'] ?? '');
    $outletRaw = trim((string) ($_POST['id_outlet'] ?? ''));
    $idOutlet = $outletRaw !== '' ? (int) $outletRaw : null;

    if ($nama === '' || $username === '' || $password === '' || !in_array($role, $roleList, true)) {
        set_flash('danger', 'Nama, username, password, dan role wajib diisi.');
        redirect_to('tambah_pengguna.php');
    }

    if (strlen($password) < 6) {
        set_flash('danger', 'Password minimal harus terdiri dari 6 karakter.');
        redirect_to('tambah_pengguna.php');
    }

    $stmtCheck = $conn->prepare('SELECT id_user FROM user WHERE username = ? LIMIT 1');
    $stmtCheck->bind_param('s', $username);
    $stmtCheck->execute();
    $exists = $stmtCheck->get_result()->fetch_assoc();
    $stmtCheck->close();

    if ($exists !== null) {
        set_flash('danger', 'Username sudah digunakan. Pilih username lain.');
        redirect_to('tambah_pengguna.php');
    }

    if ($role === 'owner' && $idOutlet !== null && $idOutlet > 0) {
        $stmtOwner = $conn->prepare("SELECT id_user FROM user WHERE role = 'owner' AND outlet_id = ? LIMIT 1");
        $stmtOwner->bind_param('i', $idOutlet);
        $stmtOwner->execute();
        $existingOwner = $stmtOwner->get_result()->fetch_assoc();
        $stmtOwner->close();

        if ($existingOwner !== null) {
            set_flash('danger', 'Outlet tersebut sudah memiliki owner. Ubah penugasan owner melalui menu Edit Outlet.');
            redirect_to('tambah_pengguna.php');
        }
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    try {
        if ($idOutlet !== null && $idOutlet > 0) {
            $stmt = $conn->prepare('INSERT INTO user (nama_user, username, password, role, outlet_id) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssi', $nama, $username, $passwordHash, $role, $idOutlet);
        } else {
            $stmt = $conn->prepare('INSERT INTO user (nama_user, username, password, role, outlet_id) VALUES (?, ?, ?, ?, NULL)');
            $stmt->bind_param('ssss', $nama, $username, $passwordHash, $role);
        }
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Berhasil menambahkan ' . role_label($role) . ' baru.');
        redirect_to('pengguna.php');
    } catch (Throwable $e) {
        set_flash('danger', 'Gagal menambahkan pengguna baru.');
        redirect_to('pengguna.php');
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
            <li class="nav-item"><a href="pengguna.php">Pengguna</a></li>
            <li class="separator"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
            <li class="nav-item"><span>Tambah Pengguna</span></li>
        </ul>
    </div>
    <?php require __DIR__ . '/../includes/layout/flash.php'; ?>
    <div class="row mt-3">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h4 mb-0">Form Pengguna Baru</h2>
                </div>
                <form action="" method="post">
                    <?= csrf_field(); ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="nama_user">Nama Pengguna</label>
                            <input type="text" name="nama_user" id="nama_user" class="form-control" placeholder="Masukkan nama lengkap" maxlength="228" required>
                        </div>
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" name="username" id="username" class="form-control" placeholder="Masukkan username login" maxlength="228" autocomplete="off" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Minimal 6 karakter" minlength="6" autocomplete="new-password" required>
                        </div>
                        <div class="form-group">
                            <label for="role">Role</label>
                            <select name="role" id="role" class="form-control" required>
                                <?php foreach ($roleList as $roleItem) : ?>
                                    <option value="<?= e($roleItem); ?>"><?= e(role_label($roleItem)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="id_outlet">Pilih Outlet</label>
                            <select name="id_outlet" id="id_outlet" class="form-control">
                                <option value="">Belum ditetapkan</option>
                                <?php foreach ($outlets as $outlet) : ?>
                                    <option value="<?= (int) $outlet['id_outlet']; ?>"><?= e($outlet['nama_outlet']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="card-action">
                        <button type="submit" name="btn-simpan" class="btn btn-success">Simpan</button>
                        <a href="pengguna.php" class="btn btn-danger">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/footer.php';
