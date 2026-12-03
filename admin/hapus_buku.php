<?php

session_start();

require_once __DIR__ . "/../confing/database.php";

// Cek login
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil ID
$id = $_GET["id"] ?? "";

if (!is_numeric($id)) {
    header("Location: books.php");
    exit;
}

try {

    // Cek apakah data ada
    $cek = $pdo->prepare("
        SELECT id
        FROM books
        WHERE id = ?
    ");

    $cek->execute([$id]);

    if (!$cek->fetch()) {

        header("Location: books.php?error=notfound");
        exit;

    }

    // Hapus data
    $stmt = $pdo->prepare("
        DELETE FROM books
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    // Kembali ke halaman buku
    header("Location: books.php?success=hapus");
    exit;

} catch (PDOException $e) {

    header("Location: books.php?error=hapus");
    exit;

}