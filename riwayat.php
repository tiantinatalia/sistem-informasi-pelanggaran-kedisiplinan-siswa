<?php
require_once 'auth.php';
require_login();
require_once 'koneksi.php';

$actionError = '';
$actionSuccess = '';
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if ($id !== false && $id > 0 && $action === 'update') {
        $studentId = filter_var($_POST['id_siswa'] ?? null, FILTER_VALIDATE_INT);
        $violationId = filter_var($_POST['id_pelanggaran'] ?? null, FILTER_VALIDATE_INT);
        $dateInput = $_POST['tanggal'] ?? '';
        $date = is_string($dateInput) ? $dateInput : '';
        $validDate = $date !== '' ? DateTime::createFromFormat('Y-m-d', $date) : false;
        $statusInput = $_POST['status'] ?? '';
        $status = is_string($statusInput) ? $statusInput : '';
        $editing = [
            'id_laporan' => $id,
            'id_siswa' => $studentId === false ? '' : $studentId,
            'id_pelanggaran' => $violationId === false ? '' : $violationId,
            'tanggal' => $date,
            'status' => $status
        ];

        if ($studentId === false || $studentId < 1 || $violationId === false || $violationId < 1 ||
            !$validDate || $validDate->format('Y-m-d') !== $date ||
            !in_array($status, ['Menunggu', 'Diproses', 'Selesai'], true)) {
            $actionError = 'Data laporan tidak valid. Periksa kembali siswa, jenis pelanggaran, tanggal, dan status.';
        } else {
            $lookup = mysqli_prepare($conn, 'SELECT s.nama_siswa, jp.nama_pelanggaran
                FROM siswa s
                CROSS JOIN jenis_pelanggaran jp
                WHERE s.id_siswa = ? AND jp.id_pelanggaran = ?
                AND EXISTS (SELECT 1 FROM laporan WHERE id_laporan = ?)');
            $details = null;
            if ($lookup) {
                mysqli_stmt_bind_param($lookup, 'iii', $studentId, $violationId, $id);
                if (mysqli_stmt_execute($lookup)) {
                    $lookupResult = mysqli_stmt_get_result($lookup);
                    $details = mysqli_fetch_assoc($lookupResult);
                } else {
                    error_log('Gagal memvalidasi data laporan: ' . mysqli_stmt_error($lookup));
                }
                mysqli_stmt_close($lookup);
            } else {
                error_log('Gagal menyiapkan validasi data laporan: ' . mysqli_error($conn));
            }

            if (!$details) {
                $actionError = 'Siswa atau jenis pelanggaran tidak ditemukan.';
            } else {
                $description = 'Laporan pelanggaran: ' . $details['nama_siswa'] .
                    ' tercatat melakukan ' . $details['nama_pelanggaran'] . '.';
                $savedStatus = $status === 'Diproses' ? 'Selesai' : $status;
                $stmt = mysqli_prepare($conn, 'UPDATE laporan
                    SET id_siswa = ?, id_pelanggaran = ?, tanggal = ?, keterangan = ?, status = ?
                    WHERE id_laporan = ?');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'iisssi', $studentId, $violationId, $date, $description, $savedStatus, $id);
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header('Location: riwayat.php?updated=1');
                        exit;
                    }
                    error_log('Gagal mengubah laporan: ' . mysqli_stmt_error($stmt));
                    mysqli_stmt_close($stmt);
                } else {
                    error_log('Gagal menyiapkan perubahan laporan: ' . mysqli_error($conn));
                }
                $actionError = 'Perubahan laporan gagal disimpan. Silakan coba lagi.';
            }
        }
    } elseif ($id !== false && $id > 0 && $action === 'status') {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['Menunggu', 'Diproses', 'Selesai'], true)) {
            $savedStatus = $status === 'Diproses' ? 'Selesai' : $status;
            $stmt = mysqli_prepare($conn, 'UPDATE laporan SET status = ? WHERE id_laporan = ?');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'si', $savedStatus, $id);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    header('Location: riwayat.php');
                    exit;
                }
                error_log('Gagal memperbarui status laporan: ' . mysqli_stmt_error($stmt));
                mysqli_stmt_close($stmt);
            } else {
                error_log('Gagal menyiapkan pembaruan status laporan: ' . mysqli_error($conn));
            }
            $actionError = 'Status laporan gagal diperbarui. Silakan coba lagi.';
        }
    } elseif ($id !== false && $id > 0 && $action === 'delete') {
        $stmt = mysqli_prepare($conn, 'DELETE FROM laporan WHERE id_laporan = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

if (($_GET['updated'] ?? '') === '1') {
    $actionSuccess = 'Laporan berhasil diperbarui.';
}

if ($editing === null && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId !== false && $editId > 0) {
        $stmt = mysqli_prepare($conn, 'SELECT id_laporan, id_siswa, id_pelanggaran, tanggal, status
            FROM laporan WHERE id_laporan = ?');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $editId);
            if (mysqli_stmt_execute($stmt)) {
                $editResult = mysqli_stmt_get_result($stmt);
                $editing = mysqli_fetch_assoc($editResult);
            } else {
                error_log('Gagal mengambil laporan untuk diedit: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        } else {
            error_log('Gagal menyiapkan laporan untuk diedit: ' . mysqli_error($conn));
        }
        if (!$editing) {
            $actionError = 'Laporan yang ingin diedit tidak ditemukan.';
        }
    } else {
        $actionError = 'ID laporan tidak valid.';
    }
}

$students = [];
$violations = [];
if ($editing !== null) {
    $studentResult = mysqli_query($conn, 'SELECT id_siswa, nama_siswa, kelas FROM siswa ORDER BY nama_siswa');
    if ($studentResult) {
        while ($student = mysqli_fetch_assoc($studentResult)) {
            $students[] = $student;
        }
    } else {
        error_log('Gagal mengambil daftar siswa untuk edit laporan: ' . mysqli_error($conn));
        $actionError = 'Daftar siswa gagal dimuat.';
    }

    $violationResult = mysqli_query($conn, 'SELECT id_pelanggaran, nama_pelanggaran FROM jenis_pelanggaran ORDER BY nama_pelanggaran');
    if ($violationResult) {
        while ($violation = mysqli_fetch_assoc($violationResult)) {
            $violations[] = $violation;
        }
    } else {
        error_log('Gagal mengambil jenis pelanggaran untuk edit laporan: ' . mysqli_error($conn));
        $actionError = 'Daftar jenis pelanggaran gagal dimuat.';
    }
}

$sql = 'SELECT l.*, s.nama_siswa, s.kelas, jp.nama_pelanggaran, jp.poin
    FROM laporan l
    JOIN siswa s ON s.id_siswa = l.id_siswa
    JOIN jenis_pelanggaran jp ON jp.id_pelanggaran = l.id_pelanggaran
    ORDER BY l.tanggal DESC, l.id_laporan DESC';
$rows = [];
$statusCounts = ['Menunggu' => 0, 'Diproses' => 0, 'Selesai' => 0];
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
        if (isset($statusCounts[$row['status']])) {
            $statusCounts[$row['status']]++;
        }
    }
} else {
    error_log('Gagal mengambil riwayat pelanggaran: ' . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riwayat Pelanggaran</title>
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
            <li><a class="active" href="riwayat.php"><i class="bi bi-clock-history me-2"></i>Riwayat</a></li>
            <li><a href="cetak_laporan.php"><i class="bi bi-printer-fill me-2"></i>Laporan</a></li>
            <?php if ($_SESSION['role'] === 'admin'): ?><li><a href="pengguna.php"><i class="bi bi-person-gear me-2"></i>Pengguna</a></li><?php endif; ?>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
    </aside>
    <main class="content">
        <div class="topbar">
            <div><h1>Riwayat Pelanggaran</h1><small>Semua pelanggaran tercatat</small></div>
            <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>
        </div>
        <?php if ($actionError !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($actionError) ?></div>
        <?php endif; ?>
        <?php if ($actionSuccess !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($actionSuccess) ?></div>
        <?php endif; ?>

        <?php if ($editing !== null): ?>
            <div class="card mb-4">
                <h4>Edit Laporan</h4>
                <form method="post" class="row g-3">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= (int) $editing['id_laporan'] ?>">
                    <div class="col-md-6">
                        <label class="form-label" for="edit_siswa">Nama Siswa</label>
                        <select class="form-select" id="edit_siswa" name="id_siswa" required>
                            <option value="">Pilih siswa</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?= (int) $student['id_siswa'] ?>" <?= (string) $student['id_siswa'] === (string) $editing['id_siswa'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($student['nama_siswa'] . ' - ' . $student['kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_pelanggaran">Jenis Pelanggaran</label>
                        <select class="form-select" id="edit_pelanggaran" name="id_pelanggaran" required>
                            <option value="">Pilih jenis pelanggaran</option>
                            <?php foreach ($violations as $violation): ?>
                                <option value="<?= (int) $violation['id_pelanggaran'] ?>" <?= (string) $violation['id_pelanggaran'] === (string) $editing['id_pelanggaran'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($violation['nama_pelanggaran']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_tanggal">Tanggal</label>
                        <input class="form-control" type="date" id="edit_tanggal" name="tanggal" value="<?= htmlspecialchars($editing['tanggal']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_status">Status</label>
                        <select class="form-select" id="edit_status" name="status" required>
                            <?php foreach (['Menunggu', 'Diproses', 'Selesai'] as $status): ?>
                                <option value="<?= $status ?>" <?= $editing['status'] === $status ? 'selected' : '' ?>>
                                    <?= $status === 'Diproses' ? 'Diproses (otomatis menjadi Selesai)' : $status ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button class="btn-primary-custom" type="submit">Simpan Perubahan</button>
                        <a class="btn btn-outline-secondary" href="riwayat.php">Batal</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="card history-table-card">
            <div class="history-heading">
                <h4>Daftar Riwayat</h4>
                <a class="btn-primary-custom" href="laporan.php"><i class="bi bi-plus-circle me-2"></i>Buat Pelaporan</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>No</th><th>Nama Siswa</th><th>Kelas</th><th>Jenis</th><th>Poin</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="8" class="empty-state">Belum ada riwayat pelanggaran. Buat pelaporan untuk mulai mencatat aktivitas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $i => $row): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($row['nama_siswa']) ?></td>
                                <td><?= htmlspecialchars($row['kelas']) ?></td>
                                <td><?= htmlspecialchars($row['nama_pelanggaran']) ?></td>
                                <td><?= (int) $row['poin'] ?></td>
                                <td><?= htmlspecialchars($row['tanggal']) ?></td>
                                <td>
                                    <form method="post" class="d-flex">
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="id" value="<?= (int) $row['id_laporan'] ?>">
                                        <select class="form-select form-select-sm" name="status" aria-label="Ubah status laporan" onchange="this.form.submit()">
                                            <option value="Menunggu" <?= $row['status'] === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                            <option value="Diproses" <?= $row['status'] === 'Diproses' ? 'selected' : '' ?>>Diproses (otomatis menjadi Selesai)</option>
                                            <option value="Selesai" <?= $row['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a class="btn btn-sm btn-outline-primary" href="riwayat.php?edit=<?= (int) $row['id_laporan'] ?>">Edit</a>
                                        <form method="post" onsubmit="return confirm('Hapus laporan ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $row['id_laporan'] ?>">
                                            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="history-summary">
            <strong><?= count($rows) ?> laporan</strong>
            <span>Menunggu: <?= $statusCounts['Menunggu'] ?></span>
            <span>Diproses: <?= $statusCounts['Diproses'] ?></span>
            <span>Selesai: <?= $statusCounts['Selesai'] ?></span>
            <small>Pilih Diproses untuk otomatis menandai laporan sebagai Selesai. Hapus laporan dengan tombol Hapus.</small>
        </div>
    </main>
</div>
</body>
</html>
