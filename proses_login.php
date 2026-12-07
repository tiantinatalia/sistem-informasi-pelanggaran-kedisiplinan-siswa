<?php
session_start();
require_once 'koneksi.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header('Location: login.php?error=empty');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id_pengguna, nama_lengkap, username, password, role FROM pengguna WHERE username = ? LIMIT 1');
if (!$stmt) {
    header('Location: login.php?error=username');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$passwordValid = $user && (
    password_verify($password, $user['password']) || hash_equals((string) $user['password'], $password)
);

if (!$passwordValid) {
    header('Location: login.php?error=username');
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id_pengguna'];
$_SESSION['nama_lengkap'] = $user['nama_lengkap'] ?: $username;
$_SESSION['role'] = $user['role'] ?: 'admin';

header('Location: dashboard.php');
exit;



