<?php
declare(strict_types=1);

$title = 'Data Laporan';
$activeNav = 'laporan';
$filters = parse_report_filters($_GET);
$rows = [];

$scopedOutletId = is_outlet_scoped_role() ? current_outlet_id() : null;
if ($filters['error'] === null && (!is_outlet_scoped_role() || $scopedOutletId !== null)) {
    $rows = fetch_report_rows($conn, $filters, $scopedOutletId);
}

$totalDibayar = 0.0;
foreach ($rows as $row) {
    if (($row['status_bayar'] ?? '') === 'dibayar') {
        $totalDibayar += (float) $row['total_harga'];
    }
}

$printQuery = build_report_query_string($filters);
$printUrl = 'cetak.php' . ($printQuery !== '' ? '?' . $printQuery : '');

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
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <h2 class="card-title h4 mb-0">Laporan Transaksi</h2>
                        <a href="<?= e($printUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-round ml-auto">
                            <i class="fas fa-print mr-1" aria-hidden="true"></i>
                            Cetak Laporan
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form action="laporan.php" method="get" class="mb-4">
                        <div class="row align-items-end">
                            <div class="col-12 col-md-3">
                                <div class="form-group px-0">
                                    <label for="date_from">Dari Tanggal</label>
                                    <input type="date" id="date_from" name="date_from" class="form-control" value="<?= e($filters['date_from'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="form-group px-0">
                                    <label for="date_to">Sampai Tanggal</label>
                                    <input type="date" id="date_to" name="date_to" class="form-control" value="<?= e($filters['date_to'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="form-group px-0">
                                    <label for="status_bayar">Status Pembayaran</label>
                                    <select id="status_bayar" name="status_bayar" class="form-control">
                                        <option value="" <?= $filters['status_bayar'] === '' ? 'selected' : ''; ?>>Semua Status</option>
                                        <option value="dibayar" <?= $filters['status_bayar'] === 'dibayar' ? 'selected' : ''; ?>>Dibayar</option>
                                        <option value="belum" <?= $filters['status_bayar'] === 'belum' ? 'selected' : ''; ?>>Belum Dibayar</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="form-group px-0 d-flex flex-wrap" style="gap: 8px;">
                                    <button type="submit" class="btn btn-primary">Terapkan</button>
                                    <a href="laporan.php" class="btn btn-danger">Reset</a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <?php if ($filters['error'] !== null) : ?>
                        <div class="alert alert-danger" role="alert">
                            <?= e($filters['error']); ?>
                        </div>
                    <?php endif; ?>

                    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center mb-3" role="status">
                        <span>Menampilkan <strong><?= count($rows); ?></strong> transaksi.</span>
                        <span>Total Pendapatan (Dibayar): <strong><?= e(format_rupiah($totalDibayar)); ?></strong></span>
                    </div>

                    <div class="table-responsive">
                        <table id="basic-datatables" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 6%">#</th>
                                    <th scope="col">Tanggal</th>
                                    <th scope="col">Kode Invoice</th>
                                    <th scope="col">Nama Pelanggan</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Pembayaran</th>
                                    <th scope="col">Total</th>
                                    <th scope="col">Outlet</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; ?>
                                <?php foreach ($rows as $trans) : ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= e((string) ($trans['tgl'] ?? '-')); ?></td>
                                        <td><?= e($trans['kode_invoice']); ?></td>
                                        <td><?= e($trans['nama_pelanggan']); ?></td>
                                        <td><?= e(ucfirst((string) $trans['status'])); ?></td>
                                        <td><?= e(ucfirst((string) $trans['status_bayar'])); ?></td>
                                        <td><?= e(format_rupiah($trans['total_harga'])); ?></td>
                                        <td><?= e($trans['nama_outlet']); ?></td>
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
