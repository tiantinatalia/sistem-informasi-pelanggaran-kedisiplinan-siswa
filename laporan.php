<?php
require_once 'auth.php';
require_login();
require_once 'koneksi.php';

$message = '';
$messageType = 'success';
$selectedStudent = '';
$selectedViolation = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedStudent = $_POST['id_siswa'] ?? '';
    $selectedViolation = $_POST['id_pelanggaran'] ?? '';
    $studentId = filter_var($selectedStudent, FILTER_VALIDATE_INT);
    $violationId = filter_var($selectedViolation, FILTER_VALIDATE_INT);
    $date = $_POST['tanggal'] ?? '';
    $validDate = DateTime::createFromFormat('Y-m-d', $date);

    if ($studentId === false || $studentId < 1 || $violationId === false || $violationId < 1 ||
        !$validDate || $validDate->format('Y-m-d') !== $date) {
        $message = 'Pilih siswa, jenis pelanggaran, dan tanggal yang valid.';
        $messageType = 'danger';
    } else {
        $lookup = mysqli_prepare($conn, 'SELECT s.nama_siswa, jp.nama_pelanggaran
            FROM siswa s
            CROSS JOIN jenis_pelanggaran jp
            WHERE s.id_siswa = ? AND jp.id_pelanggaran = ?');

        if ($lookup) {
            mysqli_stmt_bind_param($lookup, 'ii', $studentId, $violationId);
            mysqli_stmt_execute($lookup);
            $lookupResult = mysqli_stmt_get_result($lookup);
            $details = mysqli_fetch_assoc($lookupResult);
            mysqli_stmt_close($lookup);

            if ($details) {
                $description = 'Laporan pelanggaran: ' . $details['nama_siswa'] .
                    ' tercatat melakukan ' . $details['nama_pelanggaran'] . '.';
                $insert = mysqli_prepare($conn, 'INSERT INTO laporan
                    (id_siswa, id_pelanggaran, id_pengguna, tanggal, keterangan, status)
                    VALUES (?, ?, ?, ?, ?, "Menunggu")');

                if ($insert) {
                    mysqli_stmt_bind_param(
                        $insert,
                        'iiiss',
                        $studentId,
                        $violationId,
                        $_SESSION['user_id'],
                        $date,
                        $description
                    );
                    if (mysqli_stmt_execute($insert)) {
                        header('Location: laporan.php?status=saved');
                        exit;
                    }
                    error_log('Gagal menyimpan laporan pelanggaran: ' . mysqli_stmt_error($insert));
                    mysqli_stmt_close($insert);
                } else {
                    error_log('Gagal menyiapkan penyimpanan laporan: ' . mysqli_error($conn));
                }
                $message = 'Laporan gagal disimpan. Silakan coba lagi.';
                $messageType = 'danger';
            } else {
                $message = 'Siswa atau jenis pelanggaran tidak ditemukan.';
                $messageType = 'danger';
            }
        } else {
            error_log('Gagal menyiapkan pencarian laporan: ' . mysqli_error($conn));
            $message = 'Laporan gagal diproses. Silakan coba lagi.';
            $messageType = 'danger';
        }
    }
}

if (($_GET['status'] ?? '') === 'saved') {
    $message = 'Pelaporan berhasil disimpan. Keterangan dibuat otomatis.';
}

$siswa = [];
$result = mysqli_query($conn, 'SELECT id_siswa, nis, nama_siswa, kelas FROM siswa ORDER BY nama_siswa');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $siswa[] = $row;
    }
}

$jenis = [];
$result = mysqli_query($conn, 'SELECT id_pelanggaran, nama_pelanggaran, poin FROM jenis_pelanggaran ORDER BY nama_pelanggaran');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $jenis[] = $row;
    }
}

