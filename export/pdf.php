<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../confing/database.php";
require_once __DIR__ . "/../vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;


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
| NAMA FILE PDF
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

$filename .= ".pdf";


/*
|--------------------------------------------------------------------------
| KONFIGURASI DOMPDF
|--------------------------------------------------------------------------
*/

$options = new Options();

$options->set(
    "isHtml5ParserEnabled",
    true
);

$options->set(
    "isRemoteEnabled",
    true
);

$dompdf = new Dompdf($options);


/*
|--------------------------------------------------------------------------
| HTML PDF
|--------------------------------------------------------------------------
*/

$html = '
<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <title>Data Buku Perpustakaan</title>

    <style>

        @page {
            size: A4 landscape;
            margin: 25px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #000;
        }

        h2 {
            text-align: center;
            margin: 0 0 15px 0;
            font-size: 18px;
        }

        .info {
            margin-bottom: 15px;
            font-size: 11px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th {
            background-color: #2563eb;
            color: white;
            font-weight: bold;
            text-align: center;
            padding: 8px;
            border: 1px solid #000;
        }

        td {
            padding: 7px;
            border: 1px solid #000;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .center {
            text-align: center;
        }

        .no {
            width: 4%;
        }

        .id {
            width: 6%;
        }

        .kode {
            width: 11%;
        }

        .judul {
            width: 21%;
        }

        .penulis {
            width: 17%;
        }

        .kategori {
            width: 13%;
        }

        .tahun {
            width: 10%;
        }

        .penerbit {
            width: 18%;
        }

    </style>

</head>

<body>

    <h2>DATA BUKU PERPUSTAKAAN</h2>
';


/*
|--------------------------------------------------------------------------
| INFORMASI FILTER
|--------------------------------------------------------------------------
*/

if ($search !== "" || $kategori !== "") {

    $html .= '
        <div class="info">
            <strong>Filter Export:</strong>
    ';

    if ($search !== "") {

        $html .= '
            Pencarian:
            ' . htmlspecialchars($search, ENT_QUOTES, "UTF-8") . '
        ';
    }

    if ($kategori !== "") {

        if ($search !== "") {
            $html .= ' | ';
        }

        $html .= '
            Kategori:
            ' . htmlspecialchars($kategori, ENT_QUOTES, "UTF-8") . '
        ';
    }

    $html .= '
        </div>
    ';
}


/*
|--------------------------------------------------------------------------
| TABEL
|--------------------------------------------------------------------------
*/

$html .= '

    <table>

        <thead>

            <tr>

                <th class="no">No</th>

                <th class="id">ID</th>

                <th class="kode">Kode Buku</th>

                <th class="judul">Judul</th>

                <th class="penulis">Penulis</th>

                <th class="kategori">Kategori</th>

                <th class="tahun">Tahun Terbit</th>

                <th class="penerbit">Penerbit</th>

            </tr>

        </thead>

        <tbody>

';


/*
|--------------------------------------------------------------------------
| DATA BUKU
|--------------------------------------------------------------------------
*/

if (!empty($books)) {

    $no = 1;

    foreach ($books as $book) {

        $html .= '

            <tr>

                <td class="center">
                    ' . $no++ . '
                </td>

                <td class="center">
                    ' . htmlspecialchars(
                        $book["id"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) . '
                </td>

                <td>
                    ' . htmlspecialchars(
                        $book["kode_buku"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) . '
                </td>

                <td>
                    ' . htmlspecialchars(
                        $book["judul"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) . '
                </td>

                <td>
                    ' . htmlspecialchars(
                        $book["penulis"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) . '
                </td>

                <td>
                    ' . htmlspecialchars(
                        $book["kategori"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) . '
                </td>

                <td class="center">
                    ' . htmlspecialchars(
                        $book["tahun_terbit"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) . '
                </td>

                <td>
                    ' . htmlspecialchars(
                        $book["penerbit"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) . '
                </td>

            </tr>

        ';
    }

} else {

    $html .= '

        <tr>

            <td
                colspan="8"
                class="center"
            >
                Tidak ada data buku sesuai pencarian/filter.
            </td>

        </tr>

    ';
}


$html .= '

        </tbody>

    </table>

</body>

</html>

';


/*
|--------------------------------------------------------------------------
| GENERATE PDF
|--------------------------------------------------------------------------
*/

$dompdf->loadHtml($html);

$dompdf->setPaper(
    "A4",
    "landscape"
);

$dompdf->render();


/*
|--------------------------------------------------------------------------
| DOWNLOAD PDF
|--------------------------------------------------------------------------
*/

$dompdf->stream(
    $filename,
    [
        "Attachment" => true
    ]
);

exit;