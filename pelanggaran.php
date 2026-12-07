<?php
require_once 'auth.php';
require_login();
require_once 'koneksi.php';

$message = '';
$messageType = 'success';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $name = trim($_POST['nama'] ?? '');
        $points = filter_var($_POST['poin'] ?? null, FILTER_VALIDATE_INT);

        if ($name === '' || $points === false || $points < 1) {
            $message = 'Nama pelanggaran dan skor (minimal 1) wajib diisi dengan benar.';
            $messageType = 'danger';
        } elseif ($action === 'add') {
            $stmt = mysqli_prepare($conn, 'INSERT INTO jenis_pelanggaran (nama_pelanggaran, poin) VALUES (?, ?)');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'si', $name, $points);
                if (mysqli_stmt_execute($stmt)) {
                    $message = 'Jenis pelanggaran berhasil ditambahkan.';
                } else {
                    error_log('Gagal menambahkan jenis pelanggaran: ' . mysqli_stmt_error($stmt));
                    $message = 'Jenis pelanggaran gagal ditambahkan. Silakan coba lagi.';
                    $messageType = 'danger';
                }
                mysqli_stmt_close($stmt);
            } else {
                error_log('Gagal menyiapkan query tambah jenis pelanggaran: ' . mysqli_error($conn));
                $message = 'Jenis pelanggaran gagal ditambahkan. Silakan coba lagi.';
                $messageType = 'danger';
            }
        } else {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                $message = 'Data jenis pelanggaran tidak valid.';
                $messageType = 'danger';
            } else {
                $stmt = mysqli_prepare($conn, 'UPDATE jenis_pelanggaran SET nama_pelanggaran = ?, poin = ? WHERE id_pelanggaran = ?');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sii', $name, $points, $id);
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header('Location: pelanggaran.php?status=updated');
                        exit;
                    }
                    error_log('Gagal mengubah jenis pelanggaran: ' . mysqli_stmt_error($stmt));
                    mysqli_stmt_close($stmt);
                } else {
                    error_log('Gagal menyiapkan query ubah jenis pelanggaran: ' . mysqli_error($conn));
                }
                $message = 'Perubahan jenis pelanggaran gagal disimpan. Silakan coba lagi.';
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM jenis_pelanggaran WHERE id_pelanggaran = ?');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $id);
                if (mysqli_stmt_execute($stmt)) {
                    $message = 'Jenis pelanggaran berhasil dihapus.';
                } else {
                    error_log('Gagal menghapus jenis pelanggaran: ' . mysqli_stmt_error($stmt));
                    $message = 'Jenis pelanggaran gagal dihapus. Data mungkin masih digunakan dalam laporan.';
                    $messageType = 'danger';
                }
                mysqli_stmt_close($stmt);
            } else {
                error_log('Gagal menyiapkan query hapus jenis pelanggaran: ' . mysqli_error($conn));
                $message = 'Jenis pelanggaran gagal dihapus. Silakan coba lagi.';
                $messageType = 'danger';
            }
        }
    }
}

if (isset($_GET['status']) && $_GET['status'] === 'updated') {
    $message = 'Jenis pelanggaran berhasil diperbarui.';
}

if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId !== false && $editId > 0) {
        $stmt = mysqli_prepare($conn, 'SELECT id_pelanggaran, nama_pelanggaran, poin FROM jenis_pelanggaran WHERE id_pelanggaran = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $editId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $editing = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
        }
        if (!$editing && $message === '') {
            $message = 'Jenis pelanggaran yang ingin diedit tidak ditemukan.';
            $messageType = 'danger';
        }
    }
}

$rows = [];
$result = mysqli_query($conn, 'SELECT * FROM jenis_pelanggaran ORDER BY nama_pelanggaran');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
} else {
    error_log('Gagal mengambil daftar jenis pelanggaran: ' . mysqli_error($conn));
    $message = 'Daftar jenis pelanggaran gagal dimuat.';
    $messageType = 'danger';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jenis Pelanggaran</title>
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
            <li><a class="active" href="pelanggaran.php"><i class="bi bi-exclamation-triangle-fill me-2"></i>Jenis Pelanggaran</a></li>
            <li><a href="laporan.php"><i class="bi bi-file-earmark-text-fill me-2"></i>Pelaporan</a></li>
            <li><a href="riwayat.php"><i class="bi bi-clock-history me-2"></i>Riwayat</a></li>
            <li><a href="cetak_laporan.php"><i class="bi bi-printer-fill me-2"></i>Laporan</a></li>
            <?php if ($_SESSION['role'] === 'admin'): ?><li><a href="pengguna.php"><i class="bi bi-person-gear me-2"></i>Pengguna</a></li><?php endif; ?>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
    </aside>
    <main class="content">
        <div class="topbar">
            <div><h1>Jenis Pelanggaran</h1><small>Kelola kategori dan skor</small></div>
            <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <h4><?= $editing ? 'Edit Jenis Pelanggaran' : 'Tambah Jenis Pelanggaran' ?></h4>
            <form method="post" class="row g-3">
                <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
                <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id_pelanggaran'] ?>"><?php endif; ?>
                <div class="col-md-8">
                    <label class="form-label" for="nama">Nama Pelanggaran</label>
                    <input class="form-control" id="nama" name="nama" value="<?= htmlspecialchars($editing['nama_pelanggaran'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="poin">Skor</label>
                    <input class="form-control" id="poin" type="number" min="1" name="poin" value="<?= isset($editing['poin']) ? (int) $editing['poin'] : '' ?>" required>
                </div>
                <div class="col-12">
                    <button class="btn-primary-custom" type="submit"><?= $editing ? 'Simpan Perubahan' : 'Simpan' ?></button>
                    <?php if ($editing): ?><a href="pelanggaran.php" class="btn btn-outline-secondary ms-2">Batal</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>No</th><th>Jenis Pelanggaran</th><th>Skor</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($row['nama_pelanggaran']) ?></td>
                            <td><?= (int) $row['poin'] ?></td>
                            <td class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="pelanggaran.php?edit=<?= (int) $row['id_pelanggaran'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Hapus jenis pelanggaran ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $row['id_pelanggaran'] ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                                </form>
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

