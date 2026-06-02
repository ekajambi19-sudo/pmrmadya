<?php
session_start();

// Menggunakan require_once lebih aman dari include
require_once '../config/koneksi.php';

/** @var mysqli $koneksi */ // Baris ajaib ini untuk menghilangkan garis merah di VS Code

// Proteksi agar hanya siswa yang bisa masuk
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Siswa') {
    header("Location: ../auth/login.php");
    exit;
}

// Keamanan mencegah SQL Injection dari Session
$id_user = mysqli_real_escape_string($koneksi, $_SESSION['id_user']);

// Ambil data siswa dengan proteksi berlapis (Mencegah Bug Null/Error)
$query = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = '$id_user'");

if ($query && mysqli_num_rows($query) > 0) {
    $siswa = mysqli_fetch_assoc($query);
    
    // ================= TAMBAHAN: CEK FOTO PROFIL =================
    // Cek foto profil, jika kosong panggil avatar otomatis berbasis inisial nama
    $foto_profil = ($siswa['foto_profil']) ? "../assets/uploads/profil/" . $siswa['foto_profil'] : "https://ui-avatars.com/api/?name=" . urlencode($siswa['nama_lengkap']) . "&background=e3000f&color=fff";
    // =============================================================

} else {
    // Jika data tidak ditemukan di database, paksa logout dan kembalikan ke halaman login
    session_destroy();
    echo "<script>
            alert('Sesi tidak valid atau akun tidak ditemukan. Silakan login ulang.');
            window.location.href='../login.php';
          </script>";
    exit;
}

// ================= TAMBAHAN: AMBIL DATA PENGUMUMAN =================
$query_pengumuman = mysqli_query($koneksi, "SELECT * FROM pengumuman ORDER BY tanggal_posting DESC LIMIT 3");

