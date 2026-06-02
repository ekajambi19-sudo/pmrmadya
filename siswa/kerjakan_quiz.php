<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['status_login']) || $_SESSION['role'] !== 'Siswa') {
    header("Location: ../login.php");
    exit;
}

$id_user = isset($_SESSION['id_user']) ? intval($_SESSION['id_user']) : 0;
if ($id_user <= 0) {
    header("Location: ../login.php");
    exit;
}

// 1. Validasi URL
if (!isset($_GET['id_materi'], $_GET['level']) || !is_numeric($_GET['id_materi']) || !is_numeric($_GET['level'])) {
    die("Akses tidak valid. <a href='quiz.php'>Kembali</a>");
}

$id_materi = intval($_GET['id_materi']);
$level     = intval($_GET['level']);

// 2. Ambil data soal
$query_soal = mysqli_query($koneksi, "SELECT * FROM soal WHERE id_materi = '$id_materi' AND tingkat_level = '$level'");

if (!$query_soal) {
    die("Database Error: " . mysqli_error($koneksi));
}

$jumlah_soal = mysqli_num_rows($query_soal);

if ($jumlah_soal == 0) {
    echo "<script>alert('Belum ada soal untuk level ini.'); window.location='quiz.php';</script>";
    exit;
}

$kuis_selesai = false;
$nilai_akhir = 0;
$error_message = '';

// 3. PROSES PENILAIAN
if (isset($_POST['submit_jawaban'])) {
    $jawaban_user = isset($_POST['jawaban']) ? $_POST['jawaban'] : [];
    $skor_benar = 0;
    
    $q_kunci = mysqli_query($koneksi, "SELECT id_soal, jawaban_benar FROM soal WHERE id_materi = '$id_materi' AND tingkat_level = '$level'");
    
    while ($row = mysqli_fetch_assoc($q_kunci)) {
        $id_s = $row['id_soal'];
        $jwb_user = isset($jawaban_user[$id_s]) ? $jawaban_user[$id_s] : '-';
        if ($jwb_user === $row['jawaban_benar']) {
            $skor_benar++;
        }
    }

    $nilai_akhir = round(($skor_benar / $jumlah_soal) * 100);

    // Cek apakah sudah ada nilai sebelumnya untuk kuis ini (menggunakan id_siswa)
$cek_nilai = mysqli_query($koneksi, "SELECT id_nilai FROM nilai_kuis WHERE id_user = '$id_user' AND id_materi = '$id_materi' AND tingkat_level = '$level' LIMIT 1");
    
    if (mysqli_num_rows($cek_nilai) > 0) {
        // Gunakan id_user untuk UPDATE
        $query_save = "UPDATE nilai_kuis SET skor = '$nilai_akhir', waktu_selesai = NOW() 
                       WHERE id_user = '$id_user' AND id_materi = '$id_materi' AND tingkat_level = '$level'";
    } else {
        // Gunakan id_user untuk INSERT
        $query_save = "INSERT INTO nilai_kuis (id_user, id_materi, tingkat_level, skor) 
                       VALUES ('$id_user', '$id_materi', '$level', '$nilai_akhir')";
    }

    if (mysqli_query($koneksi, $query_save)) {
        header("Location: kerjakan_quiz.php?id_materi=$id_materi&level=$level&done=1&skor=$nilai_akhir");
        exit;
    } else {
        $error_message = "Error menyimpan nilai: " . mysqli_error($koneksi);
    }
}

if (isset($_GET['done']) && isset($_GET['skor']) && is_numeric($_GET['skor'])) {
    $kuis_selesai = true;
    $nilai_akhir = intval($_GET['skor']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuis PMR</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen p-6">
    <div class="max-w-3xl mx-auto">
        <?php if (!empty($error_message)): ?>
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5 text-red-700">
                <?= htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($kuis_selesai): ?>
            <div class="bg-white p-10 rounded-3xl shadow-lg text-center">
                <h2 class="text-3xl font-bold mb-4">Kuis Selesai!</h2>
                <div class="text-6xl font-black text-blue-600 mb-4"><?= $nilai_akhir; ?></div>
                <p class="text-gray-600 mb-6">Skor Akhir Anda</p>
                <a href="quiz.php" class="bg-blue-600 text-white px-8 py-3 rounded-xl font-bold hover:bg-blue-700">Kembali ke Daftar Kuis</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <?php 
                $no = 1;
                mysqli_data_seek($query_soal, 0); 
                // Cari bagian ini di kerjakan_quiz.php (sekitar baris 100-an):
while ($soal = mysqli_fetch_assoc($query_soal)): 
    $id_s = $soal['id_soal'];
?>
<div class="bg-white p-6 rounded-2xl shadow-sm mb-6 border border-gray-100">
    <p class="font-bold text-gray-800 mb-4"><?= $no++. ". " . htmlspecialchars($soal['pertanyaan'] ?? 'Pertanyaan tidak ada'); ?></p>
    <div class="space-y-2">
        <?php 
        // Array mapping untuk memastikan kita memanggil nama kolom yang benar
        $pilihan = [
            'A' => $soal['opsi_a'] ?? $soal['opsiA'] ?? '', 
            'B' => $soal['opsi_b'] ?? $soal['opsiB'] ?? '', 
            'C' => $soal['opsi_c'] ?? $soal['opsiC'] ?? '', 
            'D' => $soal['opsi_d'] ?? $soal['opsiD'] ?? ''
        ];
        
        foreach($pilihan as $label => $isi): 
        ?>
            <label class="block p-4 border rounded-xl cursor-pointer hover:bg-blue-50 transition-colors">
                <input type="radio" name="jawaban[<?= $id_s; ?>]" value="<?= $label; ?>" required class="mr-2">
                <?= htmlspecialchars($isi); ?>
            </label>
        <?php endforeach; ?>
    </div>
</div>
<?php endwhile; ?>
                <button type="submit" name="submit_jawaban" class="w-full bg-green-600 text-white py-4 rounded-xl font-bold text-lg hover:bg-green-700 transition">
                    Kumpulkan Jawaban
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>