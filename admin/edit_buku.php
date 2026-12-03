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

// Ambil data buku
$stmt = $pdo->prepare("
    SELECT *
    FROM books
    WHERE id = ?
");

$stmt->execute([$id]);

$book = $stmt->fetch();

if (!$book) {
    header("Location: books.php");
    exit;
}

$error = "";

// Folder upload
$uploadDir = __DIR__ . "/../uploads/books/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Proses update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $kode_buku = trim($_POST["kode_buku"] ?? "");
    $judul = trim($_POST["judul"] ?? "");
    $penulis = trim($_POST["penulis"] ?? "");
    $kategori = trim($_POST["kategori"] ?? "");
    $tahun_terbit = trim($_POST["tahun_terbit"] ?? "");
    $penerbit = trim($_POST["penerbit"] ?? "");

    if (
        $kode_buku === "" ||
        $judul === "" ||
        $penulis === "" ||
        $kategori === "" ||
        $tahun_terbit === "" ||
        $penerbit === ""
    ) {

        $error = "Semua data wajib diisi.";

    } else {

        try {

            // Cek kode buku milik buku lain
            $cek = $pdo->prepare("
                SELECT id
                FROM books
                WHERE kode_buku = ?
                AND id != ?
            ");

            $cek->execute([
                $kode_buku,
                $id
            ]);

            if ($cek->fetch()) {

                $error = "Kode buku sudah digunakan oleh buku lain.";

            } else {

                /*
                |--------------------------------------------------------------------------
                | UPLOAD GAMBAR
                |--------------------------------------------------------------------------
                */

                $namaGambar = $book["gambar"] ?? "";

                if (
                    isset($_FILES["gambar"]) &&
                    $_FILES["gambar"]["error"] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES["gambar"]["error"] !== UPLOAD_ERR_OK) {

                        $error = "Gagal mengupload gambar.";

                    } else {

                        $fileName = $_FILES["gambar"]["name"];
                        $fileTmp = $_FILES["gambar"]["tmp_name"];
                        $fileSize = $_FILES["gambar"]["size"];

                        $extension = strtolower(
                            pathinfo($fileName, PATHINFO_EXTENSION)
                        );

                        $allowedExtensions = [
                            "jpg",
                            "jpeg",
                            "png",
                            "webp"
                        ];

                        if (!in_array($extension, $allowedExtensions)) {

                            $error = "Format gambar harus JPG, JPEG, PNG, atau WEBP.";

                        } elseif ($fileSize > 5 * 1024 * 1024) {

                            $error = "Ukuran gambar maksimal 5 MB.";

                        } else {

                            // Nama file baru
                            $namaGambar =
                                "buku_" .
                                time() .
                                "_" .
                                bin2hex(random_bytes(5)) .
                                "." .
                                $extension;

                            $targetFile = $uploadDir . $namaGambar;

                            if (!move_uploaded_file($fileTmp, $targetFile)) {

                                $error = "Gagal menyimpan gambar.";

                            } else {

                                // Hapus gambar lama
                                if (!empty($book["gambar"])) {

                                    $gambarLama = $uploadDir . $book["gambar"];

                                    if (
                                        file_exists($gambarLama) &&
                                        is_file($gambarLama)
                                    ) {
                                        unlink($gambarLama);
                                    }
                                }
                            }
                        }
                    }
                }

                // Jika tidak ada error upload
                if ($error === "") {

                    // Update data
                    $stmt = $pdo->prepare("
                        UPDATE books
                        SET
                            kode_buku = ?,
                            judul = ?,
                            penulis = ?,
                            kategori = ?,
                            tahun_terbit = ?,
                            penerbit = ?,
                            gambar = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $kode_buku,
                        $judul,
                        $penulis,
                        $kategori,
                        $tahun_terbit,
                        $penerbit,
                        $namaGambar,
                        $id
                    ]);

                    header("Location: books.php?success=edit");
                    exit;
                }
            }

        } catch (PDOException $e) {

            $error = "Gagal mengubah data: " . $e->getMessage();

        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Edit Buku - Perpustakaan</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            width: 900px;
            max-width: calc(100% - 30px);
            margin: 40px auto;
        }

        .header {
            margin-bottom: 20px;
        }

        .header h1 {
            font-size: 25px;
            color: #0f172a;
        }

        .header p {
            margin-top: 5px;
            color: #64748b;
            font-size: 14px;
        }

        .card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 8px 25px rgba(15, 23, 42, .06);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .full {
            grid-column: 1 / -1;
        }

        label {
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }

        input {
            height: 48px;
            padding: 0 14px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
            background: white;
            color: #1e293b;
        }

        input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, .10);
        }

        /* INPUT FILE */

        input[type="file"] {
            height: auto;
            padding: 12px;
            cursor: pointer;
        }

        .current-image {
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .current-image img {
            width: 80px;
            height: 105px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .no-image {
            width: 80px;
            height: 105px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            background: #f1f5f9;
            color: #64748b;
            border-radius: 8px;
            font-size: 11px;
        }

        .image-info {
            color: #64748b;
            font-size: 12px;
        }

        .error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 12px 15px;
            border-radius: 9px;
            margin-bottom: 20px;
        }

        .buttons {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 25px;
        }

        .btn {
            border: none;
            padding: 11px 18px;
            border-radius: 9px;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }

        .btn-back {
            background: #e2e8f0;
            color: #334155;
        }

        .btn-save {
            background: #2563eb;
            color: white;
        }

        .btn:hover {
            opacity: .9;
        }

        /* DARK MODE */

        body.dark-mode {
            background: #0f172a;
            color: #e2e8f0;
        }

        body.dark-mode .header h1 {
            color: #f8fafc;
        }

        body.dark-mode .header p {
            color: #94a3b8;
        }

        body.dark-mode .card {
            background: #1e293b;
            border-color: #334155;
        }

        body.dark-mode label {
            color: #e2e8f0;
        }

        body.dark-mode input {
            background: #0f172a;
            color: #f8fafc;
            border-color: #334155;
        }

        body.dark-mode input:focus {
            border-color: #6366f1;
        }

        body.dark-mode .current-image img {
            border-color: #475569;
        }

        body.dark-mode .no-image {
            background: #0f172a;
            color: #94a3b8;
        }

        body.dark-mode .image-info {
            color: #94a3b8;
        }

        body.dark-mode .btn-back {
            background: #334155;
            color: #f8fafc;
        }

        @media(max-width:700px) {

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full {
                grid-column: auto;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="header">

        <h1>✏️ Edit Buku</h1>

        <p>
            Ubah informasi data buku.
        </p>

    </div>


    <div class="card">

        <?php if ($error !== ""): ?>

            <div class="error">
                ⚠️ <?= htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>


        <form
            method="POST"
            enctype="multipart/form-data"
        >

            <div class="form-grid">


                <div class="form-group">

                    <label>
                        Kode Buku
                    </label>

                    <input
                        type="text"
                        name="kode_buku"
                        value="<?= htmlspecialchars($book["kode_buku"]); ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Tahun Terbit
                    </label>

                    <input
                        type="number"
                        name="tahun_terbit"
                        value="<?= htmlspecialchars($book["tahun_terbit"]); ?>"
                        min="1000"
                        max="9999"
                        required
                    >

                </div>


                <div class="form-group full">

                    <label>
                        Judul Buku
                    </label>

                    <input
                        type="text"
                        name="judul"
                        value="<?= htmlspecialchars($book["judul"]); ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Penulis
                    </label>

                    <input
                        type="text"
                        name="penulis"
                        value="<?= htmlspecialchars($book["penulis"]); ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Kategori
                    </label>

                    <input
                        type="text"
                        name="kategori"
                        value="<?= htmlspecialchars($book["kategori"]); ?>"
                        required
                    >

                </div>


                <div class="form-group full">

                    <label>
                        Penerbit
                    </label>

                    <input
                        type="text"
                        name="penerbit"
                        value="<?= htmlspecialchars($book["penerbit"]); ?>"
                        required
                    >

                </div>


                <!-- PILIH FILE GAMBAR -->

                <div class="form-group full">

                    <label>
                        📷 Gambar Sampul Buku
                    </label>

                    <input
                        type="file"
                        name="gambar"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <div class="current-image">

                        <?php if (!empty($book["gambar"])): ?>

                            <img
                                src="../uploads/books/<?= htmlspecialchars($book["gambar"]); ?>"
                                alt="Sampul Buku"
                            >

                            <div class="image-info">
                                Gambar saat ini.<br>
                                Pilih file baru jika ingin menggantinya.
                            </div>

                        <?php else: ?>

                            <div class="no-image">
                                Tidak ada<br>
                                gambar
                            </div>

                            <div class="image-info">
                                Belum ada gambar sampul.<br>
                                Pilih file untuk menambahkan.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>


            </div>


            <div class="buttons">

                <a
                    href="books.php"
                    class="btn btn-back"
                >
                    ← Kembali
                </a>

                <button
                    type="submit"
                    class="btn btn-save"
                >
                    💾 Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>

</body>

</html>