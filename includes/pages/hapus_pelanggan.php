<?php
declare(strict_types=1);

if (($_SESSION['role'] ?? '') !== 'admin') {
    set_flash('danger', 'Hanya administrator yang dapat menghapus data pelanggan.');
    redirect_to('pelanggan.php');
}

verify_csrf_or_redirect('pelanggan.php');

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID pelanggan tidak valid.');
    redirect_to('pelanggan.php');
}

try {
    $stmt = $conn->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected > 0) {
        set_flash('success', 'Data pelanggan berhasil dihapus.');
    } else {
        set_flash('warning', 'Data pelanggan tidak ditemukan.');
    }
} catch (Throwable $e) {
    set_flash('danger', 'Data pelanggan gagal dihapus.');
}

redirect_to('pelanggan.php');
