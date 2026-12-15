<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
start_secure_session();

if (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'kasir', 'owner'], true)) {
    redirect_to($_SESSION['role'] . '/index.php');
}

$flash = get_flash();
$legacyMessage = isset($_GET['message']) ? trim((string) $_GET['message']) : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <title>Login | Aplikasi Pengelolaan Laundry</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="assets/login/images/icons/favicon.ico" />
    <link rel="stylesheet" type="text/css" href="assets/login/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="assets/login/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="assets/login/fonts/Linearicons-Free-v1.0.0/icon-font.min.css">
    <link rel="stylesheet" type="text/css" href="assets/login/vendor/animate/animate.css">
    <link rel="stylesheet" type="text/css" href="assets/login/vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" type="text/css" href="assets/login/vendor/animsition/css/animsition.min.css">
    <link rel="stylesheet" type="text/css" href="assets/login/css/util.css">
    <link rel="stylesheet" type="text/css" href="assets/login/css/main.css">
    <link rel="stylesheet" type="text/css" href="assets/css/app-overrides.css">
</head>

<body>
    <main class="limiter">
        <div class="container-login100" style="background-image: url('assets/login/images/bg-01.jpg');">
            <div class="wrap-login100 p-t-30 p-b-50">
                <h1 class="login100-form-title p-b-41">
                    Aplikasi Laundry
                </h1>
                <form class="login100-form validate-form p-b-33 p-t-5" action="cek_login.php" method="post">
                    <?= csrf_field(); ?>
                    <?php if ($flash !== null) : ?>
                        <div class="px-4 pt-3">
                            <div class="alert alert-<?= e($flash['type']); ?> mb-0" role="alert">
                                <?= e($flash['message']); ?>
                            </div>
                        </div>
                    <?php elseif ($legacyMessage !== '') : ?>
                        <div class="px-4 pt-3">
                            <div class="alert alert-danger mb-0" role="alert">
                                <?= e($legacyMessage); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="wrap-input100 validate-input" data-validate="Masukkan username">
                        <label for="login-username" class="sr-only">Username</label>
                        <input id="login-username" class="input100" type="text" name="username" placeholder="Username" autocomplete="username" required>
                        <span class="focus-input100" data-placeholder="&#xe82a;" aria-hidden="true"></span>
                    </div>

                    <div class="wrap-input100 validate-input" data-validate="Masukkan password">
                        <label for="login-password" class="sr-only">Password</label>
                        <input id="login-password" class="input100" type="password" name="password" placeholder="Password" autocomplete="current-password" required>
                        <span class="focus-input100" data-placeholder="&#xe80f;" aria-hidden="true"></span>
                    </div>

                    <div class="container-login100-form-btn m-t-32">
                        <button class="login100-form-btn" type="submit">
                            Masuk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="assets/login/vendor/jquery/jquery-3.2.1.min.js"></script>
    <script src="assets/login/vendor/animsition/js/animsition.min.js"></script>
    <script src="assets/login/vendor/bootstrap/js/popper.js"></script>
    <script src="assets/login/vendor/bootstrap/js/bootstrap.min.js"></script>
    <script src="assets/login/js/main.js"></script>
</body>

</html>
