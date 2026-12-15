<?php
declare(strict_types=1);

require __DIR__ . '/koneksi.php';

verify_csrf_or_redirect('pengguna.php');

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    set_flash('danger', 'ID pengguna tidak valid.');
    redirect_to('pengguna.php');
}

if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
    set_flash('danger', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
    redirect_to('pengguna.php');
}

try {
    $stmt = $conn->prepare('DELETE FROM user WHERE id_user = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected > 0) {
        set_flash('success', 'Data pengguna berhasil dihapus.');
    } else {
        set_flash('warning', 'Data pengguna tidak ditemukan.');
    }
} catch (Throwable $e) {
    set_flash('danger', 'Gagal menghapus data pengguna.');
}

redirect_to('pengguna.php');
