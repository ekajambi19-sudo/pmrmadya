<?php
session_start();
require_once '../config/koneksi.php';

// 1. Proteksi akses
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Pelatih') { 
    header("Location: ../login.php"); 
    exit; 
}

// 2. Proteksi ID paling ketat (Mencegah error Undefined Index)
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    echo "<script>alert('ID Soal tidak valid!'); window.location='kelola_soal.php';</script>";
    exit;
}

// 3. Ambil data soal
$query = mysqli_query($koneksi, "SELECT * FROM soal WHERE id_soal = '$id'");
$data = mysqli_fetch_assoc($query);

// 4. Jika data tidak ada di database
if (!$data) { 
    echo "<script>alert('Soal tidak ditemukan!'); window.location='kelola_soal.php';</script>"; 
    exit; 
}

// 5. Proses Update
if (isset($_POST['update_soal'])) {
    $pertanyaan = mysqli_real_escape_string($koneksi, $_POST['pertanyaan']);
    $a = mysqli_real_escape_string($koneksi, $_POST['opsi_a']);
    $b = mysqli_real_escape_string($koneksi, $_POST['opsi_b']);
    $c = mysqli_real_escape_string($koneksi, $_POST['opsi_c']);
    $d = mysqli_real_escape_string($koneksi, $_POST['opsi_d']);
    $kunci = $_POST['jawaban_benar'];

    $update = mysqli_query($koneksi, "UPDATE soal SET pertanyaan='$pertanyaan', opsi_a='$a', opsi_b='$b', opsi_c='$c', opsi_d='$d', jawaban_benar='$kunci' WHERE id_soal='$id'");
    
    if ($update) {
        echo "<script>alert('Soal berhasil diperbarui!'); window.location='kelola_soal.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal update database.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Soal</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-10">
    <div class="max-w-2xl mx-auto bg-white p-8 rounded-xl shadow-md border border-gray-200">
        <h2 class="text-xl font-bold mb-5 text-gray-800">Edit Soal</h2>
        <form method="POST">
            <div class="mb-4">
                <label class="block font-bold text-gray-700 mb-1">Pertanyaan</label>
                <textarea name="pertanyaan" class="w-full border p-2 rounded" rows="4" required><?= htmlspecialchars($data['pertanyaan'] ?? ''); ?></textarea>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Opsi A</label>
                    <input type="text" name="opsi_a" value="<?= htmlspecialchars($data['opsi_a'] ?? ''); ?>" class="w-full border p-2 rounded" required>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Opsi B</label>
                    <input type="text" name="opsi_b" value="<?= htmlspecialchars($data['opsi_b'] ?? ''); ?>" class="w-full border p-2 rounded" required>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Opsi C</label>
                    <input type="text" name="opsi_c" value="<?= htmlspecialchars($data['opsi_c'] ?? ''); ?>" class="w-full border p-2 rounded" required>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Opsi D</label>
                    <input type="text" name="opsi_d" value="<?= htmlspecialchars($data['opsi_d'] ?? ''); ?>" class="w-full border p-2 rounded" required>
                </div>
            </div>
            
            <div class="mb-6">
                <label class="block font-bold text-gray-700 mb-1">Kunci Jawaban</label>
                <select name="jawaban_benar" class="w-full border p-2 rounded" required>
                    <?php 
                    $kunci = $data['jawaban_benar'] ?? '';
                    foreach(['A','B','C','D'] as $opt) {
                        echo "<option value='$opt' " . ($kunci == $opt ? 'selected' : '') . ">Opsi $opt</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div class="flex gap-4">
                <button type="submit" name="update_soal" class="flex-1 bg-blue-600 text-white font-bold py-3 rounded-xl hover:bg-blue-700 transition">Simpan Perubahan</button>
                <a href="kelola_soal.php" class="px-6 py-3 bg-gray-200 text-gray-700 font-bold rounded-xl hover:bg-gray-300 transition">Batal</a>
            </div>
        </form>
    </div>
</body>
</html>