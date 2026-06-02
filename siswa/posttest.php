<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Proteksi akses untuk Siswa
if (!isset($_SESSION['status_login']) || $_SESSION['role'] !== 'Siswa') {
    header("Location: ../login.php");
    exit;
}

$id_siswa = $_SESSION['id_user'];
$id_materi = isset($_GET['id_materi']) ? intval($_GET['id_materi']) : 0;

// Cek apakah materi ada
$query_materi = mysqli_query($koneksi, "SELECT * FROM materi WHERE id_materi='$id_materi'");
if (mysqli_num_rows($query_materi) == 0) {
    echo "<script>alert('Materi tidak ditemukan!'); window.location='dashboard_siswa.php';</script>";
    exit;
}
$materi = mysqli_fetch_assoc($query_materi);

// Cek apakah siswa sudah pernah mengerjakan post-test ini
$query_cek = mysqli_query($koneksi, "SELECT * FROM nilai_posttest WHERE id_user='$id_siswa' AND id_materi='$id_materi'");
$sudah_mengerjakan = mysqli_num_rows($query_cek) > 0;
$data_nilai = $sudah_mengerjakan ? mysqli_fetch_assoc($query_cek) : null;

// Ambil soal
$query_soal = mysqli_query($koneksi, "SELECT * FROM soal_posttest WHERE id_materi='$id_materi' ORDER BY id_posttest ASC");
$total_soal = mysqli_num_rows($query_soal);

