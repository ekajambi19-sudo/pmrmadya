<?php
session_start();
require_once '../config/koneksi.php';

/** @var mysqli $koneksi */

// Proteksi agar hanya Pelatih yang bisa mengakses halaman ini
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Pelatih') {
    header("Location: ../login.php");
    exit;
}

$id_pelatih = $_SESSION['id_user'];
$nama_pelatih = $_SESSION['username'];

$query_profil = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = '$id_pelatih'");
$pelatih = mysqli_fetch_assoc($query_profil);
$nama_tampilan = !empty($pelatih['nama_lengkap']) ? $pelatih['nama_lengkap'] : $nama_pelatih;

// Cek ID Materi
if (!isset($_GET['id_materi']) || empty($_GET['id_materi'])) {
    echo "<script>alert('Materi tidak ditemukan atau belum dipilih!'); window.location='kelola_soal.php';</script>";
    exit;
}

$id_materi = intval($_GET['id_materi']);

$query_materi = mysqli_query($koneksi, "SELECT * FROM materi WHERE id_materi = '$id_materi'");
if (mysqli_num_rows($query_materi) == 0) {
    echo "<script>alert('Materi tidak valid!'); window.location='kelola_soal.php';</script>";
    exit;
}
$materi = mysqli_fetch_assoc($query_materi);

// PROSES TAMBAH SOAL
if (isset($_POST['simpan_soal'])) {
    $tingkat_level = intval($_POST['tingkat_level']);
    $pertanyaan    = mysqli_real_escape_string($koneksi, $_POST['pertanyaan']);
    $opsi_a        = mysqli_real_escape_string($koneksi, $_POST['opsi_a']);
    $opsi_b        = mysqli_real_escape_string($koneksi, $_POST['opsi_b']);
    $opsi_c        = mysqli_real_escape_string($koneksi, $_POST['opsi_c']);
    $opsi_d        = mysqli_real_escape_string($koneksi, $_POST['opsi_d']);
    $jawaban_benar = mysqli_real_escape_string($koneksi, $_POST['jawaban_benar']);
    
    $query_tambah = mysqli_query($koneksi, "INSERT INTO soal (id_materi, tingkat_level, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar) 
                                            VALUES ('$id_materi', '$tingkat_level', '$pertanyaan', '$opsi_a', '$opsi_b', '$opsi_c', '$opsi_d', '$jawaban_benar')");
    
    if ($query_tambah) {
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, judul_item, keterangan_aksi) VALUES ('$id_pelatih', 'Bank Soal (Level $tingkat_level)', 'Menambahkan Soal Kuis Baru')");
        echo "<script>window.location='kelola_soal_detail.php?id_materi=$id_materi';</script>";
        exit;
    }
}

// PROSES HAPUS SOAL
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    if ($id_hapus > 0) {
        $query_hapus = mysqli_query($koneksi, "DELETE FROM soal WHERE id_soal='$id_hapus' AND id_materi='$id_materi'");
        if ($query_hapus) {
            echo "<script>window.location='kelola_soal_detail.php?id_materi=$id_materi';</script>";
            exit;
        }
    }
}

