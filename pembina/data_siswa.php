<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Proteksi Akses
if (!isset($_SESSION['status_login']) || $_SESSION['role'] !== 'Pembina') {
    header("Location: ../login.php");
    exit;
}

$nama_pembina = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pembina';

// ================= FITUR UBAH STATUS =================
if (isset($_GET['id_user']) && isset($_GET['set_status'])) {
    $id_ubah = mysqli_real_escape_string($koneksi, $_GET['id_user']);
    $status_baru = mysqli_real_escape_string($koneksi, $_GET['set_status']);
    
    mysqli_query($koneksi, "UPDATE users SET status_anggota = '$status_baru' WHERE id_user = '$id_ubah'");
    header("Location: data_siswa.php");
    exit;
}
// =====================================================

// ================= FITUR EXPORT EXCEL =================
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    $filename = "Laporan_Data_Anggota_PMR_" . date('Y-m-d') . ".xls";
    
    header("Content-Type: application/vnd-ms-excel");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    
    echo '<table border="1" style="width: 100%; border-collapse: collapse;">';
    echo '<tr><th colspan="4" style="font-size: 16px; padding: 10px;">LAPORAN DATA ANGGOTA EKSKUL PMR - SMPN 11 KOTA JAMBI</th></tr>';
    echo '<tr><th colspan="4" style="text-align: left;">Tanggal Unduh: ' . date('d-m-Y H:i') . '</th></tr>';
    echo '<tr style="background-color: #f87171; color: white;">
            <th>No</th>
            <th>Nama Lengkap</th>
            <th>Username / NIS</th>
            <th>Status Anggota</th>
          </tr>';
          
    // Urutkan berdasarkan status (Aktif duluan, baru Alumni), lalu abjad nama
    $query_ex = mysqli_query($koneksi, "SELECT * FROM users WHERE role='Siswa' ORDER BY status_anggota ASC, nama_lengkap ASC");
    $no = 1;
    while($row = mysqli_fetch_assoc($query_ex)) {
        $nama = htmlspecialchars($row['nama_lengkap'] ?? $row['username']);
        $user = htmlspecialchars($row['username']);
        $status = htmlspecialchars($row['status_anggota'] ?? 'Aktif');
        echo "<tr>
                <td style='text-align:center;'>{$no}</td>
                <td>{$nama}</td>
                <td>{$user}</td>
                <td style='text-align:center;'>{$status}</td>
              </tr>";
        $no++;
    }
    echo '</table>';
    exit; 
}
// ======================================================

// Mengambil Data Statistik
$query_total = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role='Siswa'");
$total_siswa = mysqli_fetch_assoc($query_total)['total'] ?? 0;

$query_aktif = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role='Siswa' AND (status_anggota='Aktif' OR status_anggota IS NULL)");
$siswa_aktif = mysqli_fetch_assoc($query_aktif)['total'] ?? 0;

