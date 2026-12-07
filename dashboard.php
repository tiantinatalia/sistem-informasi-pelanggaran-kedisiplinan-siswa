<?php
require_once 'auth.php';
require_login();
require_once 'koneksi.php';

function totalRow($conn, $table) {
    $r = mysqli_query($conn, 'SELECT COUNT(*) AS jumlah FROM ' . $table);
    $row = mysqli_fetch_assoc($r);
    return (int) ($row['jumlah'] ?? 0);
}

$totalSiswa = totalRow($conn, 'siswa');
$totalPelanggaran = totalRow($conn, 'laporan');
$totalJenis = totalRow($conn, 'jenis_pelanggaran');
$r = mysqli_query($conn, 'SELECT COALESCE(SUM(jp.poin),0) AS total FROM laporan l JOIN jenis_pelanggaran jp ON jp.id_pelanggaran=l.id_pelanggaran');
$totalPoin = (int) (mysqli_fetch_assoc($r)['total'] ?? 0);

$laporanTerbaru = [];
$r = mysqli_query($conn, 'SELECT s.nama_siswa, jp.nama_pelanggaran, jp.poin, l.tanggal, l.status
    FROM laporan l
    JOIN siswa s ON s.id_siswa = l.id_siswa
    JOIN jenis_pelanggaran jp ON jp.id_pelanggaran = l.id_pelanggaran
    ORDER BY l.tanggal DESC, l.id_laporan DESC
    LIMIT 5');
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $laporanTerbaru[] = $row;
    }
} else {
    error_log('Gagal mengambil laporan terbaru dashboard: ' . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | Sistem Pelanggaran Siswa</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="dashboard.css?v=20261130-mutedrose">
</head>
<body class="dashboard-body">
<div class="dashboard-shell">
<aside class="sidebar">
  <div class="brand"><div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div><h3>ADMIN</h3></div>
  <ul class="nav-menu">
    <li><a class="active" href="dashboard.php"><i class="bi bi-grid-fill me-2"></i>Dashboard</a></li>
    <li><a href="siswa.php"><i class="bi bi-people-fill me-2"></i>Data Siswa</a></li>
    <li><a href="pelanggaran.php"><i class="bi bi-exclamation-triangle-fill me-2"></i>Jenis Pelanggaran</a></li>
    <li><a href="laporan.php"><i class="bi bi-file-earmark-text-fill me-2"></i>Pelaporan</a></li>
    <li><a href="riwayat.php"><i class="bi bi-clock-history me-2"></i>Riwayat Pelanggaran</a></li>
    <li><a href="cetak_laporan.php"><i class="bi bi-printer-fill me-2"></i>Laporan</a></li>
    <?php if ($_SESSION['role']==='admin'): ?><li><a href="pengguna.php"><i class="bi bi-person-gear me-2"></i>Pengguna</a></li><?php endif; ?>
    <li><a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
  </ul>
</aside>
<main class="content">
  <div class="topbar"><div><h1>Dashboard</h1><small>Ringkasan sistem pelanggaran</small></div><div><strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong> <span class="badge bg-primary ms-2"><?= htmlspecialchars(ucfirst($_SESSION['role'])) ?></span></div></div>
  <div class="stats-grid">
    <div class="stat-card"><div class="stat-label">Total Siswa</div><div class="stat-value"><?= $totalSiswa ?></div></div>
    <div class="stat-card"><div class="stat-label">Pelanggaran</div><div class="stat-value"><?= $totalPelanggaran ?></div></div>
    <div class="stat-card"><div class="stat-label">Jenis Pelanggaran</div><div class="stat-value"><?= $totalJenis ?></div></div>
    <div class="stat-card"><div class="stat-label">Total Skor</div><div class="stat-value"><?= $totalPoin ?></div></div>
  </div>
  <div class="card welcome-card">
    <div>
      <h4>Selamat datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?></h4>
      <p>Kelola kedisiplinan siswa dengan mudah. Berikut ringkasan aktivitas terbaru dan akses cepat ke fitur utama.</p>
    </div>
    <a class="btn-primary-custom" href="laporan.php"><i class="bi bi-plus-circle me-2"></i>Buat Pelaporan</a>
  </div>

  <div class="dashboard-details">
    <section class="card">
      <div class="section-heading">
        <div><h4>Pelaporan Terbaru</h4><p>Lima laporan yang terakhir dicatat</p></div>
        <a href="riwayat.php">Lihat semua <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Siswa</th><th>Pelanggaran</th><th>Skor</th><th>Tanggal</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (!$laporanTerbaru): ?>
            <tr><td colspan="5" class="empty-state">Belum ada pelaporan. Mulai dengan membuat pelaporan pertama.</td></tr>
          <?php else: ?>
            <?php foreach ($laporanTerbaru as $laporan): ?>
              <tr>
                <td><?= htmlspecialchars($laporan['nama_siswa']) ?></td>
                <td><?= htmlspecialchars($laporan['nama_pelanggaran']) ?></td>
                <td><?= (int) $laporan['poin'] ?></td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($laporan['tanggal']))) ?></td>
                <td><span class="status-pill"><?= htmlspecialchars($laporan['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="card quick-actions">
      <h4>Akses Cepat</h4>
      <p>Pilih tindakan yang ingin dilakukan.</p>
      <a href="siswa.php"><i class="bi bi-person-add"></i><span><strong>Tambah Siswa</strong><small>Masukkan siswa ke daftar</small></span><i class="bi bi-chevron-right"></i></a>
      <a href="pelanggaran.php"><i class="bi bi-exclamation-circle"></i><span><strong>Jenis Pelanggaran</strong><small>Atur kategori dan skor</small></span><i class="bi bi-chevron-right"></i></a>
      <a href="cetak_laporan.php"><i class="bi bi-file-earmark-bar-graph"></i><span><strong>Lihat Laporan</strong><small>Periksa dan cetak rekap</small></span><i class="bi bi-chevron-right"></i></a>
    </section>
  </div>
</main>
</div>
</body>
</html>


