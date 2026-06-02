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

// Ambil data profil lengkap pelatih dari database
$query_profil = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = '$id_pelatih'");
$pelatih = mysqli_fetch_assoc($query_profil);
$nama_tampilan = !empty($pelatih['nama_lengkap']) ? $pelatih['nama_lengkap'] : $nama_pelatih;

// Pastikan ada ID Materi yang dipilih
if (!isset($_GET['id_materi'])) {
    echo "<script>alert('Pilih materi terlebih dahulu!'); window.location='kelola_materi.php';</script>";
    exit;
}

$id_materi = intval($_GET['id_materi']);

// Ambil info materi
$query_materi = mysqli_query($koneksi, "SELECT judul_materi FROM materi WHERE id_materi='$id_materi'");
if (mysqli_num_rows($query_materi) == 0) {
    echo "<script>alert('Materi tidak ditemukan!'); window.location='kelola_materi.php';</script>";
    exit;
}
$materi = mysqli_fetch_assoc($query_materi);

// --- PROSES TAMBAH SOAL ---
if (isset($_POST['tambah_soal'])) {
    $pertanyaan = mysqli_real_escape_string($koneksi, $_POST['pertanyaan']);
    $jawaban = mysqli_real_escape_string($koneksi, $_POST['jawaban_benar']);
    
    mysqli_query($koneksi, "INSERT INTO soal_posttest (id_materi, pertanyaan, jawaban_benar) VALUES ('$id_materi', '$pertanyaan', '$jawaban')");
    header("Location: kelola_posttest.php?id_materi=$id_materi");
    exit;
}

// --- PROSES HAPUS SOAL ---
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM soal_posttest WHERE id_posttest='$id_hapus'");
    header("Location: kelola_posttest.php?id_materi=$id_materi");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Post-Test - E-Learning PMR</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS DASAR (Identik dengan kelola_materi.php) */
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
        
        /* CSS LAYOUT HALAMAN */
        .page-header { margin-bottom: 30px; }
        .btn-back { display: inline-block; color: #3b82f6; font-weight: 700; margin-bottom: 10px; font-size: 15px; transition: 0.3s; }
        .btn-back:hover { color: #1d4ed8; text-decoration: underline; }
        .page-header h2 { font-size: 26px; font-weight: 800; color: #1a252f; margin-bottom: 5px; }
        .page-header p { color: #7f8c8d; font-size: 15px; }
        
        .main-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; align-items: start; }
        .panel-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .panel-card h3 { font-size: 18px; font-weight: 800; color: #1a252f; margin-bottom: 20px; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px; }
        
        /* CSS FORM */
        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: 14px; font-weight: 700; color: #1a252f; margin-bottom: 8px; }
        .form-input { width: 100%; padding: 12px 15px; border: 1.5px solid #eaedf2; border-radius: 10px; font-size: 14px; color: #1a252f; transition: 0.3s; }
        .form-input:focus { outline: none; border-color: #3b82f6; }
        .btn-submit { width: 100%; padding: 13px; background-color: #3b82f6; color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-submit:hover { background-color: #2563eb; }

        /* CSS DAFTAR SOAL */
        .materi-list { display: flex; flex-direction: column; gap: 20px; }
        .materi-item { background: white; border-radius: 20px; padding: 25px; border-left: 5px solid #a855f7; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; justify-content: space-between; align-items: flex-start; }
        
        .soal-content-wrapper { display: flex; gap: 15px; align-items: flex-start; }
        .soal-number { width: 35px; height: 35px; background: #f1f5f9; color: #64748b; font-weight: 800; border-radius: 50%; display: flex; justify-content: center; align-items: center; flex-shrink: 0; }
        .soal-text { font-size: 15px; color: #1a252f; font-weight: 600; margin-bottom: 15px; line-height: 1.6; }
        
        .badge { display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 800; }
        .badge-benar { background-color: #dcfce7; color: #166534; }
        .badge-salah { background-color: #fee2e2; color: #991b1b; }
        
        .btn-delete { color: #cbd5e1; transition: 0.2s; cursor: pointer; border: none; background: none; font-size: 18px; padding: 5px; }
        .btn-delete:hover { color: #ef4444; }
        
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
            <a href="dashboard_pelatih.php" class="nav-item"><i class="fa-solid fa-house"></i> Dashboard</a>
            <a href="kelola_materi.php" class="nav-item active"><i class="fa-solid fa-book-open"></i> Kelola Materi</a>
            <a href="kelola_soal.php" class="nav-item"><i class="fa-regular fa-circle-question"></i> Kelola Soal</a>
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
            <a href="kelola_materi.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Kelola Materi</a>
            <h2>Post-Test: <?= htmlspecialchars($materi['judul_materi']); ?></h2>
            <p>Buat pertanyaan penalaran Benar/Salah untuk menguji pemahaman siswa terkait materi ini.</p>
        </div>

        <div class="main-grid">
            <div class="panel-card" style="position: sticky; top: 100px;">
                <h3><i class="fa-solid fa-plus" style="color: #3b82f6; margin-right: 8px;"></i> Tambah Soal Baru</h3>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Pertanyaan (Skenario) *</label>
                        <textarea name="pertanyaan" class="form-input" rows="6" placeholder="Contoh: Budi melihat teman pingsan, ia langsung memberinya minum. Tindakan Budi ini sudah tepat." required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kunci Jawaban *</label>
                        <select name="jawaban_benar" class="form-input" required>
                            <option value="Benar">Benar</option>
                            <option value="Salah">Salah</option>
                        </select>
                    </div>
                    <button type="submit" name="tambah_soal" class="btn-submit">Simpan Soal</button>
                </form>
            </div>
            
            <div>
                <div class="materi-list">
                    <?php 
                    $query_soal = mysqli_query($koneksi, "SELECT * FROM soal_posttest WHERE id_materi='$id_materi' ORDER BY id_posttest ASC");
                    if (mysqli_num_rows($query_soal) > 0) {
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($query_soal)) {
                    ?>
                        <div class="materi-item">
                            <div class="soal-content-wrapper">
                                <div class="soal-number"><?= $no++; ?></div>
                                <div>
                                    <p class="soal-text"><?= nl2br(htmlspecialchars($row['pertanyaan'])); ?></p>
                                    <span class="badge <?= $row['jawaban_benar'] == 'Benar' ? 'badge-benar' : 'badge-salah' ?>">
                                        Kunci: <?= $row['jawaban_benar']; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="action-buttons">
                                <a href="?id_materi=<?= $id_materi; ?>&hapus=<?= $row['id_posttest']; ?>" class="btn-delete" onclick="return confirm('Hapus soal ini?')" title="Hapus Soal">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    <?php 
                        } 
                    } else { 
                    ?>
                        <div class="panel-card empty-state">
                            <i class="fa-regular fa-folder-open"></i>
                            <p style="font-weight: 700; color: #1a252f; margin-bottom: 5px;">Belum ada soal.</p>
                            <p style="font-size: 14px;">Silakan tambahkan soal penalaran di panel sebelah kiri.</p>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>