// Ambil Daftar Soal, diurutkan berdasarkan level agar bisa dikelompokkan
$query_list = mysqli_query($koneksi, "SELECT * FROM soal WHERE id_materi='$id_materi' ORDER BY tingkat_level ASC, id_soal DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Soal: <?= htmlspecialchars($materi['judul_materi']); ?> - PMR</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Nunito', sans-serif; }
        body { background-color: #f5f7fa; color: #333; }
        a { text-decoration: none; color: inherit; }
        
        .header { background: white; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .logo-area { display: flex; align-items: center; gap: 15px; }
        .logo-circle { width: 40px; height: 40px; background: #e3000f; border-radius: 50%; display: flex; justify-content: center; align-items: center; color: white; font-weight: bold; font-size: 20px; }
        .logo-text h1 { font-size: 18px; color: #1a252f; font-weight: 800; }
        .logo-text p { font-size: 11px; color: #7f8c8d; }
        .nav-links { display: flex; gap: 30px; }
        .nav-item { display: flex; align-items: center; gap: 8px; font-weight: 700; color: #7f8c8d; padding: 8px 15px; border-radius: 20px; transition: 0.3s; }
        .nav-item.active { background: #fdf2f2; color: #e3000f; }
        .nav-item:hover:not(.active) { color: #e3000f; }
        .user-area { display: flex; align-items: center; gap: 20px; }
        .user-info { text-align: right; line-height: 1.2; }
        .user-info strong { font-size: 14px; color: #1a252f; display: block; }
        .user-info span { font-size: 12px; color: #7f8c8d; }
        .btn-logout { background: #e3000f; color: white; padding: 8px 18px; border-radius: 8px; font-weight: 700; font-size: 14px; transition: 0.3s; }
        .btn-logout:hover { background: #c0000d; }

        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .page-header { margin-bottom: 30px; }
        .btn-back { display: inline-block; color: #8b5cf6; font-weight: 700; margin-bottom: 10px; font-size: 15px; transition: 0.3s; }
        .btn-back:hover { color: #7c3aed; text-decoration: underline; }
        .page-header h2 { font-size: 26px; font-weight: 800; color: #1a252f; margin-bottom: 5px; }
        .page-header p { color: #7f8c8d; font-size: 15px; }
        
        .main-grid { display: grid; grid-template-columns: 1.2fr 2fr; gap: 30px; align-items: start; }
        .panel-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .panel-card h3 { font-size: 18px; font-weight: 800; color: #1a252f; margin-bottom: 20px; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px; }
        
        .form-group { margin-bottom: 15px; }
        .form-label { display: block; font-size: 14px; font-weight: 700; color: #1a252f; margin-bottom: 8px; }
        .form-input, .form-select { width: 100%; padding: 12px 15px; border: 1.5px solid #eaedf2; border-radius: 10px; font-size: 14px; color: #1a252f; outline: none; transition: 0.3s; }
        .form-input:focus, .form-select:focus { border-color: #8b5cf6; }
        .btn-submit { width: 100%; padding: 13px; background-color: #8b5cf6; color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-submit:hover { background-color: #7c3aed; }

        /* HEADER LEVEL GROUPING */
        .level-group-header {
            padding: 12px 20px; border-radius: 12px; font-weight: 800; font-size: 16px;
            margin: 25px 0 15px 0; display: flex; align-items: center; gap: 10px;
        }
        .level-group-header:first-child { margin-top: 0; }
        
        .header-lvl-1 { background: #dcfce7; color: #166534; }
        .header-lvl-2 { background: #fef08a; color: #854d0e; }
        .header-lvl-3 { background: #fee2e2; color: #991b1b; }

        /* TAMPILAN ITEM SOAL YANG DIRAPIKAN */
        .soal-item { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 15px; border-left: 5px solid #ccc; }
        .border-lvl-1 { border-left-color: #22c55e; }
        .border-lvl-2 { border-left-color: #f59e0b; }
        .border-lvl-3 { border-left-color: #ef4444; }

        .item-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .item-top h4 { font-size: 15px; line-height: 1.5; color: #1a252f; margin-right: 20px; font-weight: 700; }
        
        .btn-action-wrapper { display: flex; gap: 10px; flex-shrink: 0; }
        .btn-delete { color: #cbd5e1; transition: 0.2s; cursor: pointer; border: none; background: none; font-size: 16px;}
        .btn-delete:hover { color: #ef4444; }

        .opsi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .opsi-item { padding: 8px 12px; border-radius: 8px; font-size: 13px; background: #f8fafc; border: 1px solid #f1f5f9; }
        .opsi-item.correct { background: #dcfce7; border-color: #bbf7d0; color: #16a34a; font-weight: 800; }
        
        .empty-state { text-align: center; padding: 40px 20px; color: #94a3b8; }
        .empty-state i { font-size: 40px; color: #cbd5e1; margin-bottom: 15px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo-area">
            <div class="logo-circle"><i class="fa-solid fa-plus"></i></div>
            <div class="logo-text">
                <h1>PMR SMPN 11 Kota Jambi</h1>
                <p>Platform E-Learning (Pelatih)</p>
            </div>
        </div>
        <nav class="nav-links">
            <a href="dashboard_pelatih.php" class="nav-item">Dashboard</a>
            <a href="kelola_materi.php" class="nav-item">Kelola Materi</a>
            <a href="kelola_soal.php" class="nav-item active">Kelola Soal</a>
        </nav>
        <div class="user-area">
            <div class="user-info">
                <strong><?= htmlspecialchars($nama_tampilan); ?></strong>
                <span>Pelatih PMR</span>
            </div>
            <a href="../logout.php" class="btn-logout" onclick="return confirm('Yakin ingin keluar?')">Logout</a>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <a href="kelola_soal.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Pemilihan Materi</a>
            <h2>Kelola Soal Kuis Utama</h2>
            <p>Materi: <strong><?= htmlspecialchars($materi['judul_materi']); ?></strong></p>
        </div>

        <div class="main-grid">
            <div class="panel-card" style="position: sticky; top: 100px;">
                <h3><i class="fa-solid fa-file-circle-plus" style="color: #8b5cf6; margin-right: 8px;"></i> Tambah Pertanyaan</h3>
                <form action="" method="POST">
                    
                    <div class="form-group">
                        <label class="form-label">Tingkat Kesulitan (Level) *</label>
                        <select name="tingkat_level" class="form-select" required>
                            <option value="1">Level 1 (Mudah)</option>
                            <option value="2">Level 2 (Sedang)</option>
                            <option value="3">Level 3 (Sulit)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Teks Pertanyaan *</label>
                        <textarea name="pertanyaan" class="form-input" rows="4" required placeholder="Tuliskan pertanyaan di sini..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <input type="text" name="opsi_a" class="form-input" required placeholder="Opsi A">
                    </div>
                    <div class="form-group">
                        <input type="text" name="opsi_b" class="form-input" required placeholder="Opsi B">
                    </div>
                    <div class="form-group">
                        <input type="text" name="opsi_c" class="form-input" required placeholder="Opsi C">
                    </div>
                    <div class="form-group">
                        <input type="text" name="opsi_d" class="form-input" required placeholder="Opsi D">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Kunci Jawaban *</label>
                        <select name="jawaban_benar" class="form-select" required>
                            <option value="A">Jawaban Benar: A</option>
                            <option value="B">Jawaban Benar: B</option>
                            <option value="C">Jawaban Benar: C</option>
                            <option value="D">Jawaban Benar: D</option>
                        </select>