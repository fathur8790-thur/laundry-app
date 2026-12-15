<?php
declare(strict_types=1);

$title = 'Pilih Pelanggan';
$activeNav = 'transaksi';

$result = $conn->query('SELECT id_pelanggan, nama_pelanggan, telp_pelanggan, no_ktp, alamat_pelanggan, jenis_kelamin FROM pelanggan ORDER BY nama_pelanggan ASC');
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
        <div class="page-header mb-0 mt-2">
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="index.php" class="text-white" aria-label="Dashboard">
                        <i class="flaticon-home" aria-hidden="true"></i>
                    </a>
                </li>
                <li class="separator text-white"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
                <li class="nav-item"><a href="transaksi.php" class="text-white">Transaksi</a></li>
                <li class="separator text-white"><i class="flaticon-right-arrow" aria-hidden="true"></i></li>
                <li class="nav-item"><span class="text-white"><?= e($title); ?></span></li>
            </ul>
        </div>
    </div>
</div>
<div class="page-inner mt--5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <h2 class="card-title h4 mb-0">Pilih Pelanggan untuk Transaksi</h2>
                        <a href="tambah_pelanggan.php" class="btn btn-primary btn-round ml-auto">
                            <i class="fa fa-plus mr-1" aria-hidden="true"></i>
                            Daftarkan Pelanggan Baru
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($rows)) : ?>
                        <div class="alert alert-info mb-0" role="alert">
                            Belum ada pelanggan terdaftar. Daftarkan pelanggan baru terlebih dahulu sebelum membuat transaksi.
                        </div>
                    <?php else : ?>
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
                                                <a href="tambah_transaksi.php?id=<?= (int) $plg['id_pelanggan']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="fa fa-check mr-1" aria-hidden="true"></i>Pilih
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php';
