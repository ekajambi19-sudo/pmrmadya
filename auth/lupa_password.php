<?php
session_start();
require '../config/koneksi.php';

$pesan = "";
$status = ""; 
$redirect_login = false;

if (isset($_POST['reset_password'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);
    
    // Hash password baru untuk keamanan
    $password_baru = password_hash($_POST['password_baru'], PASSWORD_DEFAULT);
    
    // Cek apakah kombinasi username dan email ini COCOK di database
    $cek_user = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username' AND email='$email'");
    
    if (mysqli_num_rows($cek_user) > 0) {
        // Jika cocok, langsung update passwordnya
        $update = mysqli_query($koneksi, "UPDATE users SET password='$password_baru' WHERE username='$username'");
        
        if ($update) {
            $pesan = "Password Anda berhasil diperbarui! Silakan login dengan password baru.";
            $status = "success";
            $redirect_login = true;
        } else {
            $pesan = "Terjadi kesalahan sistem saat mengupdate password.";
            $status = "error";
        }
    } else {
        $pesan = "Data tidak valid! Username dan Email tidak cocok atau tidak terdaftar.";
        $status = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - PMR SMPN 11</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Nunito', sans-serif; }
        body { 
            background-color: #fafbfc; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh;
            flex-direction: column;
        }
        .logo-header { text-align: center; margin-bottom: 25px; }
        .logo-circle {
            width: 70px; height: 70px; background-color: #e3000f; border-radius: 50%;
            display: flex; justify-content: center; align-items: center;
            margin: 0 auto 15px auto; color: white; font-size: 30px; font-weight: bold;
            box-shadow: 0 4px 10px rgba(227, 0, 15, 0.2);
        }
        .logo-header h1 { font-size: 24px; color: #1a252f; font-weight: 800; letter-spacing: 0.5px; }
        .logo-header p { font-size: 14px; color: #5c6a79; margin-top: 3px; }
        .logo-header span { font-size: 12px; color: #8492a6; }
        
        .login-card {
            background: #fff; width: 100%; max-width: 400px; padding: 40px;
            border-radius: 20px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
        }
        .login-card h2 { text-align: center; color: #1a252f; font-size: 22px; font-weight: 800; margin-bottom: 10px; }
        .login-card p.subtitle { text-align: center; font-size: 14px; color: #5c6a79; margin-bottom: 25px; }
        
        .form-group-label { font-size: 14px; font-weight: 700; color: #1a252f; margin-bottom: 10px; display: block; }
        .input-group { margin-bottom: 20px; }
        .input-wrapper { position: relative; }
        .input-wrapper i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #9ba6b5; }
        .input-wrapper input {
            width: 100%; padding: 14px 15px 14px 45px; border: 1.5px solid #eaedf2;
            border-radius: 10px; font-size: 14px; color: #1a252f; transition: border-color 0.3s ease;
        }
        .input-wrapper input:focus { outline: none; border-color: #e3000f; }
        
        .btn-submit {
            width: 100%; padding: 14px; background-color: #e3000f; color: white; border: none;
            border-radius: 10px; font-size: 16px; font-weight: 800; cursor: pointer;
            transition: 0.3s ease; box-shadow: 0 4px 15px rgba(227, 0, 15, 0.3);
            display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 10px;
        }
        .btn-submit:hover { background-color: #c0000d; transform: translateY(-2px); }
        .register-text { text-align: center; margin-top: 25px; font-size: 14px; color: #5c6a79; }
        .register-text a { color: #e3000f; font-weight: 700; text-decoration: none; }
        .register-text a:hover { text-decoration: underline; }
        .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #8492a6; }
    </style>
</head>
<body>

    <div class="logo-header">
        <div class="logo-circle"><i class="fa-solid fa-plus"></i></div>
        <h1>PMR SMPN 11</h1>
        <p>Kota Jambi</p>
        <span>Platform E-Learning</span>
    </div>

    <div class="login-card">
        <h2>Lupa Password?</h2>
        <p class="subtitle">Verifikasi data Anda untuk mereset password.</p>

        <form method="POST" action="">
            <div class="input-group">
                <label class="form-group-label">Username</label>
                <div class="input-wrapper">
                    <i class="fa-regular fa-user"></i>
                    <input type="text" name="username" placeholder="Masukkan username Anda" required autocomplete="off">
                </div>
            </div>

            <div class="input-group">
                <label class="form-group-label">Email Terdaftar</label>
                <div class="input-wrapper">
                    <i class="fa-regular fa-envelope"></i>
                    <input type="email" name="email" placeholder="Masukkan alamat email Anda" required autocomplete="off">
                </div>
            </div>

            <div class="input-group">
                <label class="form-group-label">Password Baru</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password_baru" placeholder="Buat password baru" required>
                </div>
            </div>

            <button type="submit" name="reset_password" class="btn-submit">
                <i class="fa-solid fa-rotate"></i> Update Password
            </button>

            <div class="register-text">
                Ingat password Anda? <a href="login.php">Kembali ke Login</a>
            </div>
        </form>
    </div>

    <div class="footer">
        &copy; 2026 PMR SMPN 11 Kota Jambi. All rights reserved.
    </div>

    <?php if ($pesan != ""): ?>
    <script>
        setTimeout(function() {
            alert("<?= strip_tags($pesan); ?>");
            <?php if ($redirect_login): ?>
                // Jika sukses, langsung arahkan kembali ke halaman login
                window.location.href = 'login.php';
            <?php endif; ?>
        }, 100);
    </script>
    <?php endif; ?>

</body>
</html>