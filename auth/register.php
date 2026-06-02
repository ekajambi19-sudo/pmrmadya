<?php
session_start();
// PERBAIKAN 1: Tambahkan '../' agar bisa memanggil file koneksi di luar folder auth
require '../config/koneksi.php';

$alert_msg = "";
$redirect_login = false;

if (isset($_POST['register'])) {
    $nama_lengkap = htmlspecialchars(mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']));
    $username     = htmlspecialchars(mysqli_real_escape_string($koneksi, $_POST['username']));
    $email        = htmlspecialchars(mysqli_real_escape_string($koneksi, $_POST['email']));
    $role         = mysqli_real_escape_string($koneksi, $_POST['role']); // Mengambil dari input form
    
    // Hash password demi keamanan
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Cek apakah username sudah dipakai
    $cek_user = mysqli_query($koneksi, "SELECT username FROM users WHERE username = '$username'");
    if (mysqli_num_rows($cek_user) > 0) {
        $alert_msg = "Username sudah terdaftar! Silakan gunakan username lain.";
    } else {
        $query = "INSERT INTO users (nama_lengkap, username, password, role, email) 
                  VALUES ('$nama_lengkap', '$username', '$password', '$role', '$email')";
        
        if (mysqli_query($koneksi, $query)) {
            $alert_msg = "Registrasi sebagai $role berhasil! Silakan login.";
            $redirect_login = true;
        } else {
            $alert_msg = "Terjadi kesalahan sistem: " . mysqli_error($koneksi);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Akun - PMR SMPN 11</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">

    <a href="login.php" class="btn-back-absolute">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Login
    </a>

    <div class="logo-header">
        <div class="logo-circle"><i class="fa-solid fa-user-plus"></i></div>
        <h1>Registrasi Akun</h1>
        <p>E-Learning PMR SMPN 11</p>
    </div>

    <div class="auth-card">
        <h2>Buat Akun Baru</h2>
        <form method="POST" action="">
            
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <div class="input-wrapper">
                    <i class="fa-regular fa-id-card"></i>
                    <input type="text" name="nama_lengkap" placeholder="Masukkan nama lengkap" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Email</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" name="email" placeholder="Masukkan alamat email" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Username</label>
                <div class="input-wrapper">
                    <i class="fa-regular fa-user"></i>
                    <input type="text" name="username" placeholder="Buat username" required autocomplete="off">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Daftar Sebagai</label>
                <div class="input-wrapper">
                    <select name="role" required style="width: 100%; border:none; background:transparent; outline:none; padding: 10px;">
                        <option value="Siswa">Siswa</option>
                        <option value="Pelatih">Pelatih</option>
                        <option value="Pembina">Pembina</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" placeholder="Buat password" required>
                </div>
            </div>

            <button type="submit" name="register" class="btn-primary">
                <i class="fa-solid fa-paper-plane"></i> Daftar Sekarang
            </button>

            <div class="auth-footer-text">
                Sudah punya akun? <a href="login.php">Masuk di sini</a>
            </div>
        </form>
    </div>

    <?php if ($alert_msg != ""): ?>
    <script>
        setTimeout(function() {
            alert("<?= $alert_msg; ?>");
            <?php if ($redirect_login): ?>
            // Link ini tetap aman karena login.php ada di folder yang sama (auth)
            window.location.href = 'login.php';
            <?php endif; ?>
        }, 100);
    </script>
    <?php endif; ?>

</body>
</html>