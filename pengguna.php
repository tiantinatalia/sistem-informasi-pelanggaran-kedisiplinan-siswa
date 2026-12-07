<?php
require_once 'auth.php';
require_admin();
require_once 'koneksi.php';

$message = '';
$messageType = 'success';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $nameInput = $_POST['nama'] ?? '';
        $usernameInput = $_POST['username'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $name = trim(is_string($nameInput) ? $nameInput : '');
        $username = trim(is_string($usernameInput) ? $usernameInput : '');
        $password = is_string($passwordInput) ? $passwordInput : '';
        $roleInput = $_POST['role'] ?? '';
        $role = is_string($roleInput) ? $roleInput : '';
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        if ($action === 'update') {
            $editing = [
                'id_pengguna' => $id,
                'nama_lengkap' => $name,
                'username' => $username,
                'role' => $role
            ];
        }

        if ($name === '' || $username === '' || !in_array($role, ['admin', 'petugas'], true) ||
            ($action === 'add' && $password === '')) {
            $message = 'Nama, username, dan role wajib diisi. Password wajib untuk pengguna baru.';
            $messageType = 'danger';
        } elseif ($action === 'update' && ($id === false || $id < 1)) {
            $message = 'ID pengguna tidak valid.';
            $messageType = 'danger';
        } else {
            $canSave = true;

            if ($action === 'update') {
                $currentStmt = mysqli_prepare($conn, 'SELECT role FROM pengguna WHERE id_pengguna = ?');
                if ($currentStmt) {
                    mysqli_stmt_bind_param($currentStmt, 'i', $id);
                    if (mysqli_stmt_execute($currentStmt)) {
                        $currentResult = mysqli_stmt_get_result($currentStmt);
                        $currentUser = mysqli_fetch_assoc($currentResult);
                    } else {
                        error_log('Gagal memeriksa pengguna sebelum diedit: ' . mysqli_stmt_error($currentStmt));
                    }
                    mysqli_stmt_close($currentStmt);
                } else {
                    error_log('Gagal menyiapkan pemeriksaan pengguna: ' . mysqli_error($conn));
                }

                if (empty($currentUser)) {
                    $message = 'Pengguna yang ingin diedit tidak ditemukan.';
                    $messageType = 'danger';
                    $canSave = false;
                } elseif ($id === (int) ($_SESSION['user_id'] ?? 0) && $role !== 'admin') {
                    $message = 'Role akun admin yang sedang digunakan tidak dapat diubah menjadi Petugas.';
                    $messageType = 'danger';
                    $canSave = false;
                } elseif ($currentUser['role'] === 'admin' && $role !== 'admin') {
                    $countResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengguna WHERE role = 'admin'");
                    if ($countResult) {
                        $adminCount = (int) mysqli_fetch_assoc($countResult)['total'];
                        if ($adminCount <= 1) {
                            $message = 'Role admin terakhir tidak dapat diubah.';
                            $messageType = 'danger';
                            $canSave = false;
                        }
                    } else {
                        error_log('Gagal memeriksa jumlah admin: ' . mysqli_error($conn));
                        $message = 'Role pengguna gagal diperbarui. Silakan coba lagi.';
                        $messageType = 'danger';
                        $canSave = false;
                    }
                }
            }

            if ($canSave) {
                if ($action === 'add') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, 'INSERT INTO pengguna (nama_lengkap, username, password, role)
                        VALUES (?, ?, ?, ?)');
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'ssss', $name, $username, $passwordHash, $role);
                    }
                } elseif ($password !== '') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, 'UPDATE pengguna
                        SET nama_lengkap = ?, username = ?, password = ?, role = ?
                        WHERE id_pengguna = ?');
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'ssssi', $name, $username, $passwordHash, $role, $id);
                    }
                } else {
                    $stmt = mysqli_prepare($conn, 'UPDATE pengguna
                        SET nama_lengkap = ?, username = ?, role = ?
                        WHERE id_pengguna = ?');
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'sssi', $name, $username, $role, $id);
                    }
                }

                if (!isset($stmt) || !$stmt) {
                    error_log('Gagal menyiapkan penyimpanan pengguna: ' . mysqli_error($conn));
                    $message = 'Data pengguna gagal disimpan. Silakan coba lagi.';
                    $messageType = 'danger';
                } elseif (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    header('Location: pengguna.php?status=' . ($action === 'add' ? 'added' : 'updated'));
                    exit;
                } else {
                    $errorNumber = mysqli_stmt_errno($stmt);
                    error_log('Gagal menyimpan pengguna: ' . mysqli_stmt_error($stmt));
                    $message = $errorNumber === 1062
                        ? 'Username sudah digunakan. Pilih username yang berbeda.'
                        : 'Data pengguna gagal disimpan. Silakan coba lagi.';
                    $messageType = 'danger';
                    mysqli_stmt_close($stmt);
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            $message = 'ID pengguna tidak valid.';
            $messageType = 'danger';
        } elseif ($id === (int) ($_SESSION['user_id'] ?? 0)) {
            $message = 'Akun yang sedang digunakan tidak dapat dihapus.';
            $messageType = 'danger';
        } else {
            $userStmt = mysqli_prepare($conn, 'SELECT role FROM pengguna WHERE id_pengguna = ?');
            $targetUser = null;
            if ($userStmt) {
                mysqli_stmt_bind_param($userStmt, 'i', $id);
                if (mysqli_stmt_execute($userStmt)) {
                    $userResult = mysqli_stmt_get_result($userStmt);
                    $targetUser = mysqli_fetch_assoc($userResult);
                } else {
                    error_log('Gagal memeriksa pengguna sebelum dihapus: ' . mysqli_stmt_error($userStmt));
                }
                mysqli_stmt_close($userStmt);
            } else {
                error_log('Gagal menyiapkan pemeriksaan pengguna: ' . mysqli_error($conn));
            }

            if (!$targetUser) {
                $message = 'Pengguna yang ingin dihapus tidak ditemukan.';
                $messageType = 'danger';
            } else {
                $canDelete = true;
                if ($targetUser['role'] === 'admin') {
                    $countResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengguna WHERE role = 'admin'");
                    if ($countResult) {
                        $adminCount = (int) mysqli_fetch_assoc($countResult)['total'];
                        if ($adminCount <= 1) {
                            $message = 'Admin terakhir tidak dapat dihapus.';
                            $messageType = 'danger';
                            $canDelete = false;
                        }
                    } else {
                        error_log('Gagal memeriksa jumlah admin: ' . mysqli_error($conn));
                        $message = 'Pengguna gagal dihapus. Silakan coba lagi.';
                        $messageType = 'danger';
                        $canDelete = false;
                    }
                }

                if ($canDelete) {
                    $stmt = mysqli_prepare($conn, 'DELETE FROM pengguna WHERE id_pengguna = ?');
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'i', $id);
                        if (mysqli_stmt_execute($stmt)) {
                            mysqli_stmt_close($stmt);
                            header('Location: pengguna.php?status=deleted');
                            exit;
                        }
                        error_log('Gagal menghapus pengguna: ' . mysqli_stmt_error($stmt));
                        mysqli_stmt_close($stmt);
                    } else {
                        error_log('Gagal menyiapkan penghapusan pengguna: ' . mysqli_error($conn));
                    }
                    $message = 'Pengguna gagal dihapus. Silakan coba lagi.';
                    $messageType = 'danger';
                }
            }
        }
    }
}

