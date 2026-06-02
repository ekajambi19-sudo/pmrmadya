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

    // Ambil data profil lengkap pelatih
    $query_profil = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = '$id_pelatih'");
    $pelatih = mysqli_fetch_assoc($query_profil);
    $nama_tampilan = !empty($pelatih['nama_lengkap']) ? $pelatih['nama_lengkap'] : $nama_pelatih;

    // Ambil daftar materi untuk dropdown (agar soal terikat dengan materi yang ada)
    $query_materi_dropdown = mysqli_query($koneksi, "SELECT id_materi, judul_materi FROM materi ORDER BY judul_materi ASC");

    // 1. PROSES TAMBAH SOAL BARU
    if (isset($_POST['simpan_soal'])) {
        $id_materi     = intval($_POST['id_materi']);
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
            mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, judul_item, keterangan_aksi) VALUES ('$id_pelatih', 'Bank Soal (Level $tingkat_level)', 'Menambahkan Soal Baru')");
            echo "<script>alert('Berhasil! Soal baru telah ditambahkan.'); window.location='kelola_soal.php';</script>";
            exit;
        }
    }

    // 2. PROSES HAPUS SOAL
    if (isset($_GET['hapus'])) {
        $id_hapus = intval($_GET['hapus']);
        if ($id_hapus > 0) {
            $query_hapus = mysqli_query($koneksi, "DELETE FROM soal WHERE id_soal='$id_hapus'");
            if ($query_hapus) {
                mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, judul_item, keterangan_aksi) VALUES ('$id_pelatih', 'Data Soal', 'Menghapus Soal Kuis')");
                echo "<script>alert('Soal berhasil dihapus!'); window.location='kelola_soal.php';</script>";
                exit;
            }
        }
    }

    // 3. Mengambil Daftar Soal (Di-JOIN dengan tabel materi agar judul materinya muncul)
    $query_list = mysqli_query($koneksi, "
        SELECT soal.*, materi.judul_materi 
        FROM soal 
        LEFT JOIN materi ON soal.id_materi = materi.id_materi 
        ORDER BY soal.id_materi ASC, soal.tingkat_level ASC, soal.id_soal DESC
    ");

    // Fungsi pembantu untuk warna label (badge) level
    function getLabelLevel($level) {
        if ($level == 1) return '<span class="badge-level level-1">Level 1 (Mudah)</span>';
        if ($level == 2) return '<span class="badge-level level-2">Level 2 (Sedang)</span>';
        if ($level == 3) return '<span class="badge-level level-3">Level 3 (Sulit)</span>';
        return '';
    }
    ?>

    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Kelola Soal - E-Learning PMR</title>
        <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Nunito', sans-serif; }
            body { background-color: #f5f7fa; color: #333; }
            a { text-decoration: none; color: inherit; }
            
            /* HEADER (Sesuai UI Anda) */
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

            /* LAYOUT HALAMAN */
            .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
            .page-header { margin-bottom: 30px; }
            .page-header h2 { font-size: 28px; font-weight: 800; color: #1a252f; margin-bottom: 5px; }
            
            .main-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; align-items: start; }
            .panel-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
            .panel-card h3 { font-size: 18px; font-weight: 800; color: #1a252f; margin-bottom: 20px; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px; }
            
            /* FORM INPUT */
            .form-group { margin-bottom: 15px; }
            .form-label { display: block; font-size: 14px; font-weight: 700; color: #1a252f; margin-bottom: 8px; }
            .form-input, .form-select { width: 100%; padding: 12px 15px; border: 1.5px solid #eaedf2; border-radius: 10px; font-size: 14px; color: #1a252f; outline: none; transition: 0.3s; }
            .form-input:focus, .form-select:focus { border-color: #8b5cf6; }
            .btn-submit { width: 100%; padding: 13px; background-color: #8b5cf6; color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 800; cursor: pointer; transition: 0.3s; }
            .btn-submit:hover { background-color: #7c3aed; }

            /* TAMPILAN ITEM SOAL */
            .soal-item { background: white; border-radius: 20px; padding: 25px; border-left: 5px solid #8b5cf6; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 20px; }
            .item-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
            
            /* Badge Level & Materi */
            .badge-wrapper { margin-bottom: 15px; display: flex; gap: 10px; align-items: center; }
            .badge-materi { background: #f1f5f9; color: #475569; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; border: 1px solid #e2e8f0; }
            .badge-level { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 800; }
            .level-1 { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; } /* Mudah = Hijau */
            .level-2 { background: #fef08a; color: #854d0e; border: 1px solid #fde047; } /* Sedang = Kuning */
            .level-3 { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; } /* Sulit = Merah */

            .btn-action-wrapper { display: flex; gap: 10px; }
            .btn-delete { color: #cbd5e1; transition: 0.2s; }
            .btn-delete:hover { color: #ef4444; }
            .btn-edit { color: #3b82f6; transition: 0.2s; }
            .btn-edit:hover { color: #1d4ed8; }

            .opsi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 15px; }
            .opsi-item { padding: 10px 15px; border-radius: 8px; font-size: 13.5px; background: #f8fafc; border: 1px solid #f1f5f9; }
            .opsi-item.correct { background: #dcfce7; border-color: #bbf7d0; color: #16a34a; font-weight: 700; }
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
                <a href="../auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </header>

        <div class="container">
            <div class="page-header">
                <h2>Bank Soal Kuis Utama</h2>
            </div>

            <div class="main-grid">
                <div class="panel-card" style="position: sticky; top: 100px;">
                    <h3><i class="fa-solid fa-file-circle-plus" style="color: #8b5cf6; margin-right: 8px;"></i> Buat Pertanyaan Baru</h3>
                    <form action="" method="POST">
                        
                        <div class="form-group">
                            <label class="form-label">Terkait Materi Apa?</label>
                            <select name="id_materi" class="form-select" required>
                                <option value="">-- Pilih Materi --</option>
                                <?php while ($m = mysqli_fetch_assoc($query_materi_dropdown)): ?>
                                    <option value="<?= $m['id_materi']; ?>"><?= htmlspecialchars($m['judul_materi']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Tingkat Kesulitan (Level)</label>
                            <select name="tingkat_level" class="form-select" required>
                                <option value="1">Level 1 (Mudah)</option>
                                <option value="2">Level 2 (Sedang)</option>
                                <option value="3">Level 3 (Sulit)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Teks Pertanyaan</label>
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
                            <label class="form-label">Kunci Jawaban</label>
                            <select name="jawaban_benar" class="form-select" required>
                                <option value="A">Jawaban Benar: A</option>
                                <option value="B">Jawaban Benar: B</option>
                                <option value="C">Jawaban Benar: C</option>
                                <option value="D">Jawaban Benar: D</option>
                            </select>
                        </div>
                        
                        <button type="submit" name="simpan_soal" class="btn-submit">Simpan ke Bank Soal</button>
                    </form>
                </div>
                
                <div>
                    <?php if (mysqli_num_rows($query_list) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($query_list)): ?>
                            <div class="soal-item">
                                <div class="badge-wrapper">
                                    <span class="badge-materi"><i class="fa-solid fa-book-open"></i> <?= htmlspecialchars($row['judul_materi'] ?? 'Materi Terhapus'); ?></span>
                                    <?= getLabelLevel($row['tingkat_level']); ?>
                                </div>

                                <div class="item-top">
                                    <h4><?= nl2br(htmlspecialchars($row['pertanyaan'])); ?></h4>
                                    <div class="btn-action-wrapper">
                                        <a href="edit_soal.php?id=<?= $row['id_soal']; ?>" class="btn-edit" title="Edit Soal">
                                            <i class="fa-solid fa-edit"></i>
                                        </a>
                                        <a href="?hapus=<?= $row['id_soal']; ?>" class="btn-delete" title="Hapus Soal" onclick="return confirm('Yakin ingin menghapus soal ini?')">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </div>

                                <div class="opsi-grid">
                                    <div class="opsi-item <?= $row['jawaban_benar'] == 'A' ? 'correct' : '' ?>">A. <?= htmlspecialchars($row['opsi_a']); ?></div>
                                    <div class="opsi-item <?= $row['jawaban_benar'] == 'B' ? 'correct' : '' ?>">B. <?= htmlspecialchars($row['opsi_b']); ?></div>
                                    <div class="opsi-item <?= $row['jawaban_benar'] == 'C' ? 'correct' : '' ?>">C. <?= htmlspecialchars($row['opsi_c']); ?></div>
                                    <div class="opsi-item <?= $row['jawaban_benar'] == 'D' ? 'correct' : '' ?>">D. <?= htmlspecialchars($row['opsi_d']); ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="panel-card" style="text-align:center; padding:50px 20px; color:#94a3b8;">
                            <i class="fa-solid fa-box-open" style="font-size:40px; margin-bottom:15px;"></i>
                            <p style="font-weight:bold; color:#1a252f;">Belum ada soal kuis.</p>
                            <p>Silakan buat pertanyaan baru di panel sebelah kiri.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </body>
    </html>