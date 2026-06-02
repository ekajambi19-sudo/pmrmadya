<?php
session_start();
// Memanggil file koneksi database. Karena file ini di folder 'pelatih', kita mundur satu folder ('../')
include '../config/koneksi.php';

// Proteksi Halaman: Cek apakah user sudah login dan benar-benar seorang 'Pelatih'
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Pelatih') {
  header("Location: ../auth/login.php");
    exit;
}

// Menampung nama pelatih dari session
$nama_pelatih = $_SESSION['username'];

// 1. Mengambil Data Total Materi
$query_materi = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM materi");
$data_materi = mysqli_fetch_assoc($query_materi);
$total_materi = $data_materi['total'];

// 2. Mengambil Data Total Soal
$query_soal = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM soal");
$data_soal = mysqli_fetch_assoc($query_soal);
$total_soal = $data_soal['total'];

// 3. Mengambil Data Jumlah Siswa
$query_siswa = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role='Siswa'");
$data_siswa = mysqli_fetch_assoc($query_siswa);
$total_siswa = $data_siswa['total'];

// 4. Mengambil Rata-rata Nilai Kuis Siswa
$query_nilai = mysqli_query($koneksi, "SELECT AVG(skor) as rata_rata FROM nilai_siswa");
$data_nilai = mysqli_fetch_assoc($query_nilai);
// Jika belum ada nilai sama sekali, tampilkan 0. Jika ada, bulatkan 1 angka di belakang koma.
$rata_nilai = $data_nilai['rata_rata'] ? round($data_nilai['rata_rata'], 1) : 0;

// 5. Mengambil 3 Aktivitas Terbaru
$query_aktivitas = mysqli_query($koneksi, "SELECT * FROM log_aktivitas ORDER BY waktu DESC LIMIT 3");

// 6. Mengambil 3 Pengumuman/Jadwal Terbaru dari Pembina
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelatih - PMR</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #fbfbfc; }
    </style>
