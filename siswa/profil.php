<?php
session_start();
require_once '../config/koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Siswa') {
    header("Location: ../login.php");
    exit;
}

/** @var mysqli $koneksi */
$id_user = mysqli_real_escape_string($koneksi, $_SESSION['id_user']);
$alert_msg = "";
$alert_type = ""; // 'success' atau 'error'

// Proses ketika tombol "Simpan Perubahan" ditekan
if (isset($_POST['update_profil'])) {
    $nama_lengkap   = htmlspecialchars(mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']));
    $email          = htmlspecialchars(mysqli_real_escape_string($koneksi, $_POST['email']));
    $password       = $_POST['password'];
    
    // Data Baru
    $nis            = htmlspecialchars(mysqli_real_escape_string($koneksi, $_POST['nis']));
    $alamat         = htmlspecialchars(mysqli_real_escape_string($koneksi, $_POST['alamat']));
    $tanggal_lahir  = mysqli_real_escape_string($koneksi, $_POST['tanggal_lahir']);
    $tahun_masuk    = mysqli_real_escape_string($koneksi, $_POST['tahun_masuk']);
    $jenis_kelamin  = mysqli_real_escape_string($koneksi, $_POST['jenis_kelamin']);
    $no_hp          = htmlspecialchars(mysqli_real_escape_string($koneksi, $_POST['no_hp']));
    $golongan_darah = mysqli_real_escape_string($koneksi, $_POST['golongan_darah']);

    // Query dasar update
    $query_update = "UPDATE users SET 
                     nama_lengkap = '$nama_lengkap', 
                     email = '$email',
                     nis = '$nis',
                     alamat = '$alamat',
                     tanggal_lahir = '$tanggal_lahir',
                     tahun_masuk = '$tahun_masuk',
                     jenis_kelamin = '$jenis_kelamin',
                     no_hp = '$no_hp',
                     golongan_darah = '$golongan_darah'";

    // Jika password diisi, berarti user ingin ganti password
    if (!empty($password)) {
        $pass_hash = password_hash($password, PASSWORD_DEFAULT);
        $query_update .= ", password = '$pass_hash'";
    }

    // Proses Upload Foto (Jika user memilih foto baru)
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['name'] != '') {
        $foto_nama = $_FILES['foto_profil']['name'];
        $foto_tmp  = $_FILES['foto_profil']['tmp_name'];
        $foto_size = $_FILES['foto_profil']['size'];
        $foto_ext  = strtolower(pathinfo($foto_nama, PATHINFO_EXTENSION));
        $ext_boleh = ['jpg', 'jpeg', 'png'];

        if (in_array($foto_ext, $ext_boleh)) {
            if ($foto_size <= 10485760) {
                $foto_baru = "profil_" . $id_user . "_" . time() . "." . $foto_ext;
                $dir_upload = "../assets/uploads/profil/";

                if (!is_dir($dir_upload)) { mkdir($dir_upload, 0777, true); }

                $q_lama = mysqli_query($koneksi, "SELECT foto_profil FROM users WHERE id_user = '$id_user'");
                $dt_lama = mysqli_fetch_assoc($q_lama);
                if ($dt_lama['foto_profil'] && file_exists($dir_upload . $dt_lama['foto_profil'])) {
                    unlink($dir_upload . $dt_lama['foto_profil']);
                }

                if (move_uploaded_file($foto_tmp, $dir_upload . $foto_baru)) {
                    $query_update .= ", foto_profil = '$foto_baru'";
                } else {
                    $alert_msg = "Gagal mengunggah foto ke server.";
                    $alert_type = "error";
                }
            } else {
                $alert_msg = "Gagal! Ukuran foto terlalu besar. Maksimal 10MB.";
                $alert_type = "error";
            }
        } else {
            $alert_msg = "Gagal! Format foto harus JPG, JPEG, atau PNG.";
            $alert_type = "error";
        }
    }

    // Eksekusi Update ke Database jika tidak ada error sebelumnya
    if (empty($alert_msg)) {
        $query_update .= " WHERE id_user = '$id_user'";
        if (mysqli_query($koneksi, $query_update)) {
            $alert_msg = "Profil berhasil diperbarui!";
            $alert_type = "success";
            $_SESSION['nama_lengkap'] = $nama_lengkap; 
        } else {
            $alert_msg = "Terjadi kesalahan sistem: " . mysqli_error($koneksi);
            $alert_type = "error";
        }
    }
}

// Ambil data terbaru
$query = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = '$id_user'");
$siswa = mysqli_fetch_assoc($query);

