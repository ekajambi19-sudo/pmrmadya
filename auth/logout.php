<?php
session_start();
session_unset();
session_destroy();

// Langsung arahkan kembali ke halaman login tanpa jeda atau pop-up
header("Location: login.php");
exit;
?>