</head>
<body class="text-gray-800">

    <header class="bg-white px-6 py-4 flex justify-between items-center shadow-sm">
        <div class="flex items-center gap-4">
            <div class="bg-red-600 text-white w-10 h-10 flex justify-center items-center rounded-lg shadow">
                <i class="fa-solid fa-plus text-xl"></i>
            </div>
            <div>
                <h1 class="font-bold text-lg text-gray-900 leading-tight">Dashboard Pelatih</h1>
                <p class="text-xs text-gray-500">PMR SMPN 11 Kota Jambi</p>
            </div>
        </div>
        
        <div class="flex items-center gap-6">
            <div class="text-right">
                <p class="font-bold text-sm text-gray-900"><?= htmlspecialchars($nama_pelatih); ?></p>
                <p class="text-xs text-gray-500">Pelatih PMR</p>
            </div>
            <a href="../auth/logout.php" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-2 shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar
            </a>
        </div>
    </header>

    <main class="max-w-6xl mx-auto p-6 mt-2">
        
        <div class="bg-gradient-to-r from-red-600 to-orange-500 rounded-2xl p-8 mb-8 text-white shadow-md">
            <h2 class="text-3xl font-bold mb-2">Selamat Datang, <?= htmlspecialchars($nama_pelatih); ?>! 👋</h2>
            <p class="text-red-100 font-medium">Kelola materi dan soal pembelajaran PMR dengan mudah</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between">
                <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex justify-center items-center text-xl mb-4">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= $total_materi; ?></h3>
                    <p class="text-sm text-gray-500 mb-2">Total Materi</p>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between">
                <div class="w-12 h-12 rounded-xl bg-purple-100 text-purple-600 flex justify-center items-center text-xl mb-4">
                    <i class="fa-solid fa-file-circle-question"></i>
                </div>
                <div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= $total_soal; ?></h3>
                    <p class="text-sm text-gray-500 mb-2">Total Soal</p>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between">
                <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 flex justify-center items-center text-xl mb-4">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= $total_siswa; ?></h3>
                    <p class="text-sm text-gray-500 mb-2">Siswa Terdaftar</p>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between">
                <div class="w-12 h-12 rounded-xl bg-orange-100 text-orange-600 flex justify-center items-center text-xl mb-4">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= $rata_nilai; ?></h3>
                    <p class="text-sm text-gray-500 mb-2">Rata-rata Nilai</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <a href="kelola_materi.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition group">
                <div>
                    <div class="w-14 h-14 rounded-2xl bg-blue-100 text-blue-600 flex justify-center items-center text-2xl mb-4">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Kelola Materi</h3>
                    <p class="text-sm text-gray-500">Tambah, edit, atau hapus materi pembelajaran PMR</p>
                </div>
                <div class="text-gray-300 group-hover:text-blue-500 transition">
                    <i class="fa-solid fa-arrow-right text-2xl"></i>
                </div>
            </a>
            
            <a href="kelola_soal.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition group">
                <div>
                    <div class="w-14 h-14 rounded-2xl bg-purple-100 text-purple-600 flex justify-center items-center text-2xl mb-4">
                        <i class="fa-solid fa-file-circle-question"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1">Kelola Soal</h3>
                    <p class="text-sm text-gray-500">Tambah, edit, atau hapus soal quiz dan ujian</p>
                </div>
                <div class="text-gray-300 group-hover:text-purple-500 transition">
                    <i class="fa-solid fa-arrow-right text-2xl"></i>
                </div>
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-8">
            <div class="flex items-center gap-3 mb-6">
                <i class="fa-solid fa-bullhorn text-red-500 text-lg"></i>
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Pengumuman & Jadwal Latihan</h3>
                    <p class="text-xs text-gray-500">Informasi terbaru dari Pembina</p>
                </div>
            </div>

            <div class="space-y-4">
                <?php if(mysqli_num_rows($query_pengumuman) > 0): ?>
                    <?php while($p = mysqli_fetch_assoc($query_pengumuman)): ?>
                        
                        <div class="border border-gray-100 rounded-xl p-5 hover:border-red-200 hover:shadow-md transition-all bg-gray-50/30 group">
                            <h4 class="font-bold text-gray-900 text-base mb-3 group-hover:text-red-600 transition-colors">
                                <?= htmlspecialchars($p['judul_pengumuman']) ?>
                            </h4>
                            
                            <div class="flex flex-col md:flex-row gap-3 mb-3">
                                <?php if(!empty($p['tgl_pertemuan_1']) && $p['tgl_pertemuan_1'] != '0000-00-00'): ?>
                                <div class="flex-1 bg-blue-50/70 p-3 rounded-xl border border-blue-100 flex items-center gap-3">
                                    <div class="bg-white text-blue-500 w-9 h-9 rounded-lg flex items-center justify-center shadow-sm text-sm font-bold">1</div>
                                    <div>
                                        <div class="text-xs font-semibold text-blue-800 uppercase tracking-wide"><?= formatTanggalIndo($p['tgl_pertemuan_1']) ?></div>
                                        <div class="text-sm font-bold text-blue-600 mt-0.5"><i class="fa-regular fa-clock mr-1"></i> <?= date('H:i', strtotime($p['jam_pertemuan_1'])) ?> WIB</div>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if(!empty($p['tgl_pertemuan_2']) && $p['tgl_pertemuan_2'] != '0000-00-00'): ?>
                                <div class="flex-1 bg-emerald-50/70 p-3 rounded-xl border border-emerald-100 flex items-center gap-3">
                                    <div class="bg-white text-emerald-500 w-9 h-9 rounded-lg flex items-center justify-center shadow-sm text-sm font-bold">2</div>
                                    <div>
                                        <div class="text-xs font-semibold text-emerald-800 uppercase tracking-wide"><?= formatTanggalIndo($p['tgl_pertemuan_2']) ?></div>
                                        <div class="text-sm font-bold text-emerald-600 mt-0.5"><i class="fa-regular fa-clock mr-1"></i> <?= date('H:i', strtotime($p['jam_pertemuan_2'])) ?> WIB</div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <?php if(!empty($p['catatan'])): ?>
                            <div class="text-sm text-gray-700 bg-white p-3.5 rounded-xl border border-gray-200 leading-relaxed">
                                <strong class="text-gray-900"><i class="fa-solid fa-thumbtack text-red-400 mr-1"></i> Catatan:</strong><br> 
                                <?= nl2br(htmlspecialchars($p['catatan'])) ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="text-right mt-4 text-xs text-gray-400 font-medium">
                                Diposting: <?= date('d M Y', strtotime($p['tanggal_posting'])) ?>
                            </div>
                        </div>

                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-8 bg-gray-50/50 rounded-xl border border-dashed border-gray-200">
                        <i class="fa-regular fa-calendar-xmark text-4xl mb-3 text-gray-300"></i>
                        <p class="text-gray-500 font-medium text-sm">Belum ada jadwal terbaru.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-10">
            <div class="flex items-center gap-3 mb-6">
                <i class="fa-regular fa-clock text-gray-500 text-lg"></i>
                <h3 class="text-lg font-bold text-gray-900">Aktivitas Terbaru</h3>
            </div>
            
            <div class="flex flex-col gap-4">
                <?php if (mysqli_num_rows($query_aktivitas) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($query_aktivitas)): ?>
                        <div class="bg-gray-50/50 rounded-xl p-4 flex justify-between items-center border border-gray-50 hover:bg-gray-50 transition">
                            <div>
                                <h4 class="text-sm font-bold text-gray-900 mb-1"><?= htmlspecialchars($row['judul_item']); ?></h4>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars($row['keterangan_aksi']); ?></p>
                            </div>
                            <span class="text-xs text-gray-400"><?= date('d M Y, H:i', strtotime($row['waktu'])); ?></span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center p-4 text-gray-500 text-sm">
                        Belum ada aktivitas terbaru.
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </main>
</body>
</html>