<?php
declare(strict_types=1);

require __DIR__ . '/koneksi.php';

verify_csrf_or_redirect('outlet.php');

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID outlet tidak valid.');
    redirect_to('outlet.php');
}

try {
    $stmt = $conn->prepare('DELETE FROM outlet WHERE id_outlet = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected > 0) {
        set_flash('success', 'Data outlet berhasil dihapus.');
    } else {
        set_flash('warning', 'Data outlet tidak ditemukan.');
    }
} catch (Throwable $e) {
    set_flash('danger', 'Outlet tidak dapat dihapus karena masih terkait dengan data transaksi atau paket aktif.');
}

redirect_to('outlet.php');
