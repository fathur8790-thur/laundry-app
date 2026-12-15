<?php
declare(strict_types=1);

$title = 'Data Pengguna';
$activeNav = 'pengguna';
require __DIR__ . '/koneksi.php';

$result = $conn->query(
    'SELECT u.id_user, u.nama_user, u.username, u.role, o.nama_outlet
     FROM user u
     LEFT JOIN outlet o ON o.id_outlet = u.outlet_id
     ORDER BY u.role ASC, u.nama_user ASC'
);
$rows = $result->fetch_all(MYSQLI_ASSOC);
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);

require __DIR__ . '/header.php';
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h1 class="text-white pb-2 fw-bold"><?= e($title); ?></h1>
            </div>
        </div>
        <?php require __DIR__ . '/../includes/layout/flash.php'; ?>
    </div>
</div>
<div class="page-inner mt--5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center flex-wrap">
                        <h2 class="card-title h4 mb-0">Daftar Pengguna</h2>
                        <a href="tambah_pengguna.php" class="btn btn-primary btn-round ml-auto">
                            <i class="fa fa-plus mr-1" aria-hidden="true"></i>
                            Tambah Pengguna
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="basic-datatables" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 7%;">#</th>
                                    <th scope="col">Nama</th>
                                    <th scope="col">Username</th>
                                    <th scope="col">Role</th>
                                    <th scope="col">Outlet</th>
                                    <th scope="col" style="width: 12%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($rows as $user) : ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= e($user['nama_user']); ?></td>
                                        <td><?= e($user['username']); ?></td>
                                        <td><?= e(role_label((string) $user['role'])); ?></td>
                                        <td><?= !empty($user['nama_outlet']) ? e($user['nama_outlet']) : 'Belum ditetapkan'; ?></td>
                                        <td>
                                            <div class="form-button-action">
                                                <a href="edit_pengguna.php?id=<?= (int) $user['id_user']; ?>" class="btn btn-link btn-primary action-icon-btn" aria-label="Edit pengguna <?= e($user['nama_user']); ?>" title="Edit">
                                                    <i class="fa fa-edit" aria-hidden="true"></i>
                                                </a>
                                                <?php if ((int) $user['id_user'] !== $currentUserId) : ?>
                                                    <form action="hapus_pengguna.php" method="post" onsubmit="return confirm('Yakin hapus pengguna ini?');">
                                                        <?= csrf_field(); ?>
                                                        <input type="hidden" name="id" value="<?= (int) $user['id_user']; ?>">
                                                        <button type="submit" class="btn btn-link text-danger action-icon-btn" aria-label="Hapus pengguna <?= e($user['nama_user']); ?>" title="Hapus">
                                                            <i class="fa fa-times" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/footer.php';
