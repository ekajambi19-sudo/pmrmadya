<?php
session_start();
// PERBAIKAN 1: Tambahkan '../' untuk keluar dari folder auth dan masuk ke config
include '../config/koneksi.php';

// Variabel untuk menampung pesan error agar HTML dirender lebih dulu
$error_msg = "";

// Jika sudah login, redirect ke dashboard sesuai role
if (isset($_SESSION['status_login'])) {
    // PERBAIKAN 2: Tambahkan '../' agar redirect mengarah ke luar folder auth
    if ($_SESSION['role'] == 'Siswa') {
        header("Location: ../siswa/dashboard_siswa.php");
    } elseif ($_SESSION['role'] == 'Pelatih') {
        header("Location: ../pelatih/dashboard_pelatih.php");
    } elseif ($_SESSION['role'] == 'Pembina') {
        header("Location: ../pembina/index.php"); 
    }
    exit;
}

if (isset($_POST['login'])) {
    $user = mysqli_real_escape_string($koneksi, $_POST['username']);
    $pass = $_POST['password'];
    
    // Query hanya mengecek username saja, role akan diketahui setelah data ditemukan
    $q = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$user'");
    
    if ($q && mysqli_num_rows($q) > 0) {
        $data = mysqli_fetch_assoc($q);
        
        // Cek kecocokan password (menggunakan password_verify jika saat register di-hash dengan password_hash)
        if (password_verify($pass, $data['password']) || $pass == $data['password']) {
            $_SESSION['status_login'] = true;
            $_SESSION['id_user']      = $data['id_user'];
            $_SESSION['role']         = $data['role'];
            $_SESSION['username']     = $data['username']; 
            $_SESSION['nama_lengkap'] = $data['nama_lengkap']; 
            
            // REDIRECT BERDASARKAN ROLE DARI DATABASE
            // PERBAIKAN 3: Tambahkan '../' di sini juga
            if ($data['role'] == 'Siswa') {
                header("Location: ../siswa/dashboard_siswa.php");
            } elseif ($data['role'] == 'Pelatih') {
                header("Location: ../pelatih/dashboard_pelatih.php");
            } elseif ($data['role'] == 'Pembina') {
                header("Location: ../pembina/index.php");
            }
            exit;
        } else {
            $error_msg = "Password yang Anda masukkan salah!";
        }
    } else {
        $error_msg = "Username tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PMR SMPN 11</title>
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

        /* Header Logo Text */
        .logo-header { text-align: center; margin-bottom: 25px; }
        .logo-circle {
            width: 70px; height: 70px;
            background-color: #e3000f; 
            border-radius: 50%;
            display: flex; justify-content: center; align-items: center;
            margin: 0 auto 15px auto;
            color: white; font-size: 30px; font-weight: bold;
            box-shadow: 0 4px 10px rgba(227, 0, 15, 0.2);
        }
        .logo-header h1 { font-size: 24px; color: #1a252f; font-weight: 800; letter-spacing: 0.5px; }
        .logo-header p { font-size: 14px; color: #5c6a79; margin-top: 3px; }
        .logo-header span { font-size: 12px; color: #8492a6; }

        /* Card Login */
        .login-card {
            background: #fff;
            width: 100%; max-width: 400px;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
        }
        .login-card h2 { text-align: center; color: #1a252f; font-size: 22px; font-weight: 800; margin-bottom: 25px; }

        .form-group-label { font-size: 14px; font-weight: 700; color: #1a252f; margin-bottom: 10px; display: block; }

        /* Input Fields */
        .input-group { margin-bottom: 20px; }
        .input-wrapper { position: relative; }
        .input-wrapper i {
            position: absolute;
            left: 15px; top: 50%;
            transform: translateY(-50%);
            color: #9ba6b5;
        }
        .input-wrapper input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 1.5px solid #eaedf2;
            border-radius: 10px;
            font-size: 14px;
            color: #1a252f;
            transition: border-color 0.3s ease;
        }
        .input-wrapper input:focus { outline: none; border-color: #e3000f; }

        /* Options: Remember & Forgot */
        .options { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; font-size: 14px; }
        .options label { display: flex; align-items: center; gap: 8px; color: #1a252f; cursor: pointer; font-weight: 600;}
        .options input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; accent-color: #34495e; }
        .options a { color: #e3000f; text-decoration: none; font-weight: 700; }
        .options a:hover { text-decoration: underline; }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            padding: 14px;
            background-color: #e3000f;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            transition: 0.3s ease;
            box-shadow: 0 4px 15px rgba(227, 0, 15, 0.3);
            display: flex; justify-content: center; align-items: center; gap: 10px;
        }
        .btn-submit:hover { background-color: #c0000d; transform: translateY(-2px); }

        /* Register Text */
        .register-text { text-align: center; margin-top: 25px; font-size: 14px; color: #5c6a79; }
        .register-text a { color: #e3000f; font-weight: 700; text-decoration: none; }
        .register-text a:hover { text-decoration: underline; }

        /* Footer */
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
        <h2>Selamat Datang</h2>
        <form method="POST" action="">
            
            <div class="input-group">
                <label class="form-group-label">Username</label>
                <div class="input-wrapper">
                    <i class="fa-regular fa-user"></i>
                    <input type="text" name="username" placeholder="Masukkan username" required autocomplete="off">
                </div>
            </div>

            <div class="input-group">
                <label class="form-group-label">Password</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>
            </div>

            <div class="options">
                <label>
                    <input type="checkbox" name="remember"> Ingat saya
                </label>
                <a href="lupa_password.php">Lupa password?</a>
            </div>

            <button type="submit" name="login" class="btn-submit">
                <i class="fa-solid fa-arrow-right-to-bracket"></i> Masuk
            </button>

            <div class="register-text">
                Belum punya akun? <a href="register.php">Daftar sekarang</a>
            </div>
        </form>
    </div>

    <div class="footer">
        &copy; 2026 PMR SMPN 11 Kota Jambi. All rights reserved.
    </div>

    <?php if ($error_msg != ""): ?>
    <script>
        setTimeout(function() {
            alert("<?= $error_msg; ?>");
        }, 100);
    </script>
    <?php endif; ?>

</body>
</html>