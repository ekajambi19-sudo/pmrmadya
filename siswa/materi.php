<?php
session_start();
require_once '../config/koneksi.php';

// Proteksi agar hanya siswa yang bisa masuk
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Siswa') {
    header("Location: ../login.php");
    exit;
}

$id_user = mysqli_real_escape_string($koneksi, $_SESSION['id_user']);
$query_siswa = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = '$id_user'");
$siswa = mysqli_fetch_assoc($query_siswa);

// Mengambil semua materi dari database
$query_materi = mysqli_query($koneksi, "SELECT * FROM materi ORDER BY id_materi DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi - E-Learning PMR</title>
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
        .page-header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: flex-end; }
        .page-title h2 { font-size: 28px; font-weight: 800; color: #1a252f; margin-bottom: 5px; }
        .page-title p { color: #5c6a79; font-size: 15px; }
        .materi-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px; }
        .materi-card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); transition: 0.3s; display: flex; flex-direction: column; border-top: 5px solid #3b82f6; }
        .materi-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.08); }
        .materi-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
        .materi-icon { width: 50px; height: 50px; background: #eff6ff; color: #3b82f6; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 22px; }
        .materi-date { font-size: 12px; color: #9ba6b5; font-weight: 600; display: flex; align-items: center; gap: 5px; }
        .materi-card h3 { font-size: 18px; font-weight: 800; color: #1a252f; margin-bottom: 10px; line-height: 1.4; }
        .materi-card p { font-size: 14px; color: #5c6a79; margin-bottom: 25px; line-height: 1.6; flex-grow: 1; }
        .materi-actions { display: flex; gap: 10px; border-top: 1px solid #f0f2f5; padding-top: 20px; flex-wrap: wrap; }
        .btn-baca { flex: 1; background: #eff6ff; color: #3b82f6; text-align: center; padding: 10px; border-radius: 10px; font-weight: 700; font-size: 14px; transition: 0.2s; min-width: 120px; }
        .btn-baca:hover { background: #3b82f6; color: white; }
        .btn-unduh { width: 40px; background: #f8fafc; border: 1px solid #e2e8f0; color: #64748b; display: flex; justify-content: center; align-items: center; border-radius: 10px; transition: 0.2s; }
        .btn-unduh:hover { background: #f1f5f9; color: #334155; }
        .btn-posttest { width: 100%; background: #f3e8ff; color: #7e22ce; text-align: center; padding: 10px; border-radius: 10px; font-weight: 700; font-size: 14px; transition: 0.2s; border: 1px solid #e9d5ff; margin-top: 5px; }
        .btn-posttest:hover { background: #7e22ce; color: white; }
        .empty-state { text-align: center; padding: 60px 20px; color: #9ba6b5; grid-column: 1 / -1; }
        .badge-done { background: #dcfce7; color: #166534; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; margin-left: 8px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo-area">
            <div class="logo-circle"><i class="fa-solid fa-plus"></i></div>
            <div class="logo-text"><h1>PMR SMPN 11 Kota Jambi</h1><p>Platform E-Learning</p></div>
        </div>
        <nav class="nav-links">
            <a href="dashboard_siswa.php" class="nav-item"><i class="fa-solid fa-house"></i> Dashboard</a>
            <a href="materi.php" class="nav-item active"><i class="fa-solid fa-book-open"></i> Materi</a>
            <a href="quiz.php" class="nav-item"><i class="fa-regular fa-circle-question"></i> Quiz</a>
            <a href="nilai.php" class="nav-item"><i class="fa-solid fa-trophy"></i> Nilai</a>
        </nav>
        <div class="user-area">
            <div class="user-info">
                <strong><?= htmlspecialchars($siswa['username']); ?></strong>
                <span>Siswa PMR</span>
            </div>
            <a href="../auth/logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <div class="container">
        <div class="page-header">
            <div class="page-title">
                <h2>Buku Materi PMR</h2>
                <p>Pelajari materi dan panduan pertolongan pertama di bawah ini.</p>
            </div>
        </div>

        <div class="materi-grid">
            <?php 
            if ($query_materi && mysqli_num_rows($query_materi) > 0) {
                while ($row = mysqli_fetch_assoc($query_materi)) { 
                    $id_materi = $row['id_materi'];
                    $tanggal_upload = !empty($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '-';
                    $q_cek_soal = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM soal_posttest WHERE id_materi='$id_materi'");
                    $ada_posttest = (mysqli_fetch_assoc($q_cek_soal)['jml'] > 0);
                    $q_cek_nilai = mysqli_query($koneksi, "SELECT skor FROM nilai_posttest WHERE id_user='$id_user' AND id_materi='$id_materi'");
                    $sudah_dikerjakan = (mysqli_num_rows($q_cek_nilai) > 0);
                    $skor_posttest = $sudah_dikerjakan ? mysqli_fetch_assoc($q_cek_nilai)['skor'] : null;
            ?>
                <div class="materi-card">
                    <div class="materi-header">
                        <div class="materi-icon"><i class="fa-solid fa-book-medical"></i></div>
                        <div class="materi-date"><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($tanggal_upload); ?></div>
                    </div>
                    <h3><?= htmlspecialchars($row['judul_materi']); ?> <?php if($sudah_dikerjakan): ?><span class="badge-done"><i class="fa-solid fa-check"></i> Selesai</span><?php endif; ?></h3>
                    <p><?= nl2br(htmlspecialchars($row['deskripsi'])); ?></p>
                    
                    <div class="materi-actions">
                        <?php if (!empty($row['file_materi'])): ?>
                            <a href="../uploads/materi/<?= htmlspecialchars($row['file_materi']); ?>" target="_blank" class="btn-baca"><i class="fa-solid fa-book-open"></i> Buka Materi</a>
                            <a href="../uploads/materi/<?= htmlspecialchars($row['file_materi']); ?>" download class="btn-unduh"><i class="fa-solid fa-download"></i></a>
                        <?php else: ?>
                            <button class="btn-baca" style="background:#f1f5f9; color:#94a3b8; cursor:not-allowed;"><i class="fa-solid fa-link-slash"></i> Tidak Ada Lampiran</button>
                        <?php endif; ?>

                        <?php if (!empty($row['link_video'])): ?>
                            <a href="<?= htmlspecialchars($row['link_video']); ?>" target="_blank" class="btn-baca" style="background: #e3000f; color: white;">
                                <i class="fa-brands fa-youtube"></i> Tonton Video
                            </a>
                        <?php endif; ?>

                        <?php if($ada_posttest): ?>
                            <a href="posttest.php?id_materi=<?= $id_materi; ?>" class="btn-posttest">
                                <?php if($sudah_dikerjakan): ?><i class="fa-solid fa-rotate-right"></i> Ulangi Post-Test<?php else: ?><i class="fa-solid fa-pen-clip"></i> Uji Pemahaman<?php endif; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php } 
            } else { echo "<div class='empty-state'><h3>Belum Ada Materi</h3><p>Pelatih belum mengunggah materi pembelajaran apa pun saat ini.</p></div>"; } ?>
        </div>
    </div>
</body>
</html>