// Fungsi format tanggal untuk widget pengumuman
if (!function_exists('formatTanggalIndo')) {
    function formatTanggalIndo($date) {
        if (empty($date) || $date == '0000-00-00') return '-';
        $hari_array = ['Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'];
        $bulan_array = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agt', '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'];
        
        $timestamp = strtotime($date);
        $hari = $hari_array[date('D', $timestamp)];
        $tanggal = date('d', $timestamp);
        $bulan = $bulan_array[date('m', $timestamp)];
        $tahun = date('Y', $timestamp);
        
        return "$hari, $tanggal $bulan $tahun";
    }
}
// ===================================================================
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - E-Learning PMR</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Reset & Dasar */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Nunito', sans-serif; }
        body { background-color: #f5f7fa; color: #333; }
        a { text-decoration: none; color: inherit; }

        /* HEADER / TOP NAV */
        .header {
            background: white; padding: 15px 40px; display: flex; 
            justify-content: space-between; align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100;
        }
        .logo-area { display: flex; align-items: center; gap: 15px; }
        .logo-circle {
            width: 40px; height: 40px; background: #e3000f; border-radius: 50%;
            display: flex; justify-content: center; align-items: center; color: white; font-weight: bold; font-size: 20px;
        }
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
        
        /* Wecome Section */
        .welcome-text { margin-bottom: 30px; }
        .welcome-text h2 { font-size: 28px; font-weight: 800; color: #1a252f; margin-bottom: 5px; }
        .welcome-text p { color: #5c6a79; font-size: 15px; }

        /* ================= CSS WIDGET PENGUMUMAN ================= */
        .widget-pengumuman { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 30px; }
        .widget-header { display: flex; align-items: center; gap: 15px; margin-bottom: 20px; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px; }
        .widget-icon { width: 40px; height: 40px; background: #fdf2f2; color: #e3000f; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 18px; }
        .widget-header-text h3 { font-size: 18px; font-weight: 800; color: #1a252f; }
        .widget-header-text p { font-size: 12px; color: #7f8c8d; }
        
        .pengumuman-list { display: flex; flex-direction: column; gap: 15px; }
        .pengumuman-item { border: 1px solid #f1f5f9; border-radius: 15px; padding: 20px; background: #fafbfc; transition: 0.3s; }
        .pengumuman-item:hover { border-color: #fecaca; box-shadow: 0 4px 10px rgba(227,0,15,0.05); }
        .pengumuman-item h4 { font-size: 16px; font-weight: 800; color: #1a252f; margin-bottom: 15px; }
        
        .jadwal-boxes { display: flex; gap: 15px; margin-bottom: 15px; }
        @media (max-width: 768px) { .jadwal-boxes { flex-direction: column; } }
        
        .jadwal-box { flex: 1; padding: 12px 15px; border-radius: 12px; display: flex; align-items: center; gap: 12px; }
        .jadwal-box.biru { background: #eff6ff; border: 1px solid #dbeafe; }
        .jadwal-box.hijau { background: #f0fdf4; border: 1px solid #dcfce7; }
        
        .jadwal-no { width: 32px; height: 32px; background: white; border-radius: 8px; display: flex; justify-content: center; align-items: center; font-size: 13px; font-weight: 800; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .jadwal-no.biru { color: #3b82f6; }
        .jadwal-no.hijau { color: #22c55e; }
        
        .jadwal-text .j-tgl { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
        .jadwal-text .j-tgl.biru { color: #1e40af; }
        .jadwal-text .j-tgl.hijau { color: #166534; }
        .jadwal-text .j-jam { font-size: 13px; font-weight: 800; margin-top: 2px; }
        .jadwal-text .j-jam.biru { color: #2563eb; }
        .jadwal-text .j-jam.hijau { color: #16a34a; }
        
        .pengumuman-catatan { background: white; padding: 15px; border-radius: 12px; border: 1px solid #e2e8f0; font-size: 13px; color: #475569; line-height: 1.6; }
        .pengumuman-date { text-align: right; font-size: 11px; color: #94a3b8; font-weight: 600; margin-top: 15px; }
        
        .pengumuman-empty { text-align: center; padding: 30px; background: #f8fafc; border-radius: 15px; border: 1px dashed #cbd5e1; }
        .pengumuman-empty i { font-size: 40px; color: #cbd5e1; margin-bottom: 15px; }
        .pengumuman-empty p { font-size: 14px; color: #64748b; font-weight: 600; }
        /* ========================================================= */

        /* STATS WIDGETS */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 15px rgba(0,0,0,0.03); transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.06); }
        .stat-info p { font-size: 13px; color: #7f8c8d; font-weight: 600; margin-bottom: 8px; }
        .stat-info h3 { font-size: 28px; font-weight: 800; color: #1a252f; }
        
        /* Ikon Stats */
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 20px; }
        .icon-blue { background: #eff6ff; color: #3b82f6; }
        .icon-teal { background: #f0fdfa; color: #14b8a6; }
        .icon-green { background: #f0fdf4; color: #22c55e; }
        .icon-orange { background: #fff7ed; color: #f97316; }

        /* DUA KOLOM BAWAH */
        .main-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
        .section-title { font-size: 18px; font-weight: 800; color: #1a252f; margin-bottom: 20px; }

        /* Menu Cards */
        .menu-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .menu-card { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); transition: 0.3s; position: relative; overflow: hidden; display: block;}
        .menu-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.06); }
        .menu-icon { width: 55px; height: 55px; border-radius: 15px; display: flex; justify-content: center; align-items: center; font-size: 24px; color: white; margin-bottom: 20px; }
        
        .menu-card h4 { font-size: 18px; font-weight: 800; color: #1a252f; margin-bottom: 8px; }
        .menu-card p { font-size: 13px; color: #7f8c8d; margin-bottom: 25px; line-height: 1.5; }
        .menu-card .bottom-text { font-size: 12px; color: #9ba6b5; font-weight: 700; display: flex; justify-content: space-between; align-items: center; }
        
        /* Garis Warna Atas Menu */
        .menu-card.biru { border-top: 5px solid #3b82f6; } .menu-card.biru .menu-icon { background: #3b82f6; }
        .menu-card.teal { border-top: 5px solid #14b8a6; } .menu-card.teal .menu-icon { background: #14b8a6; }
        .menu-card.hijau { border-top: 5px solid #22c55e; } .menu-card.hijau .menu-icon { background: #22c55e; }
        .menu-card.oren { border-top: 5px solid #f97316; } .menu-card.oren .menu-icon { background: #f97316; }

        /* Aktivitas Terbaru & Motivasi */
        .side-panel { display: flex; flex-direction: column; gap: 20px; }
        .activity-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .activity-item { display: flex; gap: 15px; margin-bottom: 20px; align-items: flex-start; }
        .activity-item:last-child { margin-bottom: 0; }
        .activity-icon { width: 35px; height: 35px; background: #eff6ff; color: #3b82f6; border-radius: 8px; display: flex; justify-content: center; align-items: center; font-size: 14px; flex-shrink: 0; }
        .activity-info h5 { font-size: 14px; font-weight: 700; color: #1a252f; }
        .activity-info p { font-size: 12px; color: #7f8c8d; margin-top: 3px; }
        .badge-nilai { background: #dcfce7; color: #16a34a; font-size: 11px; padding: 3px 8px; border-radius: 12px; font-weight: 700; margin-left: auto; }
        
        .btn-lihat-semua { display: block; text-align: center; color: #e3000f; font-weight: 700; font-size: 13px; margin-top: 20px; }

        .motivation-card { background: #e3000f; color: white; padding: 25px; border-radius: 20px; }
        .motivation-card h4 { font-size: 16px; font-weight: 800; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        .motivation-card p { font-size: 13px; opacity: 0.9; margin-bottom: 15px; line-height: 1.5; }
        .progress-bar { width: 100%; height: 8px; background: rgba(255,255,255,0.3); border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; background: white; width: 67%; border-radius: 10px; }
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
            <a href="dashboard_siswa.php" class="nav-item active"><i class="fa-solid fa-house"></i> Dashboard</a>
            <a href="materi.php" class="nav-item"><i class="fa-solid fa-book-open"></i> Materi</a>
            <a href="quiz.php" class="nav-item"><i class="fa-regular fa-circle-question"></i> Quiz</a>
            <a href="nilai.php" class="nav-item"><i class="fa-solid fa-trophy"></i> Nilai</a>
        </nav>

        <div class="user-area">
            <div class="user-info">
                <strong><?= htmlspecialchars($siswa['username']); ?></strong>
                <span>Siswa PMR</span>
            </div>
            
            <a href="profil.php" style="display: block;">
                <img src="<?= $foto_profil; ?>" alt="Foto Profil" style="width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid #eaedf2;">
            </a>
            <a href="../auth/logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <div class="container">
        
        <div class="welcome-text">
            <h2>Selamat Datang, <?= htmlspecialchars($siswa['nama_lengkap']); ?>! 👋</h2>
            <p>Mari kita lanjutkan pembelajaran PMR hari ini</p>
        </div>

        <div class="widget-pengumuman">
            <div class="widget-header">
                <div class="widget-icon"><i class="fa-solid fa-bullhorn"></i></div>
                <div class="widget-header-text">
                    <h3>Pengumuman & Jadwal Latihan</h3>
                    <p>Informasi terbaru dari Pembina PMR</p>
                </div>
            </div>

            <div class="pengumuman-list">
                <?php if(mysqli_num_rows($query_pengumuman) > 0): ?>
                    <?php while($p = mysqli_fetch_assoc($query_pengumuman)): ?>
                        
                        <div class="pengumuman-item">
                            <h4><?= htmlspecialchars($p['judul_pengumuman']) ?></h4>
                            
                            <div class="jadwal-boxes">
                                <?php if(!empty($p['tgl_pertemuan_1']) && $p['tgl_pertemuan_1'] != '0000-00-00'): ?>
                                <div class="jadwal-box biru">
                                    <div class="jadwal-no biru">1</div>
                                    <div class="jadwal-text">
                                        <div class="j-tgl biru"><?= formatTanggalIndo($p['tgl_pertemuan_1']) ?></div>
                                        <div class="j-jam biru"><i class="fa-regular fa-clock"></i> <?= date('H:i', strtotime($p['jam_pertemuan_1'])) ?> WIB</div>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if(!empty($p['tgl_pertemuan_2']) && $p['tgl_pertemuan_2'] != '0000-00-00'): ?>
                                <div class="jadwal-box hijau">
                                    <div class="jadwal-no hijau">2</div>
                                    <div class="jadwal-text">
                                        <div class="j-tgl hijau"><?= formatTanggalIndo($p['tgl_pertemuan_2']) ?></div>
                                        <div class="j-jam hijau"><i class="fa-regular fa-clock"></i> <?= date('H:i', strtotime($p['jam_pertemuan_2'])) ?> WIB</div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <?php if(!empty($p['catatan'])): ?>
                            <div class="pengumuman-catatan">
                                <strong><i class="fa-solid fa-thumbtack" style="color:#e3000f;"></i> Catatan Tambahan:</strong><br> 
                                <?= nl2br(htmlspecialchars($p['catatan'])) ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="pengumuman-date">
                                Diposting: <?= date('d M Y', strtotime($p['tanggal_posting'])) ?>
                            </div>
                        </div>

                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="pengumuman-empty">
                        <i class="fa-regular fa-calendar-xmark"></i>
                        <p>Belum ada pengumuman atau jadwal latihan terbaru saat ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <p>Materi Selesai</p>
                    <h3>8/12</h3>
                </div>
                <div class="stat-icon icon-blue"><i class="fa-solid fa-book-open"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <p>Quiz Diselesaikan</p>
                    <h3>5/8</h3>
                </div>
                <div class="stat-icon icon-teal"><i class="fa-solid fa-medal"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <p>Rata-rata Nilai</p>
                    <h3>85</h3>
                </div>
                <div class="stat-icon icon-green"><i class="fa-solid fa-arrow-trend-up"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <p>Waktu Belajar</p>
                    <h3>12 Jam</h3>
                </div>
                <div class="stat-icon icon-orange"><i class="fa-regular fa-clock"></i></div>
            </div>
        </div>

        <div class="main-grid">
            
            <div>
                <h3 class="section-title">Menu Utama</h3>
                <div class="menu-grid">
                    
                    <a href="materi.php" class="menu-card biru">
                        <div class="menu-icon"><i class="fa-solid fa-book-open"></i></div>
                        <h4>Materi</h4>
                        <p>Pelajari materi PMR dan pertolongan pertama</p>
                        <div class="bottom-text">
                            <span>12 Materi</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </div>
                    </a>

                    <a href="quiz.php" class="menu-card teal">
                        <div class="menu-icon"><i class="fa-regular fa-circle-question"></i></div>
                        <h4>Quiz</h4>
                        <p>Uji pemahamanmu dengan kuis interaktif</p>
                        <div class="bottom-text">
                            <span>8 Quiz</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </div>
                    </a>

                    <a href="nilai.php" class="menu-card hijau">
                        <div class="menu-icon"><i class="fa-solid fa-trophy"></i></div>
                        <h4>Hasil Nilai</h4>
                        <p>Lihat progress dan pencapaianmu</p>
                        <div class="bottom-text">
                            <span>Rata-rata: 85</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </div>
                    </a>

                    <a href="kuesioner.php" class="menu-card oren">
                        <div class="menu-icon"><i class="fa-regular fa-clipboard"></i></div>
                        <h4>Kuesioner</h4>
                        <p>Berikan feedback untuk perbaikan</p>
                        <div class="bottom-text">
                            <span>3 Tersedia</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </div>
                    </a>

                </div>
            </div>

            <div class="side-panel">
                <div>
                    <h3 class="section-title">Aktivitas Terbaru</h3>
                    <div class="activity-card">
                        
                        <div class="activity-item">
                            <div class="activity-icon"><i class="fa-solid fa-book-open"></i></div>
                            <div class="activity-info">
                                <h5>Pertolongan Pertama</h5>
                                <p>2 jam lalu</p>
                            </div>
                        </div>

                        <div class="activity-item">
                            <div class="activity-icon icon-teal"><i class="fa-regular fa-circle-question"></i></div>
                            <div class="activity-info">
                                <h5>Quiz P3K Dasar</h5>
                                <p>1 hari lalu</p>
                            </div>
                            <span class="badge-nilai">Nilai: 90</span>
                        </div>

                        <div class="activity-item">
                            <div class="activity-icon"><i class="fa-solid fa-book-open"></i></div>
                            <div class="activity-info">
                                <h5>Pengenalan PMR</h5>
                                <p>2 hari lalu</p>
                            </div>
                        </div>

                        <a href="#" class="btn-lihat-semua">Lihat Semua <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>

                <div class="motivation-card">
                    <h4>💪 Tetap Semangat!</h4>
                    <p>Kamu sudah menyelesaikan 67% materi. Sedikit lagi untuk menguasai semua materi PMR!</p>
                    <div class="progress-bar">
                        <div class="progress-fill"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</body>
</html>