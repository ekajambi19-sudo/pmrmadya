<?php
session_start();
include 'config/koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['status_login'])) {
    echo "<script>
            alert('Anda harus login terlebih dahulu!');
            window.location.href='login.php';
          </script>";
    exit;
}

// Ambil data pengguna
$id_user = $_SESSION['id_user'];
$query_user = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = '$id_user'");
$user = mysqli_fetch_assoc($query_user);

if (!$user) {
    session_destroy();
    echo "<script>
            alert('Akun tidak ditemukan. Silakan login ulang.');
            window.location.href='login.php';
          </script>";
    exit;
}

$nama_lengkap = $user['nama_lengkap'];
$role = $user['role']; 

// Mengambil pengumuman terbaru dengan proteksi jika tabel kosong/belum ada
$query_pengumuman = mysqli_query($koneksi, "SELECT * FROM pengumuman ORDER BY tanggal_posting DESC LIMIT 3");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - E-Learning PMR SMPN 11</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: sans-serif; }
        body { display: flex; background-color: #f4f7f6; height: 100vh; }
        .sidebar { width: 250px; background-color: #2c3e50; color: white; display: flex; flex-direction: column; }
        .sidebar-header { padding: 20px; background-color: #1a252f; text-align: center; }
        .sidebar-header h3 { font-size: 18px; margin-bottom: 5px; }
        .sidebar-header p { font-size: 12px; color: #1abc9c; font-weight: bold; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex-grow: 1; }
        .sidebar-menu li { padding: 12px 20px; border-bottom: 1px solid #34495e; }
        .sidebar-menu li a { color: white; text-decoration: none; display: block; font-size: 15px; }
        .sidebar-menu li:hover { background-color: #34495e; }
        .main-content { flex-grow: 1; display: flex; flex-direction: column; overflow-y: auto; }
        .header { background-color: #fff; padding: 15px 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; }
        .btn-logout { background-color: #e74c3c; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; font-size: 14px; }
        .btn-logout:hover { background-color: #c0392b; }
        .content-area { padding: 30px; }
        .welcome-card { background: white; padding: 20px; border-radius: 8px; border-left: 5px solid #e3000f; margin-bottom: 25px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .widget-container { display: flex; gap: 20px; margin-bottom: 30px; }
        .widget-card { flex: 1; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .widget-card h4 { color: #7f8c8d; margin-bottom: 10px; font-size: 14px; }
        .widget-card p { font-size: 24px; font-weight: bold; color: #2c3e50; }
        .data-table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .data-table th, .data-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        .data-table th { background-color: #f8f9fa; color: #333; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">
            <h3>PMR SMPN 11</h3>
            <p>ROLE: <?= strtoupper($role); ?></p>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            
            <?php if ($role == 'Siswa') { ?>
                <li><a href="#">Modul Materi</a></li>
                <li><a href="#">Kuis & Evaluasi</a></li>
                <li><a href="#">Nilai Saya</a></li>
            <?php } elseif ($role == 'Pelatih') { ?>
                <li><a href="#">Kelola Materi</a></li>
                <li><a href="#">Kelola Evaluasi</a></li>
                <li><a href="#">Laporan Nilai Siswa</a></li>
            <?php } elseif ($role == 'Pembina' || $role == 'Admin') { ?>
                <li><a href="#">Kelola Pengumuman</a></li>
                <li><a href="#">Jadwal Kegiatan</a></li>
                <li><a href="#">Laporan Perkembangan</a></li>
                <li><a href="#">Kelola Pengguna</a></li>
            <?php } ?>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <div>Halo, <strong><?= htmlspecialchars($nama_lengkap); ?></strong></div>
            <a href="logout.php" class="btn-logout" onclick="return confirm('Yakin ingin keluar?')">Keluar</a>
        </div>

        <div class="content-area">
            <div class="welcome-card">
                <h2>Selamat Datang di Portal E-Learning PMR Tingkat Madya</h2>
                <p style="color: #7f8c8d; margin-top: 5px;">Silakan gunakan menu di samping untuk mulai beraktivitas.</p>
            </div>

            <div class="widget-container">
                <?php if ($role == 'Siswa') { ?>
                    <div class="widget-card">
                        <h4>Materi Tersedia</h4>
                        <p>5 Modul</p>
                    </div>
                    <div class="widget-card">
                        <h4>Evaluasi Baru</h4>
                        <p>1 Kuis</p>
                    </div>
                <?php } elseif ($role == 'Pelatih') { ?>
                    <div class="widget-card">
                        <h4>Total Siswa</h4>
                        <p>45 Siswa</p>
                    </div>
                    <div class="widget-card">
                        <h4>Materi Terunggah</h4>
                        <p>5 Modul</p>
                    </div>
                <?php } ?>
            </div>

            <h3 style="margin-bottom: 15px; color: #2c3e50;">Pengumuman Terbaru</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Judul Pengumuman</th>
                        <th>Isi Pesan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($query_pengumuman && mysqli_num_rows($query_pengumuman) > 0) {
                        while($row = mysqli_fetch_assoc($query_pengumuman)) { 
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($row['tanggal_posting']); ?></td>
                        <td><strong><?= htmlspecialchars($row['judul_pengumuman']); ?></strong></td>
                        <td><?= htmlspecialchars(substr($row['isi_pesan'], 0, 80)); ?>...</td>
                    </tr>
                    <?php 
                        } 
                    } else {
                        echo "<tr><td colspan='3' style='text-align:center;'>Belum ada pengumuman saat ini.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>