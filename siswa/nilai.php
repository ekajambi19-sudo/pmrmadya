<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'Siswa') {
    header("Location: ../login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
// Ambil riwayat nilai dari database
$query_nilai = mysqli_query($koneksi, "SELECT n.*, n.waktu_kerja as tgl_kuis FROM nilai_siswa n WHERE n.id_user = '$id_user' ORDER BY n.id_nilai DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Nilai Saya</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-bg: #f8fafc;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }

        body { 
            font-family: 'Nunito', sans-serif; 
            background: var(--primary-bg); 
            padding: 40px 20px; 
            margin: 0;
            color: var(--text-main);
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .card { 
            background: var(--card-bg); 
            padding: 35px; 
            border-radius: 24px; 
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.04); 
        }

        /* Header & Button Layout */
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--primary-bg);
        }

        .card-title {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--primary-bg);
            color: var(--text-muted);
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            background: #e2e8f0;
            color: var(--text-main);
            transform: translateX(-4px);
        }

        /* Table Styling */
        table { 
            width: 100%; 
            border-collapse: separate; 
            border-spacing: 0; 
        }

        th { 
            background: var(--primary-bg); 
            padding: 16px 20px; 
            text-align: left; 
            color: var(--text-muted); 
            font-size: 13px; 
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
        }

        th:first-child { border-top-left-radius: 12px; border-bottom-left-radius: 12px; }
        th:last-child { border-top-right-radius: 12px; border-bottom-right-radius: 12px; text-align: center;}

        td { 
            padding: 18px 20px; 
            border-bottom: 1px solid var(--border-color); 
            font-weight: 600; 
            font-size: 15px;
        }

        td:last-child { text-align: center; }

        tbody tr { transition: background 0.2s ease; }
        tbody tr:hover { background: #f8fafc; }
        tbody tr:last-child td { border-bottom: none; }

        /* Badges */
        .score-badge { 
            padding: 6px 16px; 
            border-radius: 20px; 
            font-weight: 800; 
            font-size: 14px;
            display: inline-block;
            min-width: 40px;
        }
        .bg-high { background: #dcfce7; color: #166534; }
        .bg-low { background: #fee2e2; color: #991b1b; }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 600px) {
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .card { padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fa-solid fa-trophy" style="color: #f59e0b;"></i> 
                    Rekap Nilai Kuis
                </h2>
              <a href="dashboard_siswa.php" class="btn-back">
    <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Tugas Kuis</th>
                        <th>Tanggal Pengerjaan</th>
                        <th>Skor Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($query_nilai) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($query_nilai)): ?>
                        <tr>
                            <td>Kuis Ke-<?= htmlspecialchars($row['id_quiz']) ?></td>
                            <td><?= date('d M Y • H:i', strtotime($row['tgl_kuis'])) ?></td>
                            <td>
                                <span class="score-badge <?= $row['skor'] >= 75 ? 'bg-high' : 'bg-low' ?>">
                                    <?= htmlspecialchars($row['skor']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3">
                                <div class="empty-state">
                                    <i class="fa-solid fa-folder-open" style="font-size: 24px; margin-bottom: 10px; color: #cbd5e1;"></i><br>
                                    Belum ada data nilai kuis.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>    