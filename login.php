<?php
require_once 'auth.php';

$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Pelaporan Pelanggaran Siswa</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css?v=20261130-mutedrose">
</head>

<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-logo" aria-label="Ikon laporan"><i class="bi bi-file-earmark-check-fill" aria-hidden="true"></i></div>

            <h2 class="login-title">Sistem Pelaporan</h2>
            <p class="login-subtitle">Pelanggaran Kedisiplinan Siswa</p>

            <?php if ($error == 'username'): ?>
                <div class="alert alert-danger">
                    Username atau password salah!
                </div>
            <?php elseif ($error == 'empty'): ?>
                <div class="alert alert-warning">
                    Username dan password wajib diisi!
                </div>
            <?php endif; ?>

            <form action="proses_login.php" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        placeholder="Masukkan username"
                        value="admin"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Masukkan password"
                        value="123"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn-login">Login</button>
            </form>

            <div class="login-footer">
                <p>Ã‚Â© 2026 Sistem Informasi Sekolah</p>
            </div>
        </div>
    </div>
</body>
</html>
