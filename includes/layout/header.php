<?php
declare(strict_types=1);

$currentRole = (string) ($_SESSION['role'] ?? '');
$currentUsername = (string) ($_SESSION['username'] ?? '');
$pageTitle = isset($title) && is_string($title) && $title !== '' ? $title : 'Dashboard';
$roleTitle = role_label($currentRole);
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?= e($pageTitle); ?> | <?= e($roleTitle); ?> Laundry</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no" />
    <link rel="icon" href="../assets/img/icon.ico" type="image/x-icon" />

    <script src="../assets/js/plugin/webfont/webfont.min.js"></script>
    <script>
        WebFont.load({
            google: {
                "families": ["Lato:300,400,700,900"]
            },
            custom: {
                "families": ["Flaticon", "Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"],
                urls: ['../assets/css/fonts.min.css']
            },
            active: function() {
                sessionStorage.fonts = true;
            }
        });
    </script>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/atlantis.min.css">
    <link rel="stylesheet" href="../assets/css/app-overrides.css">
</head>

<body>
    <a href="#main-content" class="sr-only sr-only-focusable p-2 bg-white text-dark">Lewati ke konten utama</a>
    <div class="wrapper">
        <header class="main-header">
            <div class="logo-header" data-background-color="blue">
                <a href="index.php" class="logo" aria-label="Beranda Dashboard">
                    <img src="../assets/img/logo.svg" alt="Aplikasi Laundry" class="navbar-brand" width="120" height="32">
                </a>
                <button class="navbar-toggler sidenav-toggler ml-auto" type="button" data-toggle="collapse" data-target="collapse" aria-expanded="false" aria-label="Buka menu samping">
                    <span class="navbar-toggler-icon">
                        <i class="icon-menu" aria-hidden="true"></i>
                    </span>
                </button>
                <button class="topbar-toggler more" type="button" aria-label="Buka menu profil">
                    <i class="icon-options-vertical" aria-hidden="true"></i>
                </button>
                <div class="nav-toggle">
                    <button class="btn btn-toggle toggle-sidebar" type="button" aria-label="Tampilkan atau sembunyikan sidebar">
                        <i class="icon-menu" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <nav class="navbar navbar-header navbar-expand-lg" data-background-color="blue2" aria-label="Navigasi atas">
                <div class="container-fluid">
                    <div class="collapse" id="search-nav"></div>
                    <ul class="navbar-nav topbar-nav ml-md-auto align-items-center">
                        <li class="nav-item dropdown hidden-caret">
                            <a class="dropdown-toggle profile-pic" data-toggle="dropdown" href="#" role="button" aria-expanded="false" aria-label="Menu akun <?= e($currentUsername); ?>">
                                <div class="avatar-sm">
                                    <img src="../assets/img/profile.jpg" alt="" class="avatar-img rounded-circle" width="40" height="40">
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-user animated fadeIn">
                                <div class="dropdown-user-scroll scrollbar-outer">
                                    <li>
                                        <div class="user-box">
                                            <div class="avatar-lg">
                                                <img src="../assets/img/profile.jpg" alt="" class="avatar-img rounded" width="60" height="60">
                                            </div>
                                            <div class="u-text">
                                                <h4><?= e($currentUsername); ?></h4>
                                                <p class="text-muted"><?= e($roleTitle); ?></p>
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="logout.php">Keluar</a>
                                    </li>
                                </div>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>

        <aside class="sidebar sidebar-style-2" aria-label="Menu navigasi utama">
            <div class="sidebar-wrapper scrollbar scrollbar-inner">
                <div class="sidebar-content">
                    <div class="user">
                        <div class="avatar-sm float-left mr-2">
                            <img src="../assets/img/profile.jpg" alt="" class="avatar-img rounded-circle" width="40" height="40">
                        </div>
                        <div class="info">
                            <span class="d-block font-weight-bold">
                                <?= e($currentUsername); ?>
                                <span class="user-level"><?= e($roleTitle); ?></span>
                            </span>
                        </div>
                    </div>

                    <nav aria-label="Menu sidebar">
                        <ul class="nav nav-primary">
                            <li class="nav-item <?= ($activeNav === 'dashboard' || $pageTitle === 'Selamat Datang di Aplikasi Pengelolaan Laundry') ? 'active' : ''; ?>">
                                <a href="index.php">
                                    <i class="fas fa-home" aria-hidden="true"></i>
                                    <p>Dashboard</p>
                                </a>
                            </li>
                            <li class="nav-section">
                                <span class="sidebar-mini-icon">
                                    <i class="fa fa-ellipsis-h" aria-hidden="true"></i>
                                </span>
                                <h2 class="text-section">MENU</h2>
                            </li>

                            <?php if (in_array($currentRole, ['admin', 'kasir'], true)) : ?>
                                <li class="nav-item <?= ($activeNav === 'pelanggan' || $pageTitle === 'Data Pelanggan') ? 'active' : ''; ?>">
                                    <a href="pelanggan.php">
                                        <i class="fas fa-users" aria-hidden="true"></i>
                                        <p>Pelanggan</p>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if ($currentRole === 'admin') : ?>
                                <li class="nav-item <?= ($activeNav === 'pengguna' || $pageTitle === 'Data Pengguna') ? 'active' : ''; ?>">
                                    <a href="pengguna.php">
                                        <i class="fas fa-users-cog" aria-hidden="true"></i>
                                        <p>Pengguna</p>
                                    </a>
                                </li>
                                <li class="nav-item <?= ($activeNav === 'outlet' || $pageTitle === 'Data Outlet') ? 'active' : ''; ?>">
                                    <a href="outlet.php">
                                        <i class="fas fa-shopping-basket" aria-hidden="true"></i>
                                        <p>Outlet</p>
                                    </a>
                                </li>
                                <li class="nav-item <?= ($activeNav === 'paket' || $pageTitle === 'Data Paket') ? 'active' : ''; ?>">
                                    <a href="paket.php">
                                        <i class="fas fa-box" aria-hidden="true"></i>
                                        <p>Paket</p>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (in_array($currentRole, ['admin', 'kasir'], true)) : ?>
                                <li class="nav-item <?= ($activeNav === 'transaksi' || $pageTitle === 'Data Transaksi') ? 'active' : ''; ?>">
                                    <a href="transaksi.php">
                                        <i class="fas fa-hand-holding-usd" aria-hidden="true"></i>
                                        <p>Transaksi</p>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <li class="nav-item <?= ($activeNav === 'laporan' || $pageTitle === 'Data Laporan') ? 'active' : ''; ?>">
                                <a href="laporan.php">
                                    <i class="fas fa-print" aria-hidden="true"></i>
                                    <p>Laporan</p>
                                </a>
                            </li>
                            <li class="mx-4 mt-2">
                                <a href="logout.php" onclick="return confirm('Keluar dari aplikasi?');" class="btn btn-primary btn-block">
                                    <span class="btn-label mr-2"><i class="fas fa-sign-out-alt" aria-hidden="true"></i></span>Keluar
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </aside>

        <div class="main-panel">
            <main id="main-content" class="content">
