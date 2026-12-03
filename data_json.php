<?php

// Header response sebagai JSON
header("Content-Type: application/json; charset=UTF-8");

// Koneksi database
require_once __DIR__ . "/confing/database.php";

try {

    // Ambil data dari tabel books
    $stmt = $pdo->query("
        SELECT
            id,
            kode_buku,
            judul,
            penulis,
            kategori,
            tahun_terbit,
            penerbit
        FROM books
        ORDER BY id ASC
    ");

    // Ambil semua data
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ubah data menjadi JSON
    echo json_encode(
        $books,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

} catch (PDOException $e) {

    // Jika terjadi error database
    http_response_code(500);

    echo json_encode([
        "status" => false,
        "message" => "Gagal mengambil data dari database"
    ]);
}

exit;
?>