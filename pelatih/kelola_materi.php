<?php
session_start();
require_once '../config/koneksi.php';

// Proteksi akses
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Pelatih') {
    header("Location: ../login.php");
    exit;
}

$id_pelatih = $_SESSION['id_user'];
$nama_pelatih = $_SESSION['username'];
$query_profil = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = '$id_pelatih'");
$pelatih = mysqli_fetch_assoc($query_profil);
$nama_tampilan = !empty($pelatih['nama_lengkap']) ? $pelatih['nama_lengkap'] : $nama_pelatih;

// 1. PROSES TAMBAH MATERI (Tanpa Pop-up)
if (isset($_POST['simpan_materi'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $link_video = mysqli_real_escape_string($koneksi, $_POST['link_video']);
    $nama_file = "";
    
    if (isset($_FILES['file_materi']) && $_FILES['file_materi']['name'] != '') {
        $allowed_ext = array('pdf', 'doc', 'docx', 'ppt', 'pptx');
        $file_name = basename($_FILES['file_materi']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $file_tmp = $_FILES['file_materi']['tmp_name'];
        if (in_array($file_ext, $allowed_ext)) {
            $nama_file = time() . '_' . str_replace(" ", "_", $file_name);
            $target_dir = '../uploads/materi/';
            if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }
            move_uploaded_file($file_tmp, $target_dir . $nama_file);
        }
    }
    $query_tambah = mysqli_query($koneksi, "INSERT INTO materi (judul_materi, deskripsi, file_materi, link_video, id_user) VALUES ('$judul', '$deskripsi', '$nama_file', '$link_video', '$id_pelatih')");
    if ($query_tambah) {
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, judul_item, keterangan_aksi) VALUES ('$id_pelatih', '$judul', 'Menambahkan Materi Baru')");
        header("Location: kelola_materi.php");
        exit;
    }
}

// 2. PROSES HAPUS MATERI
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    $q_file = mysqli_query($koneksi, "SELECT file_materi FROM materi WHERE id_materi='$id_hapus'");
    if ($q_file && mysqli_num_rows($q_file) > 0) {
        $d_file = mysqli_fetch_assoc($q_file);
        if ($d_file['file_materi'] != "" && file_exists('../uploads/materi/' . $d_file['file_materi'])) {
            unlink('../uploads/materi/' . $d_file['file_materi']);
        }
        mysqli_query($koneksi, "DELETE FROM materi WHERE id_materi='$id_hapus'");
        header("Location: kelola_materi.php");
        exit;
    }
}
$query_list = mysqli_query($koneksi, "SELECT * FROM materi ORDER BY id_materi DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Materi - E-Learning PMR</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS ASLI ANDA */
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
        .page-header h2 { font-size: 28px; font-weight: 800; color: #1a252f; margin-bottom: 5px; }
        .main-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; align-items: start; }
        .panel-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .panel-card h3 { font-size: 18px; font-weight: 800; color: #1a252f; margin-bottom: 20px; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px; }
        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: 14px; font-weight: 700; color: #1a252f; margin-bottom: 8px; }
        .form-input { width: 100%; padding: 12px 15px; border: 1.5px solid #eaedf2; border-radius: 10px; font-size: 14px; color: #1a252f; transition: 0.3s; }
        .form-input:focus { outline: none; border-color: #3b82f6; }
        .btn-submit { width: 100%; padding: 13px; background-color: #3b82f6; color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-submit:hover { background-color: #2563eb; }
        .materi-list { display: flex; flex-direction: column; gap: 20px; }
        .materi-item { background: white; border-radius: 20px; padding: 20px; border-left: 5px solid #3b82f6; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; flex-direction: column; }
        .item-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
        .action-buttons { display: flex; align-items: center; gap: 12px; }
        .btn-posttest { background-color: #f3e8ff; color: #7e22ce; padding: 6px 12px; border-radius: 8px; font-size: 13px; font-weight: 700; }
        .btn-delete { color: #cbd5e1; border: none; background: none; font-size: 16px; padding: 0 4px; }
        .btn-delete:hover { color: #ef4444; }
        .btn-edit { color: #3b82f6; border: none; background: none; font-size: 16px; padding: 0 4px; }
        .btn-edit:hover { color: #1d4ed8; }
        .item-desc { font-size: 13.5px; color: #5c6a79; line-height: 1.5; margin-bottom: 15px; }
        .item-meta { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 12px; font-size: 12px; }
        .meta-date { color: #94a3b8; font-weight: 600; display: flex; align-items: center; gap: 5px; }
        .meta-link { color: #3b82f6; font-weight: 700; display: flex; align-items: center; gap: 5px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo-area">
            <div class="logo-circle"><i class="fa-solid fa-plus"></i></div>
            <div class="logo-text"><h1>PMR SMPN 11 Kota Jambi</h1><p>Platform E-Learning (Pelatih)</p></div>
        </div>
        <nav class="nav-links">
            <a href="dashboard_pelatih.php" class="nav-item"><i class="fa-solid fa-house"></i> Dashboard</a>
            <a href="kelola_materi.php" class="nav-item active"><i class="fa-solid fa-book-open"></i> Kelola Materi</a>
        </nav>
        <div class="user-area">
            <div class="user-info">
                <strong><?= htmlspecialchars($nama_tampilan); ?></strong>
                <span>Pelatih PMR</span>
            </div>
          <a href="../auth/logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <div class="container">
        <div class="page-header"><h2>Ruang Kelola Materi</h2></div>
        <div class="main-grid">
            <div class="panel-card">
                <h3>Tambah Modul Baru</h3>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label">Judul Materi *</label>
                        <input type="text" name="judul" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Deskripsi *</label>
                        <textarea name="deskripsi" class="form-input" rows="5" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Link Video (YouTube/Drive)</label>
                        <input type="url" name="link_video" class="form-input" placeholder="https://youtube.com/...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Berkas Lampiran</label>
                        <input type="file" name="file_materi" class="form-input">
                    </div>
                    <button type="submit" name="simpan_materi" class="btn-submit">Publikasikan</button>
                </form>
            </div>
            
            <div class="materi-list">
                <?php 
                if ($query_list && mysqli_num_rows($query_list) > 0) {
                    while ($row = mysqli_fetch_assoc($query_list)) {
                        $tanggal_upload = date('d M Y', strtotime($row['created_at'] ?? 'now'));
                ?>
                <div class="materi-item">
                    <div class="item-top">
                        <h4><?= htmlspecialchars($row['judul_materi']); ?></h4>
                        <div class="action-buttons">
                            <a href="kelola_posttest.php?id_materi=<?= $row['id_materi']; ?>" class="btn-posttest"><i class="fa-solid fa-list-check"></i> Post-Test</a>
                            <a href="edit_materi.php?id=<?= $row['id_materi']; ?>" class="btn-edit"><i class="fa-solid fa-edit"></i></a>
                            <a href="?hapus=<?= $row['id_materi']; ?>" class="btn-delete" onclick="return confirm('Hapus permanen?')"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </div>
                    <p class="item-desc"><?= nl2br(htmlspecialchars($row['deskripsi'])); ?></p>
                    <div class="item-meta">
                        <span class="meta-date"><i class="fa-regular fa-calendar"></i> <?= $tanggal_upload; ?></span>
                        <div style="display: flex; gap: 10px;">
                            <?php if (!empty($row['link_video'])): ?>
                                <a href="<?= htmlspecialchars($row['link_video']); ?>" target="_blank" class="meta-link" style="color: #e3000f;"><i class="fa-brands fa-youtube"></i> Video</a>
                            <?php endif; ?>
                            <?php if (!empty($row['file_materi'])): ?>
                                <a href="../uploads/materi/<?= htmlspecialchars($row['file_materi']); ?>" target="_blank" class="meta-link"><i class="fa-solid fa-paperclip"></i> Lampiran</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php } } else { echo "<div class='panel-card'>Belum ada materi.</div>"; } ?>
            </div>
        </div>
    </div>
</body>
</html>