<div class="sidebar">
    <ul>
        <li><a href="../dashboard.php">Dashboard</a></li>
        <?php if ($_SESSION['role'] == 'Siswa') { ?>
            <li><a href="materi.php">Materi</a></li>
        <?php } ?>
        <li><a href="../logout.php">Logout</a></li>
    </ul>
</div>