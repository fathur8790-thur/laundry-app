<?php
declare(strict_types=1);

$title = 'Data Paket';
$activeNav = 'paket';
require __DIR__ . '/koneksi.php';

$result = $conn->query(
    'SELECT o.nama_outlet, p.id_paket, p.nama_paket, p.jenis_paket, p.harga
     FROM paket_cuci p
     INNER JOIN outlet o ON p.outlet_id = o.id_outlet
     ORDER BY o.nama_outlet ASC, p.nama_paket ASC'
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
                        <h2 class="card-title h4 mb-0">Daftar Paket Cuci</h2>
                        <a href="tambah_paket.php" class="btn btn-primary btn-round ml-auto">
                            <i class="fa fa-plus mr-1" aria-hidden="true"></i>
                            Tambah Paket
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="basic-datatables" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 7%">#</th>
                                    <th scope="col">Nama Paket</th>
                                    <th scope="col">Jenis</th>
                                    <th scope="col">Harga</th>
                                    <th scope="col">Outlet</th>
                                    <th scope="col" style="width: 12%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($rows as $paket) : ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= e($paket['nama_paket']); ?></td>
                                        <td><?= e(ucfirst((string) $paket['jenis_paket'])); ?></td>
                                        <td><?= e(format_rupiah($paket['harga'])); ?></td>
                                        <td><?= e($paket['nama_outlet']); ?></td>
                                        <td>
                                            <div class="form-button-action">
                                                <a href="edit_paket.php?id=<?= (int) $paket['id_paket']; ?>" class="btn btn-link btn-primary action-icon-btn" aria-label="Edit paket <?= e($paket['nama_paket']); ?>" title="Edit">
                                                    <i class="fa fa-edit" aria-hidden="true"></i>
                                                </a>
                                                <form action="hapus_paket.php" method="post" onsubmit="return confirm('Yakin hapus paket ini?');">
                                                    <?= csrf_field(); ?>
                                                    <input type="hidden" name="id" value="<?= (int) $paket['id_paket']; ?>">
                                                    <button type="submit" class="btn btn-link text-danger action-icon-btn" aria-label="Hapus paket <?= e($paket['nama_paket']); ?>" title="Hapus">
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
