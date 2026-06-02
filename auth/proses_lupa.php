<?php
// Koneksi database
$conn = mysqli_connect("localhost", "root", "", "pmr_web");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];

    // 1. Cek apakah email ada
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // 2. Buat token unik
        $token = bin2hex(random_bytes(32));
        
        // 3. Simpan ke tabel password_resets
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token) VALUES (?, ?)");
        $stmt->bind_param("ss", $email, $token);
        $stmt->execute();

        // 4. Kirim email (Contoh link)
        $link = "http://localhost/pmr_web/reset_password.php?token=" . $token;
        echo "Link reset Anda: <a href='$link'>$link</a>"; 
        // Catatan: Gunakan PHPMailer untuk pengiriman email sungguhan
    } else {
        echo "Email tidak ditemukan.";
    }
}
?>