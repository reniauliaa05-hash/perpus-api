<?php

session_start();

require_once __DIR__ . "/../confing/database.php";

// Cek login
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$error = "";
$success = "";

// Folder upload gambar
$uploadDir = __DIR__ . "/../uploads/books/";
$uploadUrl = "../uploads/books/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Proses tambah data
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

            // Cek kode buku
            $cek = $pdo->prepare("
                SELECT id
                FROM books
                WHERE kode_buku = ?
            ");

            $cek->execute([$kode_buku]);

            if ($cek->fetch()) {

                $error = "Kode buku sudah digunakan.";

            } else {

                // Proses gambar
                $namaGambar = null;

                if (
                    isset($_FILES["gambar"]) &&
                    $_FILES["gambar"]["error"] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES["gambar"]["error"] !== UPLOAD_ERR_OK) {

                        $error = "Gagal mengupload gambar.";

                    } else {

                        $fileTmp = $_FILES["gambar"]["tmp_name"];
                        $fileName = $_FILES["gambar"]["name"];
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

                        // Cek format
                        if (!in_array($extension, $allowedExtensions, true)) {

                            $error = "Format gambar harus JPG, JPEG, PNG, atau WEBP.";

                        // Maksimal 5 MB
                        } elseif ($fileSize > 5 * 1024 * 1024) {

                            $error = "Ukuran gambar maksimal 5 MB.";

                        // Cek MIME
                        } elseif (
                            !isset($_FILES["gambar"]["type"]) ||
                            !in_array(
                                mime_content_type($fileTmp),
                                [
                                    "image/jpeg",
                                    "image/png",
                                    "image/webp"
                                ],
                                true
                            )
                        ) {

                            $error = "File yang dipilih bukan gambar yang valid.";

                        } else {

                            $namaGambar =
                                "buku_" .
                                date("Ymd_His") .
                                "_" .
                                bin2hex(random_bytes(5)) .
                                "." .
                                $extension;

                            $targetFile = $uploadDir . $namaGambar;

                            if (!move_uploaded_file($fileTmp, $targetFile)) {

                                $error = "Gagal menyimpan gambar.";

                            }
                        }
                    }
                }

                // Jika semua proses berhasil
                if ($error === "") {

                    // Simpan dengan gambar jika kolom gambar tersedia
                    try {

                        $stmt = $pdo->prepare("
                            INSERT INTO books
                            (
                                kode_buku,
                                judul,
                                penulis,
                                kategori,
                                tahun_terbit,
                                penerbit,
                                gambar
                            )
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");

                        $stmt->execute([
                            $kode_buku,
                            $judul,
                            $penulis,
                            $kategori,
                            $tahun_terbit,
                            $penerbit,
                            $namaGambar
                        ]);

                    } catch (PDOException $e) {

                        // Jika kolom gambar belum ada,
                        // tampilkan pesan yang jelas.
                        if (
                            stripos($e->getMessage(), "gambar") !== false ||
                            stripos($e->getMessage(), "Unknown column") !== false
                        ) {

                            // Hapus file yang sudah terupload
                            if (
                                $namaGambar !== null &&
                                file_exists($uploadDir . $namaGambar)
                            ) {
                                unlink($uploadDir . $namaGambar);
                            }

                            throw new PDOException(
                                "Kolom 'gambar' belum tersedia di tabel books. Jalankan: ALTER TABLE books ADD COLUMN gambar VARCHAR(255) NULL;",
                                0,
                                $e
                            );

                        } else {

                            throw $e;
                        }
                    }

                    header("Location: books.php?success=tambah");
                    exit;
                }
            }

        } catch (PDOException $e) {

            $error = "Gagal menyimpan data: " . $e->getMessage();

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

    <meta name="theme-color" content="#1e1b4b">

    <title>Tambah Buku - Perpustakaan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --primary: #4f46e5;
            --primary-dark: #1e1b4b;
            --primary-mid: #4338ca;
            --primary-light: #e0e7ff;
            --accent: #06b6d4;
            --text-dark: #0f172a;
            --text: #1e293b;
            --text-muted: #64748b;
            --text-light: #94a3b8;
            --border: #e2e8f0;
            --bg: #f4f6fb;
            --white: #ffffff;
            --danger: #e11d48;
            --radius: 18px;
            --radius-sm: 10px;
            --shadow-md: 0 6px 16px rgba(30, 27, 75, 0.08);
            --shadow-lg: 0 20px 45px rgba(30, 27, 75, 0.12);
            --transition: 0.25s cubic-bezier(.4,0,.2,1);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, Arial, sans-serif;
            background: var(--bg);
            background-image:
                radial-gradient(circle at 0% 0%, rgba(79, 70, 229, 0.06), transparent 40%),
                radial-gradient(circle at 100% 10%, rgba(6, 182, 212, 0.06), transparent 40%);
            background-attachment: fixed;
            color: var(--text);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        ::selection {
            background: var(--primary-light);
            color: var(--primary-dark);
        }

        .icon {
            width: 18px;
            height: 18px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            flex-shrink: 0;
        }

        .container {
            width: 900px;
            max-width: calc(100% - 30px);
            margin: 48px auto;
            animation: fadeIn 0.45s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* =========================
           HEADER
        ========================= */

        .header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }

        .header-icon {
            width: 52px;
            height: 52px;
            min-width: 52px;
            border-radius: 15px;
            background: linear-gradient(135deg, var(--primary), var(--primary-mid));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 18px rgba(79, 70, 229, 0.32);
        }

        .header-icon .icon {
            width: 24px;
            height: 24px;
        }

        .header h1 {
            font-size: 22px;
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.3px;
        }

        .header p {
            margin-top: 3px;
            color: var(--text-muted);
            font-size: 13.5px;
        }

        /* =========================
           CARD
        ========================= */

        .card {
            background: white;
            border-radius: var(--radius);
            padding: 32px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-lg);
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

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 700;
            color: var(--text);
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap .icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            transition: color var(--transition);
        }

        input {
            width: 100%;
            height: 48px;
            padding: 0 14px 0 42px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            outline: none;
            font-family: inherit;
            font-size: 14px;
            color: var(--text-dark);
            background: #fbfcfe;
            transition: all var(--transition);
        }

        input::placeholder {
            color: var(--text-light);
        }

        input:hover {
            border-color: #cbd5e1;
        }

        input:focus {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.12);
        }

        input:focus ~ .icon,
        .input-wrap:focus-within .icon {
            color: var(--primary);
        }

        /* =========================
           ERROR
        ========================= */

        .error {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: var(--danger);
            padding: 13px 16px;
            border-radius: var(--radius-sm);
            margin-bottom: 22px;
            font-size: 13.5px;
            font-weight: 500;
        }

        .error .icon {
            color: var(--danger);
            width: 19px;
            height: 19px;
        }

        /* =========================
           BUTTONS
        ========================= */

        .buttons {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid var(--border);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            padding: 12px 20px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            transition: all var(--transition);
        }

        .btn-back {
            background: #f1f5f9;
            color: var(--text);
            border: 1.5px solid var(--border);
        }

        .btn-back:hover {
            background: #e2e8f0;
        }

        .btn-save {
            background: linear-gradient(135deg, var(--primary), var(--primary-mid));
            color: white;
            box-shadow: 0 8px 18px rgba(79, 70, 229, 0.3);
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(79, 70, 229, 0.4);
        }

        /* =========================
           FILE UPLOAD
        ========================== */

        .file-upload {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            min-height: 50px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            background: #fbfcfe;
            padding: 6px;
        }

        .file-upload input[type="file"] {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .file-label {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 38px;
            padding: 9px 15px;
            border-radius: 8px;
            background: var(--primary);
            color: white;
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
            margin: 0;
            transition: all var(--transition);
        }

        .file-label:hover {
            background: var(--primary-mid);
            transform: translateY(-1px);
        }

        .file-label .icon {
            width: 17px;
            height: 17px;
        }

        .file-name {
            color: var(--text-muted);
            font-size: 13px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .file-help {
            display: block;
            margin-top: 7px;
            color: var(--text-light);
            font-size: 12px;
        }

        .preview-container {
            display: none;
            margin-top: 14px;
        }

        .preview-container.show {
            display: block;
        }

        .preview-container img {
            width: 120px;
            height: 160px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-md);
        }

        body.dark-mode .file-upload {
            background: #0f172a;
            border-color: #334155;
        }

        body.dark-mode .file-name {
            color: #94a3b8;
        }

        body.dark-mode .file-help {
            color: #64748b;
        }

        @media(max-width:700px) {

            .container {
                margin: 24px auto;
            }

            .card {
                padding: 22px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .form-group.full {
                grid-column: auto;
            }

            .buttons {
                flex-direction: column-reverse;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="header">

        <div class="header-icon">
            <svg class="icon" viewBox="0 0 24 24"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg>
        </div>

        <div>

            <h1>Tambah Buku</h1>

            <p>
                Tambahkan data buku baru ke perpustakaan.
            </p>

        </div>

    </div>


    <div class="card">

        <?php if ($error !== ""): ?>

            <div class="error">
                <svg class="icon" viewBox="0 0 24 24"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><path d="M12 9v4"></path><path d="M12 17h.01"></path></svg>
                <?= htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>


        <form method="POST" enctype="multipart/form-data">

            <div class="form-grid">

                <div class="form-group">

                    <label>
                        Kode Buku
                    </label>

                    <div class="input-wrap">

                        <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"></rect><path d="M16 3v4"></path><path d="M8 3v4"></path><path d="M3 11h18"></path></svg>

                        <input
                            type="text"
                            name="kode_buku"
                            placeholder="Contoh: BK006"
                            value="<?= htmlspecialchars($_POST["kode_buku"] ?? ""); ?>"
                            required
                        >

                    </div>

                </div>


                <div class="form-group">

                    <label>
                        Tahun Terbit
                    </label>

                    <div class="input-wrap">

                        <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4"></path><path d="M8 2v4"></path><path d="M3 10h18"></path></svg>

                        <input
                            type="number"
                            name="tahun_terbit"
                            placeholder="Contoh: 2024"
                            min="1000"
                            max="9999"
                            value="<?= htmlspecialchars($_POST["tahun_terbit"] ?? ""); ?>"
                            required
                        >

                    </div>

                </div>


                <div class="form-group full">

                    <label>
                        Judul Buku
                    </label>

                    <div class="input-wrap">

                        <svg class="icon" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>

                        <input
                            type="text"
                            name="judul"
                            placeholder="Masukkan judul buku"
                            value="<?= htmlspecialchars($_POST["judul"] ?? ""); ?>"
                            required
                        >

                    </div>

                </div>


                <div class="form-group">

                    <label>
                        Penulis
                    </label>

                    <div class="input-wrap">

                        <svg class="icon" viewBox="0 0 24 24"><path d="M20 21a8 8 0 0 0-16 0"></path><circle cx="12" cy="7" r="4"></circle></svg>

                        <input
                            type="text"
                            name="penulis"
                            placeholder="Nama penulis"
                            value="<?= htmlspecialchars($_POST["penulis"] ?? ""); ?>"
                            required
                        >

                    </div>

                </div>


                <div class="form-group">

                    <label>
                        Kategori
                    </label>

                    <div class="input-wrap">

                        <svg class="icon" viewBox="0 0 24 24"><path d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24L3 3v6.59a2 2 0 0 0 .59 1.41l9.58 9.59a2 2 0 0 0 2.82 0l6.6-6.6a2 2 0 0 0 0-2.58z"></path><circle cx="7.5" cy="7.5" r="1.5"></circle></svg>

                        <input
                            type="text"
                            name="kategori"
                            placeholder="Contoh: Novel"
                            value="<?= htmlspecialchars($_POST["kategori"] ?? ""); ?>"
                            required
                        >

                    </div>

                </div>


                <div class="form-group full">

                    <label>
                        Penerbit
                    </label>

                    <div class="input-wrap">

                        <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M3 9h18"></path><path d="M8 4v5"></path></svg>

                        <input
                            type="text"
                            name="penerbit"
                            placeholder="Nama penerbit"
                            value="<?= htmlspecialchars($_POST["penerbit"] ?? ""); ?>"
                            required
                        >

                    </div>

                </div>

                <!-- =========================
                     GAMBAR SAMPUL
                ========================== -->

                <div class="form-group full">

                    <label for="gambar">
                        Gambar Sampul Buku
                    </label>

                    <div class="file-upload">

                        <input
                            type="file"
                            id="gambar"
                            name="gambar"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >

                        <label for="gambar" class="file-label">

                            <svg class="icon" viewBox="0 0 24 24">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="17 8 12 3 7 8"></polyline>
                                <line x1="12" y1="3" x2="12" y2="15"></line>
                            </svg>

                            <span id="fileText">
                                Choose File
                            </span>

                        </label>

                        <div id="fileName" class="file-name">
                            No file chosen
                        </div>

                    </div>

                    <small class="file-help">
                        Format: JPG, JPEG, PNG, WEBP. Maksimal 5 MB.
                    </small>

                    <div id="previewContainer" class="preview-container">
                        <img id="previewImage" src="" alt="Preview Sampul">
                    </div>

                </div>


            </div>


            <div class="buttons">

                <a
                    href="books.php"
                    class="btn btn-back"
                >
                    <svg class="icon" viewBox="0 0 24 24"><path d="M19 12H5"></path><path d="M12 19l-7-7 7-7"></path></svg>
                    Kembali
                </a>

                <button
                    type="submit"
                    class="btn btn-save"
                >
                    <svg class="icon" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><path d="M17 21v-8H7v8"></path><path d="M7 3v5h8"></path></svg>
                    Simpan Buku
                </button>

            </div>

        </form>

    </div>

</div>


<script>
    const gambarInput = document.getElementById("gambar");
    const fileName = document.getElementById("fileName");
    const previewContainer = document.getElementById("previewContainer");
    const previewImage = document.getElementById("previewImage");

    if (gambarInput) {

        gambarInput.addEventListener("change", function () {

            if (!this.files || this.files.length === 0) {

                fileName.textContent = "No file chosen";
                previewContainer.classList.remove("show");
                previewImage.src = "";

                return;
            }

            const file = this.files[0];

            fileName.textContent = file.name;

            // Preview gambar
            if (file.type.startsWith("image/")) {

                const reader = new FileReader();

                reader.onload = function (event) {

                    previewImage.src = event.target.result;
                    previewContainer.classList.add("show");

                };

                reader.readAsDataURL(file);

            } else {

                previewContainer.classList.remove("show");
                previewImage.src = "";
            }
        });
    }
</script>

</body>

</html>