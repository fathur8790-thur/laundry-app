<?php
declare(strict_types=1);

$title = 'Data Outlet';
$activeNav = 'outlet';
require __DIR__ . '/koneksi.php';

$result = $conn->query(
    "SELECT o.id_outlet, o.nama_outlet, o.alamat_outlet, o.telp_outlet,
            GROUP_CONCAT(u.nama_user SEPARATOR ', ') AS nama_owner
     FROM outlet o
     LEFT JOIN user u ON u.outlet_id = o.id_outlet AND u.role = 'owner'
     GROUP BY o.id_outlet, o.nama_outlet, o.alamat_outlet, o.telp_outlet
     ORDER BY o.id_outlet ASC"
);
$rows = $result->fetch_all(MYSQLI_ASSOC);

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
                        <h2 class="card-title h4 mb-0">Daftar Outlet</h2>
                        <a href="tambah_outlet.php" class="btn btn-primary btn-round ml-auto">
                            <i class="fa fa-plus mr-1" aria-hidden="true"></i>
                            Tambah Outlet
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="basic-datatables" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 7%">#</th>
                                    <th scope="col">Nama</th>
                                    <th scope="col">Owner</th>
                                    <th scope="col">No Telepon</th>
                                    <th scope="col" style="width: 25%;">Alamat</th>
                                    <th scope="col" style="width: 12%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($rows as $outlet) : ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= e($outlet['nama_outlet']); ?></td>
                                        <td><?= !empty($outlet['nama_owner']) ? e($outlet['nama_owner']) : 'Belum ada owner'; ?></td>
                                        <td><?= e($outlet['telp_outlet']); ?></td>
                                        <td><?= e($outlet['alamat_outlet']); ?></td>
                                        <td>
                                            <div class="form-button-action">
                                                <a href="edit_outlet.php?id=<?= (int) $outlet['id_outlet']; ?>" class="btn btn-link btn-primary action-icon-btn" aria-label="Edit outlet <?= e($outlet['nama_outlet']); ?>" title="Edit">
                                                    <i class="fa fa-edit" aria-hidden="true"></i>
                                                </a>
                                                <form action="hapus_outlet.php" method="post" onsubmit="return confirm('Yakin hapus outlet ini? Paket yang terkait juga akan terpengaruh.');">
                                                    <?= csrf_field(); ?>
                                                    <input type="hidden" name="id" value="<?= (int) $outlet['id_outlet']; ?>">
                                                    <button type="submit" class="btn btn-link text-danger action-icon-btn" aria-label="Hapus outlet <?= e($outlet['nama_outlet']); ?>" title="Hapus">
                                                        <i class="fa fa-times" aria-hidden="true"></i>
                                                    </button>
                                                </form>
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
