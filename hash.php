
<?php

$password = "admin123";

// Membuat hash password
$hash = password_hash($password, PASSWORD_DEFAULT);

// Menampilkan hasil hash
echo "<h2>Hash Password Admin</h2>";
echo "<p>Password: " . htmlspecialchars($password) . "</p>";
echo "<p>Hasil Hash:</p>";
echo "<textarea rows='4' cols='70' readonly>"
    . htmlspecialchars($hash) .
    "</textarea>";

?>
