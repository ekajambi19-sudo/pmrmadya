<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Pelatih') {
    header("Location: ../login.php");
    exit;
}

// Mengambil seluruh data siswa beserta nilainya
$query_rekap = mysqli_query($koneksi, "SELECT u.nama_lengkap, u.username, n.id_quiz, n.skor, n.waktu_kerja 
                                        FROM users u 
                                        JOIN nilai_siswa n ON u.id_user = n.id_user 
                                        ORDER BY n.waktu_kerja DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Nilai Siswa</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Nunito', sans-serif; background: #f5f7fa; padding: 40px; }
        .card { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); max-width: 1000px; margin: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f8fafc; padding: 15px; text-align: left; }
        td { padding: 15px; border-top: 1px solid #f1f5f9; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="font-weight: 800;">Data Rekap Nilai Siswa</h2>
        <table>
            <thead>
                <tr>
                    <th>Nama Siswa</th>
                    <th>Quiz</th>
                    <th>Skor</th>
                    <th>Waktu Kerja</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($query_rekap)): ?>
                <tr>
                    <td><?= htmlspecialchars($row['nama_lengkap'] ?? $row['username']) ?></td>
                    <td>Kuis Ke-<?= $row['id_quiz'] ?></td>
                    <td><strong><?= $row['skor'] ?></strong></td>
                    <td><?= $row['waktu_kerja'] ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>