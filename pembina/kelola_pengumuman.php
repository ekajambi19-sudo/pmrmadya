<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Proteksi akses
if (!isset($_SESSION['status_login']) || $_SESSION['role'] !== 'Pembina') {
    header("Location: ../login.php");
    exit;
}

// ================= FITUR BARU: AUTO-DELETE BULAN LALU =================
// Menghapus semua jadwal yang diposting pada bulan-bulan sebelumnya.
// (Otomatis menyisakan jadwal di bulan saat ini saja)
mysqli_query($koneksi, "DELETE FROM pengumuman WHERE DATE_FORMAT(tanggal_posting, '%Y-%m') < DATE_FORMAT(CURRENT_DATE(), '%Y-%m')");
// ======================================================================

// Fungsi Pemetaan Hari & Tanggal Indonesia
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

function getHariIndo($date) {
    $hari = date('D', strtotime($date));
    $map = ['Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'];
    return $map[$hari] ?? '';
}

// 1. FUNGSI CRUD: TAMBAH
if (isset($_POST['tambah'])) {
    $judul   = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $tgl_1   = mysqli_real_escape_string($koneksi, $_POST['tgl_1']);
    $jam_1   = mysqli_real_escape_string($koneksi, $_POST['jam_1']);
    $tgl_2   = mysqli_real_escape_string($koneksi, $_POST['tgl_2']);
    $jam_2   = mysqli_real_escape_string($koneksi, $_POST['jam_2']);
    $catatan = mysqli_real_escape_string($koneksi, $_POST['catatan']);
    
    $query = "INSERT INTO pengumuman (judul_pengumuman, tgl_pertemuan_1, jam_pertemuan_1, tgl_pertemuan_2, jam_pertemuan_2, catatan) 
              VALUES ('$judul', '$tgl_1', '$jam_1', '$tgl_2', '$jam_2', '$catatan')";
              
    mysqli_query($koneksi, $query);
    header("Location: kelola_pengumuman.php");
    exit;
}

// 2. FUNGSI CRUD: UPDATE (EDIT)
if (isset($_POST['update'])) {
    $id      = intval($_POST['id_pengumuman']);
    $judul   = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $tgl_1   = mysqli_real_escape_string($koneksi, $_POST['tgl_1']);
    $jam_1   = mysqli_real_escape_string($koneksi, $_POST['jam_1']);
    $tgl_2   = mysqli_real_escape_string($koneksi, $_POST['tgl_2']);
    $jam_2   = mysqli_real_escape_string($koneksi, $_POST['jam_2']);
    $catatan = mysqli_real_escape_string($koneksi, $_POST['catatan']);
    
    $query = "UPDATE pengumuman SET 
                judul_pengumuman='$judul', tgl_pertemuan_1='$tgl_1', jam_pertemuan_1='$jam_1', 
                tgl_pertemuan_2='$tgl_2', jam_pertemuan_2='$jam_2', catatan='$catatan' 
              WHERE id_pengumuman='$id'";
              
    mysqli_query($koneksi, $query);
    header("Location: kelola_pengumuman.php");
    exit;
}

// 3. FUNGSI CRUD: HAPUS
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM pengumuman WHERE id_pengumuman='$id'");
    header("Location: kelola_pengumuman.php");
    exit;
}

// 4. MENGAMBIL DATA UNTUK FORM EDIT JIKA TOMBOL EDIT DIKLIK
$is_edit = false;
$edit_data = [];
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $result = mysqli_query($koneksi, "SELECT * FROM pengumuman WHERE id_pengumuman='$id'");
    if (mysqli_num_rows($result) > 0) {
        $is_edit = true;
        $edit_data = mysqli_fetch_assoc($result);
    }
}

// LOGIKA DEFAULT AUTO-FILL TANGGAL
$hari_ini = date('w'); 
$default_jumat = ($hari_ini == 5) ? date('Y-m-d') : date('Y-m-d', strtotime('next friday'));
$default_sabtu = ($hari_ini == 6) ? date('Y-m-d') : date('Y-m-d', strtotime('next saturday'));