// PROSES PENILAIAN
if (isset($_POST['submit_posttest'])) {
    $benar = 0;
    // Loop setiap jawaban siswa
    if(isset($_POST['jawaban'])) {
        foreach ($_POST['jawaban'] as $id_soal => $jawaban_siswa) {
            $q_kunci = mysqli_query($koneksi, "SELECT jawaban_benar FROM soal_posttest WHERE id_posttest='$id_soal'");
            if($q_kunci && mysqli_num_rows($q_kunci) > 0) {
                $d_kunci = mysqli_fetch_assoc($q_kunci);
                if ($d_kunci['jawaban_benar'] == $jawaban_siswa) {
                    $benar++;
                }
            }
        }
    }
    
    // Hitung persentase skor (0 - 100)
    $skor = ($total_soal > 0) ? round(($benar / $total_soal) * 100) : 0;
    
    // Simpan ke database
    if ($sudah_mengerjakan) {
        mysqli_query($koneksi, "UPDATE nilai_posttest SET skor='$skor', waktu_selesai=NOW() WHERE id_user='$id_siswa' AND id_materi='$id_materi'");
    } else {
        mysqli_query($koneksi, "INSERT INTO nilai_posttest (id_user, id_materi, skor) VALUES ('$id_siswa', '$id_materi', '$skor')");
    }
    
    // Redirect dengan status sukses
    header("Location: posttest.php?id_materi=$id_materi&success=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Post-Test - E-Learning PMR</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body class="text-gray-800 pb-12">

    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="dashboard_siswa.php" class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center text-gray-600 hover:bg-gray-200 transition">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="font-bold text-lg text-gray-800">Post-Test Evaluasi</h1>
                    <p class="text-xs text-gray-500">Materi: <?= htmlspecialchars($materi['judul_materi']); ?></p>
                </div>
            </div>
            <div class="text-right hidden sm:block">
                <div class="text-sm font-bold text-red-600">PMR SMPN 11</div>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-6 mt-8">
        
        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-50 border border-green-200 rounded-2xl p-8 text-center mb-8 shadow-sm">
                <div class="w-20 h-20 bg-green-100 text-green-500 rounded-full flex items-center justify-center text-4xl mx-auto mb-4">
                    <i class="fa-solid fa-check"></i>
                </div>
                <h2 class="text-2xl font-bold text-green-800 mb-2">Post-Test Selesai!</h2>
                <p class="text-green-600 mb-6">Anda telah menyelesaikan evaluasi untuk materi ini.</p>
                <div class="inline-block bg-white px-8 py-4 rounded-xl shadow-sm border border-green-100 mb-6">
                    <p class="text-sm text-gray-500 mb-1">Skor Anda</p>
                    <p class="text-5xl font-black <?= $data_nilai['skor'] >= 70 ? 'text-green-500' : 'text-red-500' ?>">
                        <?= $data_nilai['skor'] ?? 0; ?>
                    </p>
                </div>
                <br>
                <a href="dashboard_siswa.php" class="inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-8 rounded-xl transition">
                    Kembali ke Dashboard
                </a>
            </div>
        <?php endif; ?>

        <?php if ($total_soal > 0 && !isset($_GET['success'])): ?>
            
            <div class="bg-blue-50 border border-blue-100 rounded-2xl p-6 mb-8 flex items-start gap-4 shadow-sm">
                <div class="text-blue-500 text-2xl mt-1"><i class="fa-solid fa-circle-info"></i></div>
                <div>
                    <h3 class="font-bold text-blue-800 mb-1">Petunjuk Pengerjaan</h3>
                    <p class="text-blue-600 text-sm">Baca setiap skenario/pernyataan dengan teliti. Pilih <strong>Benar</strong> jika tindakan atau pernyataan tersebut sesuai dengan prosedur PMR, dan pilih <strong>Salah</strong> jika sebaliknya.</p>
                </div>
            </div>

            <form method="POST" action="">
                <div class="space-y-6 mb-8">
                    <?php 
                    $no = 1;
                    while ($soal = mysqli_fetch_assoc($query_soal)): 
                    ?>
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                        <div class="flex gap-4">
                            <div class="w-10 h-10 shrink-0 bg-red-50 text-red-600 font-bold rounded-xl flex items-center justify-center text-lg">
                                <?= $no++; ?>
                            </div>
                            <div class="flex-1">
                                <p class="text-gray-800 font-medium leading-relaxed mb-6 text-lg">
                                    <?= nl2br(htmlspecialchars($soal['pertanyaan'])); ?>
                                </p>
                                
                                <div class="flex gap-4">
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" name="jawaban[<?= $soal['id_posttest']; ?>]" value="Benar" class="peer hidden" required>
                                        <div class="text-center p-4 rounded-xl border-2 border-gray-200 peer-checked:border-green-500 peer-checked:bg-green-50 peer-checked:text-green-700 hover:bg-gray-50 transition font-bold text-gray-600">
                                            Benar
                                        </div>
                                    </label>
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" name="jawaban[<?= $soal['id_posttest']; ?>]" value="Salah" class="peer hidden" required>
                                        <div class="text-center p-4 rounded-xl border-2 border-gray-200 peer-checked:border-red-500 peer-checked:bg-red-50 peer-checked:text-red-700 hover:bg-gray-50 transition font-bold text-gray-600">
                                            Salah
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>

                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 text-center">
                    <p class="text-gray-500 mb-4 text-sm">Pastikan semua pertanyaan telah dijawab sebelum mengirimkan.</p>
                    <button type="submit" name="submit_posttest" onclick="return confirm('Kirim jawaban sekarang?')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 px-12 rounded-xl transition shadow-md w-full sm:w-auto">
                        <i class="fa-solid fa-paper-plane mr-2"></i> Kirim Jawaban Post-Test
                    </button>
                </div>
            </form>

        <?php elseif ($total_soal == 0): ?>
            <div class="bg-white rounded-2xl p-12 text-center shadow-sm border border-gray-100">
                <div class="text-gray-300 text-6xl mb-4"><i class="fa-solid fa-mug-hot"></i></div>
                <h3 class="text-xl font-bold text-gray-800 mb-2">Belum Ada Post-Test</h3>
                <p class="text-gray-500 mb-6">Pelatih belum menambahkan pertanyaan evaluasi untuk materi ini.</p>
                <a href="dashboard_siswa.php" class="text-blue-600 font-bold hover:underline">Kembali ke Dashboard</a>
            </div>
        <?php endif; ?>

    </main>
</body>
</html>