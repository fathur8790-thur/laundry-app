<?php
declare(strict_types=1);

require __DIR__ . '/koneksi.php';

verify_csrf_or_redirect('paket.php');

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID paket tidak valid.');
    redirect_to('paket.php');
}

try {
    $stmt = $conn->prepare('DELETE FROM paket_cuci WHERE id_paket = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected > 0) {
        set_flash('success', 'Data paket berhasil dihapus.');
    } else {
        set_flash('warning', 'Data paket tidak ditemukan.');
    }
} catch (Throwable $e) {
    set_flash('danger', 'Paket tidak dapat dihapus karena masih digunakan pada riwayat transaksi.');
}

redirect_to('paket.php');