$selectedStudentName = '';
foreach ($siswa as $student) {
    if ((string) $student['id_siswa'] === (string) $selectedStudent) {
        $selectedStudentName = $student['nama_siswa'];
        break;
    }
}
$selectedViolationName = '';
foreach ($jenis as $violation) {
    if ((string) $violation['id_pelanggaran'] === (string) $selectedViolation) {
        $selectedViolationName = $violation['nama_pelanggaran'];
        break;
    }
}
$descriptionPreview = ($selectedStudentName && $selectedViolationName)
    ? 'Laporan pelanggaran: ' . $selectedStudentName . ' tercatat melakukan ' . $selectedViolationName . '.'
    : 'Keterangan akan dibuat otomatis setelah siswa dan jenis pelanggaran dipilih.';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pelaporan</title>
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
            <li><a class="active" href="laporan.php"><i class="bi bi-file-earmark-text-fill me-2"></i>Pelaporan</a></li>
            <li><a href="riwayat.php"><i class="bi bi-clock-history me-2"></i>Riwayat</a></li>
            <li><a href="cetak_laporan.php"><i class="bi bi-printer-fill me-2"></i>Laporan</a></li>
            <?php if ($_SESSION['role'] === 'admin'): ?><li><a href="pengguna.php"><i class="bi bi-person-gear me-2"></i>Pengguna</a></li><?php endif; ?>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
    </aside>
    <main class="content">
        <div class="topbar">
            <div><h1>Pelaporan</h1><small>Input pelanggaran siswa</small></div>
            <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong>
        </div>
        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="card">
            <h4>Form Pelaporan Pelanggaran</h4>
            <form method="post" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="id_siswa">Nama Siswa</label>
                    <select class="form-select" id="id_siswa" name="id_siswa" required>
                        <option value="">Pilih siswa</option>
                        <?php foreach ($siswa as $student): ?>
                            <option value="<?= (int) $student['id_siswa'] ?>" <?= (string) $student['id_siswa'] === (string) $selectedStudent ? 'selected' : '' ?>>
                                <?= htmlspecialchars($student['nama_siswa'] . ' - ' . $student['nis'] . ' - ' . $student['kelas']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="id_pelanggaran">Jenis Pelanggaran</label>
                    <select class="form-select" id="id_pelanggaran" name="id_pelanggaran" required>
                        <option value="">Pilih jenis pelanggaran</option>
                        <?php foreach ($jenis as $violation): ?>
                            <option value="<?= (int) $violation['id_pelanggaran'] ?>" <?= (string) $violation['id_pelanggaran'] === (string) $selectedViolation ? 'selected' : '' ?>>
                                <?= htmlspecialchars($violation['nama_pelanggaran'] . ' (' . $violation['poin'] . ' skor)') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="tanggal">Tanggal</label>
                    <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?= htmlspecialchars($_POST['tanggal'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="keterangan_preview">Keterangan (otomatis)</label>
                    <textarea class="form-control" id="keterangan_preview" rows="2" readonly><?= htmlspecialchars($descriptionPreview) ?></textarea>
                    <small class="text-muted">Keterangan dibuat berdasarkan siswa dan jenis pelanggaran yang dipilih.</small>
                </div>
                <div class="col-12">
                    <button class="btn-primary-custom" type="submit">Simpan Pelaporan</button>
                </div>
            </form>
        </div>
    </main>
</div>
<script>
const studentSelect = document.getElementById('id_siswa');
const violationSelect = document.getElementById('id_pelanggaran');
const descriptionPreview = document.getElementById('keterangan_preview');

function updateDescriptionPreview() {
    const student = studentSelect.options[studentSelect.selectedIndex];
    const violation = violationSelect.options[violationSelect.selectedIndex];
    if (!student.value || !violation.value) {
        descriptionPreview.value = 'Keterangan akan dibuat otomatis setelah siswa dan jenis pelanggaran dipilih.';
        return;
    }

    const studentName = student.text.split(' - ')[0];
    const violationName = violation.text.replace(/\s*\(\d+\s+skor\)\s*$/, '');
    descriptionPreview.value = `Laporan pelanggaran: ${studentName} tercatat melakukan ${violationName}.`;
}

studentSelect.addEventListener('change', updateDescriptionPreview);
violationSelect.addEventListener('change', updateDescriptionPreview);
</script>
</body>
</html>
