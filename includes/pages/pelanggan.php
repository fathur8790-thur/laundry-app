<?php
declare(strict_types=1);

$title = 'Data Pelanggan';
$activeNav = 'pelanggan';
$canDeleteCustomer = (($_SESSION['role'] ?? '') === 'admin');

$result = $conn->query('SELECT id_pelanggan, nama_pelanggan, no_ktp, alamat_pelanggan, telp_pelanggan, jenis_kelamin FROM pelanggan ORDER BY id_pelanggan DESC');
$rows = $result->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/../layout/header.php';
?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h1 class="text-white pb-2 fw-bold"><?= e($title); ?></h1>
            </div>
        </div>
        <?php require __DIR__ . '/../layout/flash.php'; ?>
    </div>
</div>
<div class="page-inner mt--5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center flex-wrap">
                        <h2 class="card-title h4 mb-0">Daftar Pelanggan</h2>
                        <a href="tambah_pelanggan.php" class="btn btn-primary btn-round ml-auto">
                            <i class="fa fa-plus mr-1" aria-hidden="true"></i>
                            Tambah Pelanggan
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="basic-datatables" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 6%">#</th>
                                    <th scope="col">Nama</th>
                                    <th scope="col">No Telepon</th>
                                    <th scope="col">No KTP</th>
                                    <th scope="col" style="width: 22%;">Alamat</th>
                                    <th scope="col" style="width: 12%;">Jenis Kelamin</th>
                                    <th scope="col" style="width: 12%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($rows as $plg) : ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= e($plg['nama_pelanggan']); ?></td>
                                        <td><?= e($plg['telp_pelanggan']); ?></td>
                                        <td><?= trim((string) ($plg['no_ktp'] ?? '')) !== '' ? e($plg['no_ktp']) : '-'; ?></td>
                                        <td><?= e($plg['alamat_pelanggan']); ?></td>
                                        <td><?= $plg['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                                        <td>
                                            <div class="form-button-action">
                                                <a href="edit_pelanggan.php?id=<?= (int) $plg['id_pelanggan']; ?>" class="btn btn-link btn-primary action-icon-btn" aria-label="Edit pelanggan <?= e($plg['nama_pelanggan']); ?>" title="Edit">
                                                    <i class="fa fa-edit" aria-hidden="true"></i>
                                                </a>
                                                <?php if ($canDeleteCustomer) : ?>
                                                    <form action="hapus_pelanggan.php" method="post" onsubmit="return confirm('Yakin hapus pelanggan ini?');">
                                                        <?= csrf_field(); ?>
                                                        <input type="hidden" name="id" value="<?= (int) $plg['id_pelanggan']; ?>">
                                                        <button type="submit" class="btn btn-link text-danger action-icon-btn" aria-label="Hapus pelanggan <?= e($plg['nama_pelanggan']); ?>" title="Hapus">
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
<?php require __DIR__ . '/../layout/footer.php';
