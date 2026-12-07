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
        $nis = trim(is_string($_POST['nis'] ?? null) ? $_POST['nis'] : '');
        $name = trim(is_string($_POST['nama_siswa'] ?? null) ? $_POST['nama_siswa'] : '');
        $gender = $_POST['jenis_kelamin'] ?? '';
        $class = trim(is_string($_POST['kelas'] ?? null) ? $_POST['kelas'] : '');
        $major = $_POST['jurusan'] ?? '';
        $address = trim(is_string($_POST['alamat'] ?? null) ? $_POST['alamat'] : '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        if ($action === 'update') {
            $editing = [
                'id_siswa' => $id,
                'nis' => $nis,
                'nama_siswa' => $name,
                'jenis_kelamin' => $gender,
                'kelas' => $class,
                'jurusan' => $major,
                'alamat' => $address
            ];
        }

        if ($nis === '' || $name === '' || $class === '' ||
            !in_array($gender, ['L', 'P'], true) || !in_array($major, ['RPL', 'DKV'], true)) {
            $message = 'Lengkapi data siswa dan pilih jenis kelamin serta jurusan yang tersedia.';
            $messageType = 'danger';
        } elseif ($action === 'update' && ($id === false || $id < 1)) {
            $message = 'ID siswa tidak valid.';
            $messageType = 'danger';
        } else {
            if ($action === 'add') {
                $stmt = mysqli_prepare($conn, 'INSERT INTO siswa
                    (nis, nama_siswa, jenis_kelamin, kelas, jurusan, alamat)
                    VALUES (?, ?, ?, ?, ?, ?)');
            } else {
                $stmt = mysqli_prepare($conn, 'UPDATE siswa
                    SET nis = ?, nama_siswa = ?, jenis_kelamin = ?, kelas = ?, jurusan = ?, alamat = ?
                    WHERE id_siswa = ?');
            }

            if ($stmt) {
                if ($action === 'add') {
                    mysqli_stmt_bind_param($stmt, 'ssssss', $nis, $name, $gender, $class, $major, $address);
                } else {
                    mysqli_stmt_bind_param($stmt, 'ssssssi', $nis, $name, $gender, $class, $major, $address, $id);
                }

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    if ($action === 'update') {
                        header('Location: siswa.php?status=updated');
                        exit;
                    }
                    $message = 'Data siswa berhasil ditambahkan.';
                } else {
                    error_log('Gagal menyimpan data siswa: ' . mysqli_stmt_error($stmt));
                    $message = mysqli_stmt_errno($stmt) === 1062
                        ? 'NIS sudah digunakan. Gunakan NIS yang berbeda.'
                        : 'Data siswa gagal disimpan. Silakan coba lagi.';
                    $messageType = 'danger';
                    mysqli_stmt_close($stmt);
                }
            } else {
                error_log('Gagal menyiapkan penyimpanan data siswa: ' . mysqli_error($conn));
                $message = 'Data siswa gagal disimpan. Silakan coba lagi.';
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM siswa WHERE id_siswa = ?');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $id);
                if (mysqli_stmt_execute($stmt)) {
                    $message = 'Data siswa berhasil dihapus.';
                } else {
                    error_log('Gagal menghapus data siswa: ' . mysqli_stmt_error($stmt));
                    $message = 'Data siswa gagal dihapus. Data mungkin masih digunakan dalam laporan.';
                    $messageType = 'danger';
                }
                mysqli_stmt_close($stmt);
            } else {
                error_log('Gagal menyiapkan penghapusan data siswa: ' . mysqli_error($conn));
                $message = 'Data siswa gagal dihapus. Silakan coba lagi.';
                $messageType = 'danger';
            }
        }
    }
}

if (($_GET['status'] ?? '') === 'updated') {
    $message = 'Data siswa berhasil diperbarui.';
}

if ($editing === null && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId !== false && $editId > 0) {
        $stmt = mysqli_prepare($conn, 'SELECT id_siswa, nis, nama_siswa, jenis_kelamin, kelas, jurusan, alamat
            FROM siswa WHERE id_siswa = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $editId);
            if (mysqli_stmt_execute($stmt)) {
                $editResult = mysqli_stmt_get_result($stmt);
                $editing = mysqli_fetch_assoc($editResult);
            } else {
                error_log('Gagal mengambil data siswa untuk diedit: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        } else {
            error_log('Gagal menyiapkan data siswa untuk diedit: ' . mysqli_error($conn));
        }
        if (!$editing) {
            $message = 'Data siswa yang ingin diedit tidak ditemukan.';
            $messageType = 'danger';
        }
    } else {
        $message = 'ID siswa tidak valid.';
        $messageType = 'danger';
    }
}

