<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../confing/database.php";

/*
|--------------------------------------------------------------------------
| AMBIL FILTER DARI HALAMAN DATA BUKU
|--------------------------------------------------------------------------
*/

$search   = trim($_GET["search"] ?? "");
$kategori = trim($_GET["kategori"] ?? "");
$sort     = $_GET["sort"] ?? "terbaru";

/*
|--------------------------------------------------------------------------
| SORTING
|--------------------------------------------------------------------------
*/

$sortMap = [
    "terbaru" => "tahun_terbit DESC, id DESC",
    "terlama" => "tahun_terbit ASC, id ASC",
    "judul_az" => "judul ASC, id DESC",
    "judul_za" => "judul DESC, id DESC"
];

$orderBy = $sortMap[$sort] ?? $sortMap["terbaru"];

/*
|--------------------------------------------------------------------------
| FILTER
|--------------------------------------------------------------------------
*/

$where = [];
$params = [];

if ($search !== "") {

    $where[] = "(
        kode_buku LIKE :search
        OR judul LIKE :search
        OR penulis LIKE :search
        OR kategori LIKE :search
        OR penerbit LIKE :search
    )";

    $params[":search"] = "%" . $search . "%";
}

if ($kategori !== "") {

    $where[] = "kategori = :kategori";

    $params[":kategori"] = $kategori;
}

/*
|--------------------------------------------------------------------------
| WHERE SQL
|--------------------------------------------------------------------------
*/

$whereSql = "";

if (!empty($where)) {
    $whereSql = "WHERE " . implode(" AND ", $where);
}

/*
|--------------------------------------------------------------------------
| AMBIL DATA BUKU
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        id,
        kode_buku,
        judul,
        penulis,
        kategori,
        tahun_terbit,
        penerbit
    FROM books
    $whereSql
    ORDER BY $orderBy
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| NAMA FILE
|--------------------------------------------------------------------------
*/

$filename = "data_buku";

if ($search !== "") {
    $filename .= "_pencarian";
}

if ($kategori !== "") {

    $safeKategori = preg_replace(
        '/[^a-zA-Z0-9_-]/',
        '_',
        $kategori
    );

    $filename .= "_" . $safeKategori;
}

$filename .= ".xls";

/*
|--------------------------------------------------------------------------
| HEADER EXCEL
|--------------------------------------------------------------------------
*/

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");

header(
    "Content-Disposition: attachment; filename=\"" .
    $filename .
    "\""
);

header("Pragma: no-cache");
header("Expires: 0");

?>
<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <title>Data Buku Perpustakaan</title>

    <style>

        body {
            font-family: Arial, sans-serif;
        }

        h2 {
            margin-bottom: 15px;
        }

        .info {
            margin-bottom: 15px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th {
            background-color: #2563eb;
            color: white;
            font-weight: bold;
            text-align: center;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 8px;
        }

        td {
            vertical-align: middle;
        }

        .center {
            text-align: center;
        }

    </style>

</head>

<body>

    <h2>DATA BUKU PERPUSTAKAAN</h2>

    <?php if ($search !== "" || $kategori !== ""): ?>

        <div class="info">

            <strong>Filter Export:</strong>

            <?php if ($search !== ""): ?>

                Pencarian:
                <?= htmlspecialchars($search); ?>

            <?php endif; ?>

            <?php if ($kategori !== ""): ?>

                <?php if ($search !== ""): ?>
                    |
                <?php endif; ?>

                Kategori:
                <?= htmlspecialchars($kategori); ?>

            <?php endif; ?>

        </div>

    <?php endif; ?>


    <table>

        <thead>

            <tr>

                <th>No</th>
                <th>ID</th>
                <th>Kode Buku</th>
                <th>Judul</th>
                <th>Penulis</th>
                <th>Kategori</th>
                <th>Tahun Terbit</th>
                <th>Penerbit</th>

            </tr>

        </thead>

        <tbody>

            <?php if (!empty($books)): ?>

                <?php $no = 1; ?>

                <?php foreach ($books as $book): ?>

                    <tr>

                        <td class="center">
                            <?= $no++; ?>
                        </td>

                        <td class="center">
                            <?= htmlspecialchars($book["id"]); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($book["kode_buku"]); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($book["judul"]); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($book["penulis"]); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($book["kategori"]); ?>
                        </td>

                        <td class="center">
                            <?= htmlspecialchars($book["tahun_terbit"]); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($book["penerbit"]); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>

                    <td
                        colspan="8"
                        class="center"
                    >
                        Tidak ada data buku sesuai pencarian/filter.
                    </td>

                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</body>

</html>