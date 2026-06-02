<?php
session_start();
require_once '../config/koneksi.php';

/** @var mysqli $koneksi */

// 1. Proteksi akses
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Pelatih') { 
    header("Location: ../login.php"); 
    exit; 
}

// 2. Validasi ID dari URL (Pencegahan Error Undefined Index)
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('Pilih materi yang ingin diedit terlebih dahulu!'); window.location='kelola_materi.php';</script>";
    exit;
}

// 3. Ambil data materi berdasarkan ID
$id = intval($_GET['id']);
$query = mysqli_query($koneksi, "SELECT * FROM materi WHERE id_materi = '$id'");
$data = mysqli_fetch_assoc($query);

// 4. Validasi apakah data ada di database
if (!$data) { 
    echo "<script>alert('Data materi tidak ditemukan!'); window.location='kelola_materi.php';</script>"; 
    exit; 
}

// 5. Proses Update jika tombol ditekan
if (isset($_POST['update_materi'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $file_lama = $data['file_materi'];
    $nama_file = $file_lama; // Default tetap file lama

    // Logika Ganti File
    if (!empty($_FILES['file_materi']['name'])) {
        $file_name = time() . '_' . str_replace(" ", "_", $_FILES['file_materi']['name']);
        $target_dir = '../uploads/materi/';
        
        // Pindahkan file baru
        if (move_uploaded_file($_FILES['file_materi']['tmp_name'], $target_dir . $file_name)) {
            $nama_file = $file_name;
            // Hapus file lama jika ada
            if ($file_lama != "" && file_exists($target_dir . $file_lama)) {
                unlink($target_dir . $file_lama);
            }
        }
    }

    // Update ke Database
    $update = mysqli_query($koneksi, "UPDATE materi SET judul_materi='$judul', deskripsi='$deskripsi', file_materi='$nama_file' WHERE id_materi='$id'");
    
    if ($update) {
        // Catat aktivitas (Opsional)
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, judul_item, keterangan_aksi) VALUES ('".$_SESSION['id_user']."', '$judul', 'Memperbarui Materi')");
        echo "<script>alert('Materi berhasil diperbarui!'); window.location='kelola_materi.php';</script>";
    } else {
        echo "<script>alert('Gagal update: " . mysqli_error($koneksi) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Materi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-10">
    <div class="max-w-lg mx-auto bg-white p-8 rounded-xl shadow-md">
        <h2 class="text-xl font-bold mb-5">Edit Materi: <?= htmlspecialchars($data['judul_materi']) ?></h2>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-4">
                <label class="block font-bold mb-1">Judul Materi</label>
                <input type="text" name="judul" value="<?= htmlspecialchars($data['judul_materi']) ?>" class="w-full border p-2 rounded" required>
            </div>
            
            <div class="mb-4">
                <label class="block font-bold mb-1">Deskripsi</label>
                <textarea name="deskripsi" class="w-full border p-2 rounded" rows="4" required><?= htmlspecialchars($data['deskripsi']) ?></textarea>
            </div>
            
            <div class="mb-4">
                <label class="block font-bold mb-1">Ganti File (Kosongkan jika tidak ingin mengubah)</label>
                <?php if(!empty($data['file_materi'])): ?>
                    <p class="text-xs text-blue-600 mb-2">File saat ini: <?= $data['file_materi'] ?></p>
                <?php endif; ?>
                <input type="file" name="file_materi" class="w-full">
            </div>
            
            <div class="flex gap-2">
                <button type="submit" name="update_materi" class="bg-blue-600 text-white px-4 py-2 rounded font-bold hover:bg-blue-700">Simpan Perubahan</button>
                <a href="kelola_materi.php" class="bg-gray-200 px-4 py-2 rounded font-bold text-gray-700 hover:bg-gray-300">Batal</a>
            </div>
        </form>
    </div>
</body>
</html>