// Tentukan foto
$foto_tampil = ($siswa['foto_profil']) ? "../assets/uploads/profil/" . $siswa['foto_profil'] : "https://ui-avatars.com/api/?name=" . urlencode($siswa['nama_lengkap']) . "&background=e3000f&color=fff";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - E-Learning PMR</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

        .container { max-width: 900px; margin: 40px auto; padding: 0 20px; }
        .profile-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        
        .card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .profile-pic-area { text-align: center; }
        .profile-pic-area img { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid #fdf2f2; margin-bottom: 15px; }
        .profile-pic-area h3 { color: #1a252f; font-weight: 800; font-size: 20px; margin-bottom: 5px; }
        .profile-pic-area p { color: #7f8c8d; font-size: 14px; margin-bottom: 20px; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 700; color: #1a252f; margin-bottom: 8px; font-size: 14px; }
        .form-control { width: 100%; padding: 12px 15px; border: 1.5px solid #eaedf2; border-radius: 10px; font-size: 14px; color: #1a252f; transition: 0.3s; }
        .form-control:focus { border-color: #e3000f; outline: none; }
        .form-control.readonly { background-color: #f8fafc; cursor: not-allowed; }
        
        .file-input { font-size: 14px; }
        .file-input::file-selector-button { background: #eff6ff; color: #3b82f6; border: none; padding: 8px 15px; border-radius: 8px; font-weight: 700; cursor: pointer; transition: 0.3s; margin-right: 10px; }
        .file-input::file-selector-button:hover { background: #dbeafe; }

        .btn-save { background: #e3000f; color: white; border: none; padding: 12px 25px; border-radius: 10px; font-weight: 800; font-size: 15px; cursor: pointer; transition: 0.3s; width: 100%; display: flex; justify-content: center; align-items: center; gap: 8px; }
        .btn-save:hover { background: #c0000d; transform: translateY(-2px); }
        .help-text { font-size: 12px; color: #9ba6b5; margin-top: 5px; }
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
            <a href="quiz.php" class="nav-item"><i class="fa-regular fa-circle-question"></i> Quiz</a>
            <a href="profil.php" class="nav-item active"><i class="fa-solid fa-user-gear"></i> Profil</a>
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
        <h2 style="color: #1a252f; font-weight: 800; margin-bottom: 20px;">Pengaturan Profil</h2>

        <div class="profile-grid">
            <div class="card profile-pic-area">
                <img src="<?= $foto_tampil; ?>" alt="Foto Profil">
                <h3><?= htmlspecialchars($siswa['nama_lengkap']); ?></h3>
                <p>Siswa PMR Tingkat Madya</p>
                <div style="background: #f0fdf4; color: #16a34a; padding: 10px; border-radius: 10px; font-weight: 700; font-size: 13px;">
                    <i class="fa-solid fa-check-circle"></i> Akun Aktif
                </div>
            </div>

            <div class="card">
                <form method="POST" action="" enctype="multipart/form-data">
                    
                    <div class="form-group">
                        <label>Foto Profil (Opsional)</label>
                        <input type="file" name="foto_profil" class="form-control file-input" accept="image/jpeg, image/png, image/jpg">
                        <div class="help-text">Format: JPG, JPEG, PNG. Maksimal ukuran 10MB.</div>
                    </div>

                    <div class="form-group">
                        <label>Username (Tidak bisa diubah)</label>
                        <input type="text" class="form-control readonly" value="<?= htmlspecialchars($siswa['username']); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($siswa['nama_lengkap']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($siswa['email']); ?>" required>
                    </div>

                    <div class="form-group">
    <label>NIS</label>
    <input type="text" name="nis" class="form-control" value="<?= htmlspecialchars($siswa['nis'] ?? ''); ?>">
</div>

<div class="form-group">
    <label>Alamat</label>
    <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($siswa['alamat'] ?? ''); ?></textarea>
</div>

                    <div class="form-group">
                        <label>Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" class="form-control" value="<?= $siswa['tanggal_lahir']; ?>">
                    </div>

                    <div class="form-group">
                        <label>Tahun Masuk</label>
                        <input type="number" name="tahun_masuk" class="form-control" value="<?= $siswa['tahun_masuk']; ?>" placeholder="Contoh: 2026">
                    </div>

                    <div class="form-group">
                        <label>Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-control">
                            <option value="L" <?= $siswa['jenis_kelamin'] == 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                            <option value="P" <?= $siswa['jenis_kelamin'] == 'P' ? 'selected' : ''; ?>>Perempuan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>No. HP / WhatsApp</label>
                        <input type="number" name="no_hp" class="form-control" value="<?= htmlspecialchars($siswa['no_hp']); ?>">
                    </div>

                    <div class="form-group">
                        <label>Golongan Darah</label>
                        <select name="golongan_darah" class="form-control">
                            <option value="" disabled <?= empty($siswa['golongan_darah']) ? 'selected' : ''; ?>>Pilih Golongan Darah</option>
                            <option value="A" <?= $siswa['golongan_darah'] == 'A' ? 'selected' : ''; ?>>A</option>
                            <option value="B" <?= $siswa['golongan_darah'] == 'B' ? 'selected' : ''; ?>>B</option>
                            <option value="AB" <?= $siswa['golongan_darah'] == 'AB' ? 'selected' : ''; ?>>AB</option>
                            <option value="O" <?= $siswa['golongan_darah'] == 'O' ? 'selected' : ''; ?>>O</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Password Baru (Opsional)</label>
                        <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
                    </div>

                    <button type="submit" name="update_profil" class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php if ($alert_msg != ""): ?>
    <script>
        Swal.fire({
            title: "<?= $alert_type == 'success' ? 'Berhasil!' : 'Oops...' ?>",
            text: "<?= $alert_msg ?>",
            icon: "<?= $alert_type ?>",
            confirmButtonColor: "<?= $alert_type == 'success' ? '#16a34a' : '#e3000f' ?>"
        });
    </script>
    <?php endif; ?>

</body>
</html>