// Set Value untuk Form (Jika Edit, gunakan data database. Jika tidak, gunakan default)
$val_judul   = $is_edit ? $edit_data['judul_pengumuman'] : "Jadwal Latihan PMR Minggu Ini";
$val_tgl_1   = $is_edit ? $edit_data['tgl_pertemuan_1'] : $default_jumat;
$val_jam_1   = $is_edit ? date('H:i', strtotime($edit_data['jam_pertemuan_1'])) : "15:00";
$val_tgl_2   = $is_edit ? $edit_data['tgl_pertemuan_2'] : $default_sabtu;
$val_jam_2   = $is_edit ? date('H:i', strtotime($edit_data['jam_pertemuan_2'])) : "15:00";
$val_catatan = $is_edit ? $edit_data['catatan'] : "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jadwal - PMR</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        textarea::-webkit-scrollbar { width: 8px; }
        textarea::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 8px; }
        textarea::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 8px; }
        textarea::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">

    <header class="bg-white border-b border-gray-200 px-6 py-3 flex justify-between items-center sticky top-0 z-20 shadow-sm">
        <div class="flex items-center gap-4">
            <div class="bg-red-600 text-white w-10 h-10 rounded-xl flex items-center justify-center text-xl shadow-sm">
                <i class="fa-solid fa-plus"></i>
            </div>
            <div>
                <h1 class="text-gray-900 font-bold text-lg leading-tight">Kelola Jadwal & Pengumuman</h1>
                <p class="text-gray-500 text-xs font-medium">PMR SMPN 11 Kota Jambi</p>
            </div>
        </div>
        
        <div class="flex items-center gap-6">
            <a href="index.php" class="text-gray-500 hover:text-gray-900 font-medium text-sm transition-colors hidden sm:flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            <div class="h-8 w-px bg-gray-200 hidden sm:block"></div>
            <div class="text-right hidden md:block">
                <p class="text-gray-900 font-bold text-sm leading-tight"><?= $_SESSION['nama'] ?? 'Pembina PMR'; ?></p>
                <p class="text-gray-500 text-xs font-medium">Pembina</p>
            </div>
            <a href="../logout.php" onclick="return confirm('Yakin ingin keluar?')" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors flex items-center gap-2">
                <i class="fa-solid fa-right-from-bracket"></i> Keluar
            </a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto p-6 space-y-6 pt-8">
        
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- Card Form Tambah / Edit -->
            <div class="lg:col-span-5 bg-white p-6 rounded-2xl shadow-sm border <?= $is_edit ? 'border-blue-300 ring-4 ring-blue-50' : 'border-gray-100' ?>">
                <h3 class="text-lg font-bold text-gray-800 mb-5 flex items-center gap-2 border-b border-gray-100 pb-3">
                    <?php if($is_edit): ?>
                        <i class="fa-solid fa-pen-to-square text-blue-500"></i> Edit Jadwal Latihan
                    <?php else: ?>
                        <i class="fa-solid fa-calendar-days text-orange-500"></i> Buat Jadwal Latihan
                    <?php endif; ?>
                </h3>
                
                <form method="POST" class="space-y-5">
                    <?php if($is_edit): ?>
                        <input type="hidden" name="id_pengumuman" value="<?= $edit_data['id_pengumuman'] ?>">
                    <?php endif; ?>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Judul Pengumuman</label>
                        <input type="text" name="judul" value="<?= htmlspecialchars($val_judul) ?>" 
                               class="w-full p-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition-all text-sm font-medium text-gray-900" required>
                    </div>

                    <div class="bg-blue-50/50 p-4 rounded-xl border border-blue-100">
                        <span class="text-xs font-bold text-blue-600 uppercase tracking-wider mb-3 block"><i class="fa-solid fa-1"></i> Jadwal Hari Jumat</span>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal</label>
                                <input type="date" name="tgl_1" value="<?= $val_tgl_1 ?>" class="w-full p-2.5 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none text-sm" required>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Jam (WIB)</label>
                                <input type="time" name="jam_1" value="<?= $val_jam_1 ?>" class="w-full p-2.5 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none text-sm" required>
                            </div>
                        </div>
                    </div>

                    <div class="bg-emerald-50/50 p-4 rounded-xl border border-emerald-100">
                        <span class="text-xs font-bold text-emerald-600 uppercase tracking-wider mb-3 block"><i class="fa-solid fa-2"></i> Jadwal Hari Sabtu</span>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal</label>
                                <input type="date" name="tgl_2" value="<?= $val_tgl_2 ?>" class="w-full p-2.5 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none text-sm" required>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Jam (WIB)</label>
                                <input type="time" name="jam_2" value="<?= $val_jam_2 ?>" class="w-full p-2.5 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-emerald-500 outline-none text-sm" required>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Catatan (Pakaian, Materi, dll)</label>
                        <textarea name="catatan" placeholder="Contoh: Baju PDH, Bawa P3K..." 
                                  class="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-red-500 outline-none transition-all text-sm resize-y" rows="2"><?= htmlspecialchars($val_catatan) ?></textarea>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <?php if($is_edit): ?>
                            <button type="submit" name="update" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-xl font-bold transition-colors shadow-sm">
                                <i class="fa-solid fa-check"></i> Simpan
                            </button>
                            <a href="kelola_pengumuman.php" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 text-center px-4 py-3 rounded-xl font-bold transition-colors shadow-sm">
                                Batal
                            </a>
                        <?php else: ?>
                            <button type="submit" name="tambah" class="w-full bg-red-600 hover:bg-red-700 text-white px-4 py-3 rounded-xl font-bold transition-colors shadow-sm">
                                <i class="fa-solid fa-paper-plane mr-1"></i> Publikasikan Jadwal
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Card Tabel Riwayat -->
            <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-white flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                        <i class="fa-solid fa-list-ul text-red-500"></i> Riwayat Jadwal Bulan Ini
                    </h3>
                    <span class="bg-red-50 text-red-600 text-xs font-bold px-3 py-1 rounded-full border border-red-100">Otomatis Reset per Bulan</span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50/80 border-b border-gray-100">
                            <tr>
                                <th class="px-5 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-1/4">Tgl Posting</th>
                                <th class="px-5 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Detail Informasi</th>
                                <th class="px-5 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php 
                            $data = mysqli_query($koneksi, "SELECT * FROM pengumuman ORDER BY tanggal_posting DESC");
                            if(mysqli_num_rows($data) > 0):
                                while($row = mysqli_fetch_assoc($data)): 
                                    $hari_posting = getHariIndo($row['tanggal_posting']);
                                    $tgl_posting = date('d M Y', strtotime($row['tanggal_posting']));
                                    $waktu_posting = date('H:i', strtotime($row['tanggal_posting']));
                            ?>
                            <tr class="hover:bg-gray-50/80 transition-colors group">
                                <td class="px-5 py-5 align-top">
                                    <div class="text-sm font-bold text-gray-800"><?= $tgl_posting ?></div>
                                    <div class="text-xs font-medium text-gray-500 mt-0.5"><?= $hari_posting ?>, <?= $waktu_posting ?> WIB</div>
                                </td>
                                <td class="px-5 py-5 align-top">
                                    <div class="text-sm font-bold text-gray-900 mb-3"><?= htmlspecialchars($row['judul_pengumuman']); ?></div>
                                    
                                    <div class="space-y-2 mb-3">
                                        <?php if(!empty($row['tgl_pertemuan_1']) && $row['tgl_pertemuan_1'] != '0000-00-00'): ?>
                                        <div class="flex items-center gap-2 text-sm bg-blue-50/50 p-2.5 rounded-lg border border-blue-100 text-blue-800">
                                            <i class="fa-regular fa-calendar-check w-4"></i>
                                            <span class="font-semibold text-blue-900"><?= formatTanggalIndo($row['tgl_pertemuan_1']); ?></span> 
                                            <span class="text-gray-400">|</span> 
                                            <i class="fa-regular fa-clock w-4"></i> 
                                            <span class="font-bold"><?= date('H:i', strtotime($row['jam_pertemuan_1'])); ?> WIB</span>
                                        </div>
                                        <?php endif; ?>

                                        <?php if(!empty($row['tgl_pertemuan_2']) && $row['tgl_pertemuan_2'] != '0000-00-00'): ?>
                                        <div class="flex items-center gap-2 text-sm bg-emerald-50/50 p-2.5 rounded-lg border border-emerald-100 text-emerald-800">
                                            <i class="fa-regular fa-calendar-check w-4"></i>
                                            <span class="font-semibold text-emerald-900"><?= formatTanggalIndo($row['tgl_pertemuan_2']); ?></span>
                                            <span class="text-gray-400">|</span> 
                                            <i class="fa-regular fa-clock w-4"></i>
                                            <span class="font-bold"><?= date('H:i', strtotime($row['jam_pertemuan_2'])); ?> WIB</span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if(!empty($row['catatan'])): ?>
                                    <div class="text-sm text-gray-600 bg-gray-50 p-3 rounded-lg border border-gray-100">
                                        <strong class="text-gray-700 block mb-1">Catatan:</strong>
                                        <?= nl2br(htmlspecialchars($row['catatan'])); ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-5 align-top text-right">
                                    <div class="flex justify-end gap-2">
                                        <!-- Tombol Edit -->
                                        <a href="?edit=<?= $row['id_pengumuman']; ?>" 
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-blue-500 bg-blue-50 hover:bg-blue-600 hover:text-white transition-all shadow-sm" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <!-- Tombol Hapus -->
                                        <a href="?hapus=<?= $row['id_pengumuman']; ?>" 
                                           onclick="return confirm('Yakin ingin menghapus jadwal ini?')" 
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-red-500 bg-red-50 hover:bg-red-600 hover:text-white transition-all shadow-sm" title="Hapus">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                endwhile; 
                            else:
                            ?>
                            <tr>
                                <td colspan="3" class="px-6 py-16 text-center text-gray-500">
                                    <div class="text-5xl mb-4 text-gray-300"><i class="fa-solid fa-calendar-check"></i></div>
                                    <p class="text-base font-semibold text-gray-700">Belum ada jadwal di bulan ini</p>
                                    <p class="text-sm mt-1">Jadwal bulan lalu telah dihapus otomatis oleh sistem.</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</body>
</html>