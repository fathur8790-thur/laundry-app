<?php
declare(strict_types=1);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID transaksi tidak valid.');
    redirect_to('transaksi.php');
}

if (is_outlet_scoped_role()) {
    $outletId = current_outlet_id();
    $stmt = $conn->prepare(
        'SELECT t.*, d.qty, d.total_harga, d.total_bayar, d.keterangan,
                COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                COALESCE(p.telp_pelanggan, "-") AS telp_pelanggan,
                COALESCE(o.nama_outlet, "Outlet dihapus") AS nama_outlet,
                COALESCE(o.alamat_outlet, "-") AS alamat_outlet,
                COALESCE(o.telp_outlet, "-") AS telp_outlet,
                COALESCE(pk.nama_paket, "Paket dihapus") AS nama_paket,
                COALESCE(pk.harga, 0) AS harga_satuan,
                COALESCE(u.nama_user, "-") AS nama_petugas
         FROM transaksi t
         INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         LEFT JOIN outlet o ON o.id_outlet = t.outlet_id
         LEFT JOIN paket_cuci pk ON pk.id_paket = d.id_paket
         LEFT JOIN user u ON u.id_user = t.id_user
         WHERE t.id_transaksi = ? AND t.outlet_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('ii', $id, $outletId);
} else {
    $stmt = $conn->prepare(
        'SELECT t.*, d.qty, d.total_harga, d.total_bayar, d.keterangan,
                COALESCE(p.nama_pelanggan, "Pelanggan dihapus") AS nama_pelanggan,
                COALESCE(p.telp_pelanggan, "-") AS telp_pelanggan,
                COALESCE(o.nama_outlet, "Outlet dihapus") AS nama_outlet,
                COALESCE(o.alamat_outlet, "-") AS alamat_outlet,
                COALESCE(o.telp_outlet, "-") AS telp_outlet,
                COALESCE(pk.nama_paket, "Paket dihapus") AS nama_paket,
                COALESCE(pk.harga, 0) AS harga_satuan,
                COALESCE(u.nama_user, "-") AS nama_petugas
         FROM transaksi t
         INNER JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
         LEFT JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         LEFT JOIN outlet o ON o.id_outlet = t.outlet_id
         LEFT JOIN paket_cuci pk ON pk.id_paket = d.id_paket
         LEFT JOIN user u ON u.id_user = t.id_user
         WHERE t.id_transaksi = ?
         LIMIT 1'
    );
    $stmt->bind_param('i', $id);
}

$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($data === null) {
    set_flash('danger', 'Data transaksi tidak ditemukan.');
    redirect_to('transaksi.php');
}

$subtotal = (float) $data['harga_satuan'] * (float) $data['qty'];
$diskonPersen = (float) ($data['diskon'] ?? 0);
$potongan = round($subtotal * ($diskonPersen / 100.0));
$isPaid = ($data['status_bayar'] ?? '') === 'dibayar';
$kembalian = $isPaid ? max(0.0, (float) $data['total_bayar'] - (float) $data['total_harga']) : 0.0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi <?= e($data['kode_invoice']); ?></title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/app-overrides.css">
    <style>
        body {
            background-color: #f5f6f8;
            color: #111111;
        }
        .receipt-card {
            max-width: 420px;
            margin: 24px auto;
            background: #ffffff;
            border: 1px solid #d9dce1;
            border-radius: 6px;
            padding: 20px;
        }
        .receipt-divider {
            border-top: 1px dashed #6c757d;
            margin: 12px 0;
        }
        .receipt-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 14px;
            margin-bottom: 4px;
        }
        @media print {
            body {
                background: #ffffff;
            }
            .receipt-card {
                border: 0;
                margin: 0 auto;
                padding: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <main class="receipt-card">
        <header class="text-center">
            <h1 class="h5 font-weight-bold mb-1"><?= e($data['nama_outlet']); ?></h1>
            <p class="small mb-0"><?= e($data['alamat_outlet']); ?></p>
            <p class="small mb-0">Telp: <?= e($data['telp_outlet']); ?></p>
        </header>

        <div class="receipt-divider"></div>

        <section aria-label="Informasi transaksi">
            <div class="receipt-row">
                <span>Invoice</span>
                <strong><?= e($data['kode_invoice']); ?></strong>
            </div>
            <div class="receipt-row">
                <span>Tanggal</span>
                <span><?= e((string) ($data['tgl'] ?? '-')); ?></span>
            </div>
            <div class="receipt-row">
                <span>Batas Waktu</span>
                <span><?= e((string) ($data['batas_waktu'] ?? '-')); ?></span>
            </div>
            <div class="receipt-row">
                <span>Pelanggan</span>
                <span><?= e($data['nama_pelanggan']); ?></span>
            </div>
            <div class="receipt-row">
                <span>No Telepon</span>
                <span><?= e($data['telp_pelanggan']); ?></span>
            </div>
            <div class="receipt-row">
                <span>Petugas</span>
                <span><?= e($data['nama_petugas']); ?></span>
            </div>
        </section>

        <div class="receipt-divider"></div>

        <section aria-label="Rincian biaya">
            <div class="receipt-row">
                <strong><?= e($data['nama_paket']); ?></strong>
                <span><?= e((string) $data['qty']); ?> x <?= e(format_rupiah($data['harga_satuan'])); ?></span>
            </div>
            <div class="receipt-row">
                <span>Subtotal</span>
                <span><?= e(format_rupiah($subtotal)); ?></span>
            </div>
            <?php if ($diskonPersen > 0) : ?>
                <div class="receipt-row">
                    <span>Diskon (<?= e((string) $diskonPersen); ?>%)</span>
                    <span>-<?= e(format_rupiah($potongan)); ?></span>
                </div>
            <?php endif; ?>
            <?php if ((float) ($data['biaya_tambahan'] ?? 0) > 0) : ?>
                <div class="receipt-row">
                    <span>Biaya Tambahan</span>
                    <span><?= e(format_rupiah($data['biaya_tambahan'])); ?></span>
                </div>
            <?php endif; ?>
            <?php if ((float) ($data['pajak'] ?? 0) > 0) : ?>
                <div class="receipt-row">
                    <span>Pajak</span>
                    <span><?= e(format_rupiah($data['pajak'])); ?></span>
                </div>
            <?php endif; ?>
        </section>

        <div class="receipt-divider"></div>

        <section aria-label="Ringkasan pembayaran">
            <div class="receipt-row font-weight-bold">
                <span>Total Tagihan</span>
                <span><?= e(format_rupiah($data['total_harga'])); ?></span>
            </div>
            <div class="receipt-row">
                <span>Status Cucian</span>
                <span><?= e(ucfirst((string) $data['status'])); ?></span>
            </div>
            <div class="receipt-row">
                <span>Status Pembayaran</span>
                <strong><?= $isPaid ? 'Lunas' : 'Belum Dibayar'; ?></strong>
            </div>
            <?php if ($isPaid) : ?>
                <div class="receipt-row">
                    <span>Uang Bayar</span>
                    <span><?= e(format_rupiah($data['total_bayar'])); ?></span>
                </div>
                <div class="receipt-row">
                    <span>Kembalian</span>
                    <span><?= e(format_rupiah($kembalian)); ?></span>
                </div>
                <div class="receipt-row">
                    <span>Tanggal Bayar</span>
                    <span><?= e((string) ($data['tgl_pembayaran'] ?? '-')); ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($data['keterangan'])) : ?>
                <div class="receipt-divider"></div>
                <p class="small mb-0"><strong>Catatan:</strong> <?= e($data['keterangan']); ?></p>
            <?php endif; ?>
        </section>

        <div class="receipt-divider"></div>
        <p class="text-center small mb-0">Simpan struk ini sebagai bukti pengambilan cucian.</p>

        <div class="mt-3 d-flex justify-content-center no-print" style="gap: 8px;">
            <button type="button" class="btn btn-primary" onclick="window.print();">Cetak Struk</button>
            <button type="button" class="btn btn-danger" onclick="window.close();">Tutup</button>
        </div>
    </main>
</body>

</html>
