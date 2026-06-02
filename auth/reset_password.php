<?php
$token = $_GET['token'];
// Cek apakah token ada di database dan belum expired (misal: dibuat < 1 jam lalu)
$conn = mysqli_connect("localhost", "root", "", "pmr_web");
$stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ? AND created_at >= NOW() - INTERVAL 1 HOUR");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo '<form action="update_password.php" method="POST">
            <input type="hidden" name="token" value="'.$token.'">
            <label>Password Baru:</label>
            <input type="password" name="password" required>
            <button type="submit">Update Password</button>
          </form>';
} else {
    echo "Token tidak valid atau sudah kadaluwarsa.";
}
?>