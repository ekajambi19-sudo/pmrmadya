<?php
session_start();
require_once '../config/koneksi.php';

/** @var mysqli $koneksi */

// Proteksi agar hanya siswa yang bisa masuk
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Siswa') {
    header("Location: ../login.php");
    exit;
}

$id_user = mysqli_real_escape_string($koneksi, $_SESSION['id_user']);
$query_siswa = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = '$id_user'");
$siswa = mysqli_fetch_assoc($query_siswa);

// Mengambil daftar Kuis Utama (berdasarkan id_materi yang ada soalnya)
// Menggabungkan tabel materi dan soal untuk mendapatkan jumlah soal per materi
// Menggunakan LEFT JOIN agar materi tetap tampil meski soalnya bermasalah
// Ganti query di quiz.php menjadi ini:
$query_quiz = mysqli_query($koneksi, "
    SELECT m.id_materi, m.judul_materi, 
           COUNT(s.id_soal) as total_semua_soal,
           SUM(CASE WHEN s.tingkat_level = 1 THEN 1 ELSE 0 END) as soal_lvl1,
           SUM(CASE WHEN s.tingkat_level = 2 THEN 1 ELSE 0 END) as soal_lvl2,
           SUM(CASE WHEN s.tingkat_level = 3 THEN 1 ELSE 0 END) as soal_lvl3
    FROM materi m
    LEFT JOIN soal s ON m.id_materi = s.id_materi
    GROUP BY m.id_materi
    ORDER BY m.id_materi DESC
");

// DEBUGGING: Tambahkan baris ini tepat di bawah $query_quiz untuk cek apakah data ada
if (!$query_quiz) {
    die("Error Query: " . mysqli_error($koneksi));
}
$jumlah_data = mysqli_num_rows($query_quiz);
// echo "Debug: Ditemukan $jumlah_data materi."; // Uncomment baris ini jika masih kosong
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Kuis - E-Learning PMR</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Reset & Dasar */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Nunito', sans-serif; }
        body { background-color: #f5f7fa; color: #333; }
        a { text-decoration: none; color: inherit; }

        /* HEADER / TOP NAV */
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

        /* CONTAINER UTAMA */
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .page-header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: flex-end; }
        .page-title h2 { font-size: 28px; font-weight: 800; color: #1a252f; margin-bottom: 5px; }
        .page-title p { color: #5c6a79; font-size: 15px; }

        /* GRID KUIS */
        .quiz-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px; }
        
        .quiz-card {
            background: white; border-radius: 20px; padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03); transition: 0.3s;
            display: flex; flex-direction: column;
            border-top: 5px solid #14b8a6; /* Warna Teal Khas Kuis */
        }
        .quiz-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.08); }
        
        .quiz-icon { 
            width: 55px; height: 55px; background: #f0fdfa; color: #14b8a6; 
            border-radius: 15px; display: flex; justify-content: center; align-items: center; font-size: 24px; margin-bottom: 20px;
        }
        
        .quiz-card h3 { font-size: 20px; font-weight: 800; color: #1a252f; margin-bottom: 8px; line-height: 1.3;}
        .quiz-card p.desc { font-size: 14px; color: #5c6a79; margin-bottom: 25px; flex-grow: 1; }
        
        /* OPSI LEVEL */
        .level-container { display: flex; flex-direction: column; gap: 10px; margin-top: auto; }
        
        .btn-level {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 15px; border-radius: 12px; font-weight: 700; font-size: 14px;
            transition: 0.2s; border: 1.5px solid transparent;
        }
        
        /* Tombol Mudah */
        .btn-lvl1 { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
        .btn-lvl1:hover { background: #16a34a; color: white; border-color: #16a34a; }
        
        /* Tombol Sedang */
        .btn-lvl2 { background: #fefce8; color: #854d0e; border-color: #fef08a; }
        .btn-lvl2:hover { background: #eab308; color: white; border-color: #eab308; }
        
        /* Tombol Sulit */
        .btn-lvl3 { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
        .btn-lvl3:hover { background: #dc2626; color: white; border-color: #dc2626; }

        /* Jika tidak ada soal di level tersebut */
        .btn-disabled { background: #f8fafc; color: #cbd5e1; border-color: #f1f5f9; cursor: not-allowed; }
        .btn-disabled:hover { background: #f8fafc; color: #cbd5e1; border-color: #f1f5f9; }

        .empty-state { text-align: center; padding: 60px 20px; color: #9ba6b5; grid-column: 1 / -1; }
        .empty-state i { font-size: 50px; margin-bottom: 15px; opacity: 0.5; }
        .empty-state h3 { font-size: 20px; font-weight: 700; color: #5c6a79; margin-bottom: 5px; }
    </style>
</head>
<body>

    <header class="header">
        <div class="logo-area">
            <div class="logo-circle"><i class="fa-solid fa-plus"></i></div>
            <div class="logo-text">
                <h1>PMR SMPN 11 Kota Jambi</h1>
                <p>Platform E-Learning</p>
            </div>
        </div>

        <nav class="nav-links">
            <a href="dashboard_siswa.php" class="nav-item"><i class="fa-solid fa-house"></i> Dashboard</a>
            <a href="materi.php" class="nav-item"><i class="fa-solid fa-book-open"></i> Materi</a>
            <a href="quiz.php" class="nav-item active"><i class="fa-regular fa-circle-question"></i> Quiz</a>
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

    <div class="quiz-grid">
            <?php 
            // Pastikan kita mengecek apakah variabel hasil query ada dan berisi data
            if ($query_quiz && mysqli_num_rows($query_quiz) > 0) {
                while ($row = mysqli_fetch_assoc($query_quiz)) { 
                    // Kita ambil id_materi dengan aman dari hasil query
                    $m_id = isset($row['id_materi']) ? $row['id_materi'] : 0;
            ?>
                <div class="quiz-card">
                    <div class="quiz-icon"><i class="fa-solid fa-clipboard-question"></i></div>
                    
                    <h3>Kuis: <?= htmlspecialchars($row['judul_materi'] ?? 'Tanpa Judul'); ?></h3>
                    <p class="desc">Tersedia <?= $row['total_semua_soal'] ?? 0; ?> total soal pilihan ganda. Pilih level kesulitan untuk memulai.</p>
                    
                    <div class="level-container">
                        <?php if(isset($row['soal_lvl1']) && $row['soal_lvl1'] > 0): ?>
                            <a href="kerjakan_quiz.php?id_materi=<?= $m_id; ?>&level=1" class="btn-level btn-lvl1">
                                <span><i class="fa-solid fa-seedling mr-2"></i> Level 1 (Mudah)</span>
                                <span><?= $row['soal_lvl1']; ?> Soal <i class="fa-solid fa-chevron-right ml-2"></i></span>
                            </a>
                        <?php else: ?>
                            <div class="btn-level btn-disabled">
                                <span><i class="fa-solid fa-seedling mr-2"></i> Level 1 (Mudah)</span>
                                <span>Belum ada</span>
                            </div>
                        <?php endif; ?>

                        <?php if(isset($row['soal_lvl2']) && $row['soal_lvl2'] > 0): ?>
                            <a href="kerjakan_quiz.php?id_materi=<?= $m_id; ?>&level=2" class="btn-level btn-lvl2">
                                <span><i class="fa-solid fa-fire mr-2"></i> Level 2 (Sedang)</span>
                                <span><?= $row['soal_lvl2']; ?> Soal <i class="fa-solid fa-chevron-right ml-2"></i></span>
                            </a>
                        <?php else: ?>
                            <div class="btn-level btn-disabled">
                                <span><i class="fa-solid fa-fire mr-2"></i> Level 2 (Sedang)</span>
                                <span>Belum ada</span>
                            </div>
                        <?php endif; ?>

                        <?php if(isset($row['soal_lvl3']) && $row['soal_lvl3'] > 0): ?>
                            <a href="kerjakan_quiz.php?id_materi=<?= $m_id; ?>&level=3" class="btn-level btn-lvl3">
                                <span><i class="fa-solid fa-skull mr-2"></i> Level 3 (Sulit)</span>
                                <span><?= $row['soal_lvl3']; ?> Soal <i class="fa-solid fa-chevron-right ml-2"></i></span>
                            </a>
                        <?php else: ?>
                            <div class="btn-level btn-disabled">
                                <span><i class="fa-solid fa-skull mr-2"></i> Level 3 (Sulit)</span>
                                <span>Belum ada</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php 
                } 
            } else {
            ?>
                <div class="empty-state">
                    <i class="fa-solid fa-medal"></i>
                    <h3>Belum Ada Kuis</h3>
                    <p>Pelatih belum membuat soal kuis untuk materi apa pun. Silakan cek kembali nanti!</p>
                </div>
            <?php } ?>
        </div>
    
</body>
</html>