$statusMessages = [
    'added' => 'Pengguna berhasil ditambahkan.',
    'updated' => 'Pengguna berhasil diperbarui.',
    'deleted' => 'Pengguna berhasil dihapus.'
];
$status = $_GET['status'] ?? '';
if (is_string($status) && isset($statusMessages[$status])) {
    $message = $statusMessages[$status];
}

if ($editing === null && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId !== false && $editId > 0) {
        $stmt = mysqli_prepare($conn, 'SELECT id_pengguna, nama_lengkap, username, role
            FROM pengguna WHERE id_pengguna = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $editId);
            if (mysqli_stmt_execute($stmt)) {
                $editResult = mysqli_stmt_get_result($stmt);
                $editing = mysqli_fetch_assoc($editResult);
            } else {
                error_log('Gagal mengambil pengguna untuk diedit: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        } else {
            error_log('Gagal menyiapkan pengguna untuk diedit: ' . mysqli_error($conn));
        }
        if (!$editing) {
            $message = 'Pengguna yang ingin diedit tidak ditemukan.';
            $messageType = 'danger';
        }
    } else {
        $message = 'ID pengguna tidak valid.';
        $messageType = 'danger';
    }
}

$rows = [];
$result = mysqli_query($conn, 'SELECT id_pengguna, nama_lengkap, username, role, created_at
    FROM pengguna ORDER BY nama_lengkap');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
} else {
    error_log('Gagal mengambil daftar pengguna: ' . mysqli_error($conn));
    if ($message === '') {
        $message = 'Daftar pengguna gagal dimuat.';
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengguna</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="dashboard.css?v=20261130-mutedrose">
</head>
<body class="dashboard-body">
<div class="dashboard-shell">
    <aside class="sidebar">
        <div class="brand"><div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div><h3>ADMIN</h3></div>
        <ul class="nav-menu">
            <li><a href="dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a></li>
            <li><a href="siswa.php"><i class="bi bi-people-fill me-2"></i>Data Siswa</a></li>
            <li><a href="pelanggaran.php"><i class="bi bi-exclamation-triangle-fill me-2"></i>Jenis Pelanggaran</a></li>
            <li><a href="laporan.php"><i class="bi bi-file-earmark-text-fill me-2"></i>Pelaporan</a></li>
            <li><a href="riwayat.php"><i class="bi bi-clock-history me-2"></i>Riwayat</a></li>
            <li><a href="cetak_laporan.php"><i class="bi bi-printer-fill me-2"></i>Laporan</a></li>
            <li><a class="active" href="pengguna.php"><i class="bi bi-person-gear me-2"></i>Pengguna</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
    </aside>
    <main class="content">
        <div class="topbar">
            <div><h1>Pengguna</h1><small>Kelola akun admin dan petugas</small></div>
            <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>
        </div>
        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <h4><?= $editing ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h4>
            <form method="post" class="row g-3">
                <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
                <?php if ($editing): ?>
                    <input type="hidden" name="id" value="<?= (int) $editing['id_pengguna'] ?>">
                <?php endif; ?>
                <div class="col-md-3">
                    <label class="form-label" for="nama">Nama Lengkap</label>
                    <input class="form-control" id="nama" name="nama" value="<?= htmlspecialchars($editing['nama_lengkap'] ?? '') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-control" id="username" name="username" value="<?= htmlspecialchars($editing['username'] ?? '') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="password">Password <?= $editing ? '(opsional)' : '' ?></label>
                    <input type="password" class="form-control" id="password" name="password" <?= $editing ? '' : 'required' ?>>
                    <?php if ($editing): ?>
                        <small class="text-muted">Kosongkan jika tidak ingin mengganti password.</small>
                    <?php endif; ?>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="role">Role</label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="admin" <?= ($editing['role'] ?? 'admin') === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="petugas" <?= ($editing['role'] ?? '') === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                    </select>
                </div>
                <div class="col-12">
                    <button class="btn-primary-custom" type="submit"><?= $editing ? 'Simpan Perubahan' : 'Simpan' ?></button>
                    <?php if ($editing): ?>
                        <a class="btn btn-outline-secondary ms-2" href="pengguna.php">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>No</th><th>Nama</th><th>Username</th><th>Role</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars(ucfirst($row['role'])) ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a class="btn btn-sm btn-outline-primary" href="pengguna.php?edit=<?= (int) $row['id_pengguna'] ?>">Edit</a>
                                    <?php if ((int) $row['id_pengguna'] !== (int) ($_SESSION['user_id'] ?? 0)): ?>
                                        <form method="post" onsubmit="return confirm('Hapus pengguna ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $row['id_pengguna'] ?>">
                                            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted align-self-center">Akun aktif</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
</body>
</html>