$rows = [];
$result = mysqli_query($conn, 'SELECT * FROM siswa ORDER BY nama_siswa');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
} else {
    error_log('Gagal mengambil daftar siswa: ' . mysqli_error($conn));
    if ($message === '') {
        $message = 'Daftar siswa gagal dimuat.';
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Data Siswa</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"><link rel="stylesheet" href="dashboard.css?v=20261130-mutedrose"></head>
<body class="dashboard-body"><div class="dashboard-shell"><aside class="sidebar"><div class="brand"><div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div><h3>ADMIN</h3></div><ul class="nav-menu"><li><a href="dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a></li><li><a class="active" href="siswa.php"><i class="bi bi-people-fill me-2"></i>Data Siswa</a></li><li><a href="pelanggaran.php"><i class="bi bi-exclamation-triangle-fill me-2"></i>Jenis Pelanggaran</a></li><li><a href="laporan.php"><i class="bi bi-file-earmark-text-fill me-2"></i>Pelaporan</a></li><li><a href="riwayat.php"><i class="bi bi-clock-history me-2"></i>Riwayat</a></li><li><a href="cetak_laporan.php"><i class="bi bi-printer-fill me-2"></i>Laporan</a></li><?php if($_SESSION['role']==='admin'): ?><li><a href="pengguna.php"><i class="bi bi-person-gear me-2"></i>Pengguna</a></li><?php endif; ?><li><a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li></ul></aside>
<main class="content">
    <div class="topbar">
        <div><h1>Data Siswa</h1><small>Kelola data siswa</small></div>
        <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>
    </div>
    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <h4><?= $editing ? 'Edit Siswa' : 'Tambah Siswa' ?></h4>
        <form method="post" class="row g-3">
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
            <?php if ($editing): ?>
                <input type="hidden" name="id" value="<?= (int) $editing['id_siswa'] ?>">
            <?php endif; ?>
            <div class="col-md-3">
                <label class="form-label" for="nis">NIS</label>
                <input class="form-control" id="nis" name="nis" value="<?= htmlspecialchars($editing['nis'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="nama_siswa">Nama</label>
                <input class="form-control" id="nama_siswa" name="nama_siswa" value="<?= htmlspecialchars($editing['nama_siswa'] ?? '') ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="jenis_kelamin">Jenis Kelamin</label>
                <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                    <option value="">Pilih jenis kelamin</option>
                    <option value="L" <?= ($editing['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="P" <?= ($editing['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="kelas">Kelas</label>
                <input class="form-control" id="kelas" name="kelas" value="<?= htmlspecialchars($editing['kelas'] ?? '') ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="jurusan">Jurusan</label>
                <select class="form-select" id="jurusan" name="jurusan" required>
                    <option value="">Pilih jurusan</option>
                    <option value="RPL" <?= ($editing['jurusan'] ?? '') === 'RPL' ? 'selected' : '' ?>>RPL</option>
                    <option value="DKV" <?= ($editing['jurusan'] ?? '') === 'DKV' ? 'selected' : '' ?>>DKV</option>
                </select>
            </div>
            <div class="col-md-12">
                <label class="form-label" for="alamat">Alamat</label>
                <input class="form-control" id="alamat" name="alamat" value="<?= htmlspecialchars($editing['alamat'] ?? '') ?>">
            </div>
            <div class="col-12">
                <button class="btn-primary-custom" type="submit"><?= $editing ? 'Simpan Perubahan' : 'Simpan' ?></button>
                <?php if ($editing): ?>
                    <a href="siswa.php" class="btn btn-outline-secondary ms-2">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>No</th><th>NIS</th><th>Nama</th><th>JK</th><th>Kelas</th><th>Jurusan</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($row['nis']) ?></td>
                        <td><?= htmlspecialchars($row['nama_siswa']) ?></td>
                        <td><?= htmlspecialchars($row['jenis_kelamin']) ?></td>
                        <td><?= htmlspecialchars($row['kelas']) ?></td>
                        <td><?= htmlspecialchars($row['jurusan']) ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a class="btn btn-sm btn-outline-primary" href="siswa.php?edit=<?= (int) $row['id_siswa'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Hapus data siswa ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $row['id_siswa'] ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main></div></body></html>