// Mengambil Data Siswa untuk Tabel
$data_siswa = mysqli_query($koneksi, "SELECT * FROM users WHERE role='Siswa' ORDER BY status_anggota ASC, nama_lengkap ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Siswa - PMR</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #fbfbfc; }
        
        @media print {
            body { background-color: white !important; }
            header, .no-print, .btn-action { display: none !important; }
            .print-only { display: block !important; text-align: center; margin-bottom: 20px; }
            .print-container { width: 100%; max-width: 100%; padding: 0; box-shadow: none; border: none; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #000 !important; padding: 8px !important; color: #000 !important; }
            th { background-color: #f3f4f6 !important; -webkit-print-color-adjust: exact; }
        }
        .print-only { display: none; }
    </style>
</head>
<body class="text-gray-800">

    <header class="bg-white px-6 py-4 flex justify-between items-center shadow-sm sticky top-0 z-20 no-print">
        <div class="flex items-center gap-4">
            <div class="bg-red-600 text-white w-10 h-10 flex justify-center items-center rounded-lg shadow-sm text-xl">
                <i class="fa-solid fa-plus"></i>
            </div>
            <div>
                <h1 class="font-bold text-lg text-gray-900 leading-tight">Kelola Data Siswa</h1>
                <p class="text-xs font-medium text-gray-500">PMR SMPN 11 Kota Jambi</p>
            </div>
        </div>
        
        <div class="flex items-center gap-6">
            <a href="index.php" class="text-gray-500 hover:text-gray-900 font-medium text-sm transition-colors hidden sm:flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            <div class="h-8 w-px bg-gray-200 hidden sm:block"></div>
            <div class="text-right hidden md:block">
                <p class="font-bold text-sm text-gray-900"><?= htmlspecialchars($nama_pembina); ?></p>
                <p class="text-xs font-medium text-gray-500">Admin Pembina</p>
            </div>
            <a href="../logout.php" onclick="return confirm('Yakin ingin keluar dari sistem?')" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition flex items-center gap-2 shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar
            </a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto p-6 mt-4 print-container">
        
        <div class="print-only">
            <h1 style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">LAPORAN DATA ANGGOTA PMR</h1>
            <h2 style="font-size: 16px; font-weight: bold; margin-bottom: 15px;">SMP NEGERI 11 KOTA JAMBI</h2>
            <hr style="border-top: 2px solid #000; margin-bottom: 20px;">
        </div>

        <div class="bg-gradient-to-r from-blue-600 to-cyan-500 rounded-2xl p-8 mb-6 text-white shadow-md relative overflow-hidden no-print">
            <div class="relative z-10 flex justify-between items-center flex-wrap gap-4">
                <div>
                    <h2 class="text-2xl font-bold mb-2">Data Anggota PMR 👥</h2>
                    <p class="text-blue-50 text-sm md:text-base font-medium opacity-90 max-w-2xl">
                        Semua akun siswa yang terdaftar di sistem akan otomatis terdata di sini. Anda dapat mengubah status keanggotaan dan mengunduh laporannya.
                    </p>
                </div>
                <div class="flex gap-3">
                    <button onclick="window.print()" class="bg-white text-blue-600 hover:bg-gray-50 px-5 py-2.5 rounded-xl font-bold transition flex items-center gap-2 shadow-sm">
                        <i class="fa-solid fa-file-pdf text-red-500"></i> Unduh PDF
                    </button>
                    <a href="?export=excel" class="bg-white text-blue-600 hover:bg-gray-50 px-5 py-2.5 rounded-xl font-bold transition flex items-center gap-2 shadow-sm">
                        <i class="fa-solid fa-file-excel text-green-500"></i> Unduh Excel
                    </a>
                </div>
            </div>
            <div class="absolute top-0 right-0 -mr-12 -mt-12 w-64 h-64 bg-white opacity-10 rounded-full blur-3xl pointer-events-none"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 no-print">
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center gap-5">
                <div class="w-14 h-14 rounded-xl bg-blue-50 text-blue-600 flex justify-center items-center text-2xl">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-500 mb-0.5">Total Registrasi Akun</p>
                    <h3 class="text-3xl font-bold text-gray-900"><?= $total_siswa; ?> <span class="text-base font-medium text-gray-500">Siswa</span></h3>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center gap-5">
                <div class="w-14 h-14 rounded-xl bg-green-50 text-green-600 flex justify-center items-center text-2xl">
                    <i class="fa-solid fa-user-check"></i>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-500 mb-0.5">Total Anggota Aktif</p>
                    <h3 class="text-3xl font-bold text-gray-900"><?= $siswa_aktif; ?> <span class="text-base font-medium text-gray-500">Siswa</span></h3>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-white flex justify-between items-center no-print">
                <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                    <i class="fa-solid fa-list-ul text-blue-500"></i> Daftar Seluruh Anggota PMR
                </h3>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50/80 border-b border-gray-100">
                        <tr>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-16 text-center">No</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Nama Lengkap</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Username / NIS</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Status</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php 
                        if(mysqli_num_rows($data_siswa) > 0):
                            $no = 1;
                            while($row = mysqli_fetch_assoc($data_siswa)): 
                                $nama = htmlspecialchars($row['nama_lengkap'] ?? $row['username']);
                                $username = htmlspecialchars($row['username']);
                                $status = $row['status_anggota'] ?? 'Aktif';
                        ?>
                        <tr class="hover:bg-gray-50/80 transition-colors group">
                            <td class="px-6 py-4 text-center text-sm font-bold text-gray-600"><?= $no++; ?></td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-bold text-gray-900"><?= $nama; ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-mono text-gray-600 bg-gray-50 px-2 py-1 rounded inline-block border border-gray-200"><?= $username; ?></div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php if($status == 'Alumni'): ?>
                                    <span class="bg-slate-100 text-slate-700 text-xs font-bold px-3 py-1.5 rounded-full border border-slate-200 inline-flex items-center gap-1">
                                        <i class="fa-solid fa-graduation-cap"></i> Alumni
                                    </span>
                                <?php else: ?>
                                    <span class="bg-green-100 text-green-700 text-xs font-bold px-3 py-1.5 rounded-full border border-green-200 inline-flex items-center gap-1">
                                        <i class="fa-solid fa-circle-check"></i> Aktif
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right no-print">
                                <?php if($status == 'Aktif'): ?>
                                    <a href="?id_user=<?= $row['id_user'] ?>&set_status=Alumni" 
                                       onclick="return confirm('Tandai <?= $nama ?> sebagai Alumni (Sudah Lulus)?')"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-bold hover:bg-gray-50 hover:text-blue-600 transition shadow-sm">
                                        <i class="fa-solid fa-graduation-cap"></i> Luluskan
                                    </a>
                                <?php else: ?>
                                    <a href="?id_user=<?= $row['id_user'] ?>&set_status=Aktif" 
                                       onclick="return confirm('Kembalikan status <?= $nama ?> menjadi Anggota Aktif?')"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-bold hover:bg-gray-50 hover:text-green-600 transition shadow-sm">
                                        <i class="fa-solid fa-rotate-left"></i> Aktifkan
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php 
                            endwhile; 
                        else:
                        ?>
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center text-gray-500">
                                <div class="text-5xl mb-4 text-gray-300"><i class="fa-solid fa-users-slash"></i></div>
                                <p class="text-base font-semibold text-gray-700">Belum ada data siswa</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="print-only" style="margin-top: 40px; text-align: right; font-size: 14px;">
                <p>Jambi, <?= date('d M Y') ?></p>
                <br><br><br><br>
                <p style="font-weight: bold;">( <?= htmlspecialchars($nama_pembina) ?> )</p>
                <p>Pembina PMR</p>
            </div>

        </div>
    </main>
</body>
</html>