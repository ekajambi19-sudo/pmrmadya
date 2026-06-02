<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Proteksi
if (!isset($_SESSION['status_login']) || $_SESSION['role'] !== 'Pembina') {
   header("Location: ../auth/login.php");
    exit;
}

// Ambil nama user untuk ditampilkan (Jika ada di session, jika tidak gunakan default 'Pembina')
$nama_pembina = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pembina';

// Mengambil Statistik (Database-friendly)
$total_siswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role='Siswa'"))['total'] ?? 0;
$total_pelatih = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role='Pelatih'"))['total'] ?? 0;
$total_pengumuman = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pengumuman"))['total'] ?? 0;
$total_hasil = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM nilai_siswa"))['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pembina - PMR SMPN 11</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #fbfbfc; }
    </style>
</head>
<body class="text-gray-800">

    <header class="bg-white px-6 py-4 flex justify-between items-center shadow-sm sticky top-0 z-20">
        <div class="flex items-center gap-4">
            <div class="bg-red-600 text-white w-10 h-10 flex justify-center items-center rounded-lg shadow-sm text-xl">
                <i class="fa-solid fa-plus"></i>
            </div>
            <div>
                <h1 class="font-bold text-lg text-gray-900 leading-tight">Dashboard Utama</h1>
                <p class="text-xs font-medium text-gray-500">PMR SMPN 11 Kota Jambi</p>
            </div>
        </div>
        
        <div class="flex items-center gap-6">
            <div class="text-right hidden md:block">
                <p class="font-bold text-sm text-gray-900"><?= htmlspecialchars($nama_pembina); ?></p>
                <p class="text-xs font-medium text-gray-500">Admin Pembina</p>
            </div>
            <a href="../auth/logout.php" onclick="return confirm('Yakin ingin keluar dari sistem?')" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition flex items-center gap-2 shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar
            </a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto p-6 mt-4">
        
        <div class="bg-gradient-to-r from-red-600 to-orange-500 rounded-2xl p-8 mb-8 text-white shadow-md relative overflow-hidden">
            <div class="relative z-10">
                <h2 class="text-3xl font-bold mb-2">Selamat Datang, <?= htmlspecialchars($nama_pembina); ?>! 👋</h2>
                <p class="text-red-50 text-sm md:text-base font-medium opacity-90 max-w-2xl">
                    Pantau dan kelola seluruh aktivitas sistem E-Learning PMR dari satu tempat.
                </p>
            </div>
            <div class="absolute top-0 right-0 -mr-12 -mt-12 w-64 h-64 bg-white opacity-10 rounded-full blur-3xl pointer-events-none"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between hover:shadow-md transition duration-300">
                <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 flex justify-center items-center text-xl mb-4">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= $total_siswa; ?></h3>
                    <p class="text-sm font-semibold text-gray-500 mb-1">Total Siswa</p>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between hover:shadow-md transition duration-300">
                <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex justify-center items-center text-xl mb-4">
                    <i class="fa-solid fa-user-tie"></i>
                </div>
                <div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= $total_pelatih; ?></h3>
                    <p class="text-sm font-semibold text-gray-500 mb-1">Total Pelatih</p>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between hover:shadow-md transition duration-300">
                <div class="w-12 h-12 rounded-xl bg-purple-100 text-purple-600 flex justify-center items-center text-xl mb-4">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= $total_hasil; ?></h3>
                    <p class="text-sm font-semibold text-gray-500 mb-1">Data Hasil Belajar</p>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between hover:shadow-md transition duration-300">
                <div class="w-12 h-12 rounded-xl bg-orange-100 text-orange-600 flex justify-center items-center text-xl mb-4">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= $total_pengumuman; ?></h3>
                    <p class="text-sm font-semibold text-gray-500 mb-1">Pengumuman Aktif</p>
                </div>
            </div>
        </div>

        <div class="mb-4">
            <h3 class="text-xl font-bold text-gray-900 mb-1">Menu Navigasi</h3>
            <p class="text-sm text-gray-500 mb-5">Pilih menu di bawah ini untuk mengelola sistem</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <a href="kelola_pengumuman.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition group">
                <div>
                    <div class="w-14 h-14 rounded-2xl bg-orange-50 text-orange-600 flex justify-center items-center text-2xl mb-4 transition-transform group-hover:scale-110">
                        <i class="fa-solid fa-bullhorn"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Kelola Pengumuman</h3>
                    <p class="text-sm text-gray-500">Buat jadwal latihan dan bagikan informasi ke anggota</p>
                </div>
                <div class="text-gray-300 group-hover:text-orange-500 transition">
                    <i class="fa-solid fa-arrow-right text-2xl"></i>
                </div>
            </a>
            
            <a href="data_siswa.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition group">
                <div>
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex justify-center items-center text-2xl mb-4 transition-transform group-hover:scale-110">
                        <i class="fa-solid fa-users-gear"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Kelola Data Siswa</h3>
                    <p class="text-sm text-gray-500">Lihat, edit, dan kelola data akun seluruh anggota PMR</p>
                </div>
                <div class="text-gray-300 group-hover:text-blue-500 transition">
                    <i class="fa-solid fa-arrow-right text-2xl"></i>
                </div>
            </a>
        </div>

    </main>
</body>
</html>