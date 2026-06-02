<?php
$conn = mysqli_connect("localhost", "root", "", "pmr_web");
$token = $_POST['token'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);

// 1. Ambil email berdasarkan token
$stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if ($row) {
    $email = $row['email'];
    
    // 2. Update password di tabel users
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $password, $email);
    $stmt->execute();

    // 3. Hapus token agar tidak bisa dipakai lagi
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();

    echo "Password berhasil diubah!";
}
?>