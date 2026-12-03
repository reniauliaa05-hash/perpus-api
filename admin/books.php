<?php

session_start();

require_once __DIR__ . "/../confing/database.php";

// =====================================================
// CEK LOGIN
// =====================================================

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// =====================================================
// FILTER
// =====================================================

$search   = trim($_GET["search"] ?? "");
$kategori = trim($_GET["kategori"] ?? "");
$sort     = $_GET["sort"] ?? "terbaru";

// =====================================================
// PAGINATION
// =====================================================

$page = max(1, (int)($_GET["page"] ?? 1));
$perPage = 10;

// =====================================================
// SORTING
// =====================================================

$sortMap = [
    "terbaru" => "tahun_terbit DESC, id DESC",
    "terlama" => "tahun_terbit ASC, id ASC",
    "judul_az" => "judul ASC, id DESC",
    "judul_za" => "judul DESC, id DESC"
];

if (!isset($sortMap[$sort])) {
    $sort = "terbaru";
}

$orderBy = $sortMap[$sort];

// =====================================================
// WHERE
// =====================================================

$where = [];
$params = [];

if ($search !== "") {

    $where[] = "(
        kode_buku LIKE :search_kode
        OR judul LIKE :search_judul
        OR penulis LIKE :search_penulis
        OR kategori LIKE :search_kategori
        OR penerbit LIKE :search_penerbit
    )";

    $searchValue = "%" . $search . "%";

    $params[":search_kode"] = $searchValue;
    $params[":search_judul"] = $searchValue;
    $params[":search_penulis"] = $searchValue;
    $params[":search_kategori"] = $searchValue;
    $params[":search_penerbit"] = $searchValue;
}

if ($kategori !== "") {

    $where[] = "kategori = :kategori";

    $params[":kategori"] = $kategori;
}

$whereSql = "";

if (!empty($where)) {
    $whereSql = "WHERE " . implode(" AND ", $where);
}

// =====================================================
// DAFTAR KATEGORI
// =====================================================

$kategoriStmt = $pdo->query("
    SELECT DISTINCT kategori
    FROM books
    WHERE kategori IS NOT NULL
      AND kategori <> ''
    ORDER BY kategori ASC
");

$kategoriList = $kategoriStmt->fetchAll(PDO::FETCH_COLUMN);

// =====================================================
// HITUNG TOTAL DATA
// =====================================================

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM books
    $whereSql
");

$countStmt->execute($params);

$totalBooks = (int)$countStmt->fetchColumn();

$totalPages = max(
    1,
    (int)ceil($totalBooks / $perPage)
);

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// =====================================================
// SIAPKAN KOLOM FOTO SAMPUL
// =====================================================
// Jika database lama belum mempunyai kolom `gambar`, buat otomatis.
// Dengan begitu halaman tidak berhenti dengan error:
// Unknown column 'gambar' in 'field list'.
$hasGambarColumn = true;

try {
    $columnCheck = $pdo->query("SHOW COLUMNS FROM books LIKE 'gambar'");
    $hasGambarColumn = (bool) $columnCheck->fetch(PDO::FETCH_ASSOC);

    if (!$hasGambarColumn) {
        try {
            $pdo->exec("ALTER TABLE books ADD COLUMN gambar VARCHAR(255) NULL AFTER penerbit");
            $hasGambarColumn = true;
        } catch (PDOException $e) {
            // Jika akun database tidak mempunyai izin ALTER TABLE,
            // halaman tetap dapat digunakan tanpa foto sampai kolom dibuat manual.
            $hasGambarColumn = false;
        }
    }
} catch (PDOException $e) {
    $hasGambarColumn = false;
}

// =====================================================
// AMBIL DATA BUKU
// =====================================================

$gambarSelect = $hasGambarColumn ? ", gambar" : ", NULL AS gambar";

$stmt = $pdo->prepare("
    SELECT
        id,
        kode_buku,
        judul,
        penulis,
        kategori,
        tahun_terbit,
        penerbit
        $gambarSelect
    FROM books
    $whereSql
    ORDER BY $orderBy
    LIMIT :limit OFFSET :offset
");

foreach ($params as $key => $value) {
    $stmt->bindValue(
        $key,
        $value,
        PDO::PARAM_STR
    );
}

$stmt->bindValue(
    ":limit",
    $perPage,
    PDO::PARAM_INT
);

$stmt->bindValue(
    ":offset",
    $offset,
    PDO::PARAM_INT
);

$stmt->execute();

$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// USERNAME
// =====================================================

$username = $_SESSION["username"] ?? "Admin";

// =====================================================
// FOTO SAMPUL BUKU
// =====================================================

function coverUrl($filename)
{
    $filename = trim((string)$filename);

    if ($filename === "") {
        return "";
    }

    // Database menyimpan nama file saja, misalnya: book_abc123.jpg
    return "../uploads/books/" . rawurlencode(basename($filename));
}

// =====================================================
// URL PAGINATION
// =====================================================

function pageUrl($pageNumber)
{
    global $search, $kategori, $sort;

    return "books.php?" . http_build_query([
        "search"   => $search,
        "kategori" => $kategori,
        "sort"     => $sort,
        "page"     => max(1, (int)$pageNumber)
    ]);
}

// =====================================================
// URL EXPORT
// =====================================================

$exportExcelUrl = "../export/excel.php?" . http_build_query([
    "search"   => $search,
    "kategori" => $kategori,
    "sort"     => $sort
]);

$exportPdfUrl = "../export/pdf.php?" . http_build_query([
    "search"   => $search,
    "kategori" => $kategori,
    "sort"     => $sort
]);

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="theme-color"
        content="#1e1b4b"
    >

    <title>Data Buku - Perpustakaan</title>

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #4f46e5;
            --primary-dark: #1e1b4b;
            --primary-mid: #4338ca;
            --primary-light: #e0e7ff;

            --text-dark: #0f172a;
            --text: #1e293b;
            --text-muted: #64748b;
            --text-light: #94a3b8;

            --border: #e6e9f0;
            --bg: #f4f6fb;
            --white: #ffffff;

            --danger: #e11d48;
            --success: #10b981;

            --radius: 16px;
            --radius-sm: 10px;

    --shadow-sm: 0 1px 3px rgba(15, 23, 42, .06);

    --transition: .25s cubic-bezier(.4, 0, .2, 1);
        }

        body {
            font-family:
                "Plus Jakarta Sans",
                Arial,
                sans-serif;

            background: var(--bg);
            color: var(--text);
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        button,
        input,
        select {
            font-family: inherit;
        }

        /* =====================================
   SIDEBAR
===================================== */

.sidebar {
    position: fixed;

    left: 0;
    top: 0;
    bottom: 0;

    width: 264px;

    background:
        linear-gradient(
            200deg,
            var(--primary-dark) 0%,
            var(--primary-mid) 65%,
            var(--primary) 100%
        );

    color: #fff;

    padding: 26px 18px;

    z-index: 100;

    display: flex;
    flex-direction: column;

    transition: transform var(--transition);

    box-shadow:
        6px 0 30px rgba(30, 27, 75, .18);
}

.brand {
    display: flex;
    align-items: center;

    gap: 12px;

    padding:
        8px
        10px
        24px;

    border-bottom:
        1px solid rgba(255, 255, 255, .14);

    margin-bottom: 10px;
}

.brand-icon {
    width: 46px;
    height: 46px;
    min-width: 46px;

    border-radius: 13px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: rgba(255, 255, 255, .16);

    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, .25);
}

.brand-text h2 {
    font-size: 17px;
    font-weight: 800;
}

.brand-text span {
    display: block;

    margin-top: 2px;

    font-size: 11px;

    color: rgba(255, 255, 255, .6);

    letter-spacing: .6px;

    text-transform: uppercase;
}

.menu-title {
    margin:
        20px
        12px
        10px;

    font-size: 10px;

    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: 1.3px;

    color: rgba(255, 255, 255, .45);
}

.menu {
    list-style: none;
}

.menu li {
    margin-bottom: 4px;
}

.menu a {
    display: flex;
    align-items: center;

    gap: 13px;

    padding:
        11px
        14px;

    border-radius: 11px;

    color: rgba(255, 255, 255, .78);

    font-size: 14px;

    font-weight: 500;

    transition: all var(--transition);

    position: relative;
}

.menu a::before {
    content: "";

    position: absolute;

    left: 0;
    top: 50%;

    transform: translateY(-50%);

    width: 3px;
    height: 0;

    background: #fff;

    border-radius:
        0
        3px
        3px
        0;

    transition:
        height var(--transition);
}

.menu a:hover {
    background: rgba(255, 255, 255, .1);

    color: #fff;

    transform: translateX(2px);
}

.menu a.active {
    background: rgba(255, 255, 255, .18);

    color: #fff;

    box-shadow: var(--shadow-sm);
}

.menu a.active::before {
    height: 60%;
}

.sidebar-bottom {
    margin-top: auto;

    padding-top: 16px;

    border-top:
        1px solid rgba(255, 255, 255, .14);
}

.logout {
    display: flex;
    align-items: center;
    justify-content: center;

    gap: 8px;

    padding: 12px;

    border-radius: 11px;

    color: #fff;

    background: rgba(225, 29, 72, .9);

    font-size: 14px;

    font-weight: 600;

    transition: all var(--transition);
}

.logout:hover {
    background: var(--danger);

    transform: translateY(-2px);

    box-shadow:
        0 8px 18px rgba(225, 29, 72, .35);
}

/* =====================================
   ICONS
===================================== */

.icon {
    width: 20px;
    height: 20px;

    stroke: currentColor;
    fill: none;

    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;

    flex-shrink: 0;
}

.brand-icon .icon {
    width: 24px;
    height: 24px;
}

/* =====================================
   MOBILE MENU
===================================== */

.menu-toggle {
    display: none;

    width: 42px;
    height: 42px;

    border:
        1px solid var(--border);

    border-radius: 11px;

    background: #fff;

    color: var(--text);

    cursor: pointer;

    align-items: center;
    justify-content: center;

    transition: all var(--transition);
}

.menu-toggle:hover {
    background: var(--primary-light);

    border-color: var(--primary);

    color: var(--primary);
}

.overlay {
    display: none;

    position: fixed;

    inset: 0;

    background:
        rgba(15, 23, 42, .5);

    backdrop-filter: blur(3px);

    z-index: 99;
}

.overlay.show {
    display: block;
}

/* =====================================================
           MAIN
        ===================================================== */

        .main {
            margin-left: 264px;

            min-height: 100vh;
        }

        /* =====================================================
           TOPBAR
        ===================================================== */

        .topbar {
            height: 75px;

            background: white;

            border-bottom:
                1px solid var(--border);

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding:
                0 30px;

            position: sticky;

            top: 0;

            z-index: 50;
        }

        .topbar-title h1 {
            font-size: 20px;
            color: var(--text-dark);
        }

        .topbar-title p {
            margin-top: 2px;

            color: var(--text-muted);

            font-size: 12px;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-avatar {
            width: 38px;
            height: 38px;

            border-radius: 50%;

            background:
                linear-gradient(
                    135deg,
                    #4f46e5,
                    #06b6d4
                );

            color: white;

            display: flex;
            align-items: center;
            justify-content: center;

            font-weight: 700;
        }

        .admin-info strong {
            display: block;

            font-size: 13px;
        }

        .admin-info span {
            font-size: 11px;

            color: var(--text-muted);
        }

        /* =====================================================
           CONTENT
        ===================================================== */

        .content {
            padding: 28px 30px 40px;
        }

        .page-header {
            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            margin-bottom: 20px;
        }

        .page-header h2 {
            font-size: 21px;

            color: var(--text-dark);
        }

        .page-header p {
            margin-top: 5px;

            color: var(--text-muted);

            font-size: 12px;
        }

        .btn-add {
            display: inline-flex;

            align-items: center;

            gap: 7px;

            padding: 11px 17px;

            background:
                linear-gradient(
                    135deg,
                    var(--primary),
                    var(--primary-mid)
                );

            color: white;

            border-radius: 9px;

            font-size: 12px;

            font-weight: 700;
        }

        .btn-add svg {
            width: 16px;
        }

        /* =====================================================
           FILTER
        ===================================================== */

        .filter-card {
            background: white;

            border:
                1px solid
                var(--border);

            border-radius: var(--radius);

            padding: 18px;

            margin-bottom: 20px;
        }

        .filter-grid {
            display: grid;

            grid-template-columns:
                minmax(240px, 1.5fr)
                minmax(160px, .8fr)
                minmax(160px, .8fr)
                auto
                auto;

            gap: 10px;

            align-items: end;
        }

        .filter-group label {
            display: block;

            margin-bottom: 6px;

            color: var(--text-muted);

            font-size: 10px;

            font-weight: 700;

            text-transform: uppercase;
        }

        .filter-control {
            width: 100%;

            height: 41px;

            border:
                1px solid
                var(--border);

            border-radius: 8px;

            padding: 0 10px;

            background: #f8fafc;

            color: var(--text);

            outline: none;
        }

        .filter-control:focus {
            border-color: var(--primary);

            background: white;
        }

        .filter-button,
        .reset-button {
            height: 41px;

            padding:
                0 15px;

            border-radius: 8px;

            font-size: 11px;

            font-weight: 700;

            display: inline-flex;

            align-items: center;

            justify-content: center;
        }

        .filter-button {
            border: 0;

            background: var(--primary);

            color: white;

            cursor: pointer;
        }

        .reset-button {
            border:
                1px solid
                var(--border);

            background: white;
        }

        /* =====================================================
           TABLE
        ===================================================== */

        .table-card {
            background: white;

            border:
                1px solid
                var(--border);

            border-radius: var(--radius);

            overflow: hidden;
        }

        .table-top {
            padding: 18px 20px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            border-bottom:
                1px solid
                var(--border);
        }

        .table-top h3 {
            font-size: 16px;

            color: var(--text-dark);
        }

        .total-data {
            font-size: 11px;

            color: var(--text-muted);

            background: #f8fafc;

            padding: 6px 11px;

            border-radius: 20px;
        }

        .total-data strong {
            color: var(--text-dark);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;

            min-width: 1180px;

            border-collapse: collapse;
        }

        th {
            background: #f8fafc;

            color: var(--text-muted);

            font-size: 10px;

            text-transform: uppercase;

            letter-spacing: .5px;

            text-align: left;

            padding: 14px;

            border-bottom:
                1px solid
                var(--border);
        }

        td {
            padding: 13px 14px;

            font-size: 12px;

            border-bottom:
                1px solid #f1f5f9;

            color: #334155;
        }

        tr:hover td {
            background: #f8fafc;
        }

        .number {
            font-weight: 700;

            color: var(--text-muted);
        }

        .book-code {
            display: inline-block;

            padding: 5px 9px;

            background:
                var(--primary-light);

            color:
                var(--primary-mid);

            border-radius: 6px;

            font-size: 10px;

            font-weight: 700;
        }

        .book-title {
            max-width: 220px;

            font-weight: 700;

            color: var(--text-dark);
        }

        /* FOTO SAMPUL BUKU */
        .cover-cell {
            width: 78px;
            text-align: center;
        }

        .book-cover {
            width: 48px;
            height: 64px;
            object-fit: cover;
            display: inline-block;
            border-radius: 7px;
            border: 1px solid var(--border);
            background: #f8fafc;
            box-shadow: 0 2px 6px rgba(15, 23, 42, .08);
            vertical-align: middle;
        }

        .book-cover-placeholder {
            width: 48px;
            height: 64px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 7px;
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            color: #94a3b8;
            vertical-align: middle;
        }

        .book-cover-placeholder svg {
            width: 21px;
            height: 21px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .category {
            display: inline-block;

            padding: 5px 9px;

            border-radius: 15px;

            background: #f0fdf4;

            color: #15803d;

            font-size: 10px;

            font-weight: 700;
        }

        .year {
            font-weight: 700;
        }

        .action-buttons {
            display: flex;

            gap: 6px;
        }

        .btn-edit,
        .btn-delete {
            display: inline-flex;

            align-items: center;

            gap: 4px;

            padding: 6px 9px;

            border-radius: 7px;

            font-size: 10px;

            font-weight: 700;
        }

        .btn-edit {
            background:
                var(--primary-light);

            color:
                var(--primary-mid);
        }

        .btn-delete {
            background: #fee2e2;

            color: var(--danger);
        }

        .btn-edit svg,
        .btn-delete svg {
            width: 13px;
            height: 13px;

            fill: none;

            stroke: currentColor;

            stroke-width: 2;
        }

        /* =====================================================
           EMPTY
        ===================================================== */

        .empty {
            text-align: center;

            padding: 50px;

            color: var(--text-muted);
        }

        /* =====================================================
           PAGINATION
        ===================================================== */

        .pagination-wrap {
            padding: 15px 20px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 10px;

            flex-wrap: wrap;

            border-top:
                1px solid
                var(--border);
        }

        .pagination-info {
            font-size: 11px;

            color: var(--text-muted);
        }

        .pagination {
            display: flex;

            gap: 5px;

            list-style: none;
        }

        .pagination a,
        .pagination span {
            min-width: 33px;

            height: 33px;

            padding: 0 8px;

            display: flex;

            align-items: center;

            justify-content: center;

            border:
                1px solid
                var(--border);

            border-radius: 7px;

            background: white;

            font-size: 11px;

            font-weight: 700;
        }

        .pagination .active {
            background: var(--primary);

            color: white;

            border-color: var(--primary);
        }

        .pagination .disabled {
            opacity: .4;

            pointer-events: none;
        }

        /* =====================================================
           MOBILE
        ===================================================== */

        .menu-toggle {
            display: none;

            border: 0;

            background: white;

            cursor: pointer;
        }

        .menu-toggle svg {
            width: 22px;
            height: 22px;
        }

        @media(max-width:1100px) {

            .filter-grid {
                grid-template-columns:
                    1fr 1fr;
            }

        }

        @media(max-width:900px) {

            .sidebar {
                transform:
                    translateX(-100%);
            }

            .sidebar.open {
                transform:
                    translateX(0);
            }

            .main {
                margin-left: 0;
            }

            .menu-toggle {
                display: block;
            }

            .topbar {
                padding: 0 20px;
            }

            .content {
                padding: 20px;
            }

        }

        @media(max-width:600px) {

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .admin-info {
                display: none;
            }

            .pagination-wrap {
                align-items: flex-start;
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

<!-- =====================================================
     SIDEBAR
===================================================== -->

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <div class="brand-icon">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
        </div>
        <div class="brand-text">
            <h2>Perpustakaan</h2>
            <span>Admin Panel</span>
        </div>
    </div>

    <div class="menu-title">Menu Utama</div>

    <ul class="menu">
        <li>
            <a href="dashboard.php">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M3 11.5 12 4l9 7.5"></path>
                    <path d="M5.5 10v9.5a1 1 0 0 0 1 1H9a1 1 0 0 0 1-1V15a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v4.5a1 1 0 0 0 1 1h2.5a1 1 0 0 0 1-1V10"></path>
                </svg>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="books.php" class="active" aria-current="page">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
                <span>Data Buku</span>
            </a>
        </li>
        <li>
            <a href="<?= htmlspecialchars($exportExcelUrl); ?>">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                    <path d="M3 9h18"></path>
                    <path d="M3 15h18"></path>
                    <path d="M9 3v18"></path>
                </svg>
                <span>Export Excel</span>
            </a>
        </li>
        <li>
            <a href="<?= htmlspecialchars($exportPdfUrl); ?>">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <path d="M14 2v6h6"></path>
                    <path d="M9 13h6"></path>
                    <path d="M9 17h6"></path>
                </svg>
                <span>Export PDF</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-bottom">
        <a href="../auth/logout.php" class="logout">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <path d="M16 17l5-5-5-5"></path>
                <path d="M21 12H9"></path>
            </svg>
            <span>Logout</span>
        </a>
    </div>

</aside>

<div class="overlay" id="overlay"></div>

<!-- =====================================================
     MAIN
===================================================== -->

<main class="main">

    <header class="topbar">

        <div
            style="
                display:flex;
                align-items:center;
                gap:15px;
            "
        >

            <button
                class="menu-toggle"
                id="menuToggle"
                type="button"
                aria-label="Buka menu"
                aria-controls="sidebar"
                aria-expanded="false"
            >

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path d="M3 6h18"></path>
                    <path d="M3 12h18"></path>
                    <path d="M3 18h18"></path>
                </svg>

            </button>


            <div class="topbar-title">

                <h1>Data Buku</h1>

                <p>
                    Kelola data buku perpustakaan
                </p>

            </div>

        </div>


        <div class="admin-profile">

            <div class="admin-avatar">

                <?= htmlspecialchars(
                    strtoupper(
                        substr($username, 0, 1)
                    )
                ); ?>

            </div>

            <div class="admin-info">

                <strong>
                    <?= htmlspecialchars($username); ?>
                </strong>

                <span>
                    Administrator
                </span>

            </div>

        </div>

    </header>


    <section class="content">


        <!-- HEADER -->

        <div class="page-header">

            <div>

                <h2>
                    Data Buku Perpustakaan
                </h2>

                <p>
                    Daftar seluruh buku yang tersimpan
                    dalam database.
                </p>

            </div>


            <a
                href="tambah_buku.php"
                class="btn-add"
            >

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path d="M12 5v14"></path>
                    <path d="M5 12h14"></path>
                </svg>

                Tambah Buku

            </a>

        </div>


        <!-- FILTER -->

        <form
            method="GET"
            class="filter-card"
        >

            <div class="filter-grid">


                <div class="filter-group">

                    <label for="search">
                        Cari Buku
                    </label>

                    <input
                        type="search"
                        id="search"
                        name="search"
                        class="filter-control"
                        value="<?= htmlspecialchars($search); ?>"
                        placeholder="Kode, judul, penulis, kategori, penerbit..."
                    >

                </div>


                <div class="filter-group">

                    <label for="kategori">
                        Kategori
                    </label>

                    <select
                        id="kategori"
                        name="kategori"
                        class="filter-control"
                    >

                        <option value="">
                            Semua Kategori
                        </option>

                        <?php foreach ($kategoriList as $item): ?>

                            <option
                                value="<?= htmlspecialchars($item); ?>"
                                <?= $kategori === $item ? "selected" : ""; ?>
                            >
                                <?= htmlspecialchars($item); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="filter-group">

                    <label for="sort">
                        Urutkan
                    </label>

                    <select
                        id="sort"
                        name="sort"
                        class="filter-control"
                    >

                        <option
                            value="terbaru"
                            <?= $sort === "terbaru" ? "selected" : ""; ?>
                        >
                            Tahun Terbaru
                        </option>

                        <option
                            value="terlama"
                            <?= $sort === "terlama" ? "selected" : ""; ?>
                        >
                            Tahun Terlama
                        </option>

                        <option
                            value="judul_az"
                            <?= $sort === "judul_az" ? "selected" : ""; ?>
                        >
                            Judul A - Z
                        </option>

                        <option
                            value="judul_za"
                            <?= $sort === "judul_za" ? "selected" : ""; ?>
                        >
                            Judul Z - A
                        </option>

                    </select>

                </div>


                <button
                    type="submit"
                    class="filter-button"
                >
                    Cari / Filter
                </button>


                <a
                    href="books.php"
                    class="reset-button"
                >
                    Reset
                </a>


            </div>

        </form>


        <!-- TABLE -->

        <div class="table-card">


            <div class="table-top">

                <h3>
                    Daftar Buku
                </h3>

                <div class="total-data">

                    Total:

                    <strong>
                        <?= $totalBooks; ?>
                    </strong>

                    buku

                </div>

            </div>


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>No</th>
                            <th>ID</th>
                            <th>Kode Buku</th>
                            <th>Foto Sampul</th>
                            <th>Judul</th>
                            <th>Penulis</th>
                            <th>Kategori</th>
                            <th>Tahun Terbit</th>
                            <th>Penerbit</th>
                            <th>Aksi</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php if (!empty($books)): ?>

                        <?php
                        $no = $offset + 1;
                        ?>

                        <?php foreach ($books as $book): ?>

                            <tr>

                                <td class="number">
                                    <?= $no++; ?>
                                </td>


                                <td>
                                    <?= htmlspecialchars(
                                        $book["id"]
                                    ); ?>
                                </td>


                                <td>

                                    <span class="book-code">

                                        <?= htmlspecialchars(
                                            $book["kode_buku"]
                                        ); ?>

                                    </span>

                                </td>


                                <td class="cover-cell">

                                    <?php if (!empty($book["gambar"])): ?>

                                        <?php $cover = coverUrl($book["gambar"]); ?>

                                        <img
                                            src="<?= htmlspecialchars($cover, ENT_QUOTES, 'UTF-8'); ?>"
                                            alt="Sampul <?= htmlspecialchars($book["judul"], ENT_QUOTES, 'UTF-8'); ?>"
                                            class="book-cover"
                                            loading="lazy"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"
                                        >

                                        <span class="book-cover-placeholder" style="display:none;" aria-label="Foto sampul tidak ditemukan">
                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                                <path d="m21 15-5-5L5 21"></path>
                                            </svg>
                                        </span>

                                    <?php else: ?>

                                        <span class="book-cover-placeholder" aria-label="Belum ada foto sampul">
                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                                <path d="m21 15-5-5L5 21"></path>
                                            </svg>
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <div class="book-title">

                                        <?= htmlspecialchars(
                                            $book["judul"]
                                        ); ?>

                                    </div>

                                </td>


                                <td>
                                    <?= htmlspecialchars(
                                        $book["penulis"]
                                    ); ?>
                                </td>


                                <td>

                                    <span class="category">

                                        <?= htmlspecialchars(
                                            $book["kategori"]
                                        ); ?>

                                    </span>

                                </td>


                                <td class="year">

                                    <?= htmlspecialchars(
                                        $book["tahun_terbit"]
                                    ); ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $book["penerbit"]
                                    ); ?>

                                </td>


                                <td>

                                    <div class="action-buttons">


                                        <a
                                            href="edit_buku.php?id=<?= urlencode($book["id"]); ?>"
                                            class="btn-edit"
                                        >

                                            <svg viewBox="0 0 24 24">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"></path>
                                            </svg>

                                            EDIT

                                        </a>


                                        <a
                                            href="hapus_buku.php?id=<?= urlencode($book["id"]); ?>"
                                            class="btn-delete"
                                            onclick="return confirm('Apakah Anda yakin ingin menghapus buku ini?');"
                                        >

                                            <svg viewBox="0 0 24 24">
                                                <path d="M3 6h18"></path>
                                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                                <path d="M10 11v6"></path>
                                                <path d="M14 11v6"></path>
                                            </svg>

                                            HAPUS

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="10"
                                class="empty"
                            >

                                Tidak ada data buku
                                yang sesuai dengan
                                pencarian/filter.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- PAGINATION -->

            <?php if ($totalPages > 1): ?>

                <div class="pagination-wrap">


                    <div class="pagination-info">

                        Menampilkan

                        <?= $offset + 1; ?>

                        -

                        <?= min(
                            $offset + $perPage,
                            $totalBooks
                        ); ?>

                        dari

                        <?= $totalBooks; ?>

                        buku

                    </div>


                    <ul class="pagination">


                        <li>

                            <a
                                class="<?= $page <= 1 ? "disabled" : ""; ?>"
                                href="<?= htmlspecialchars(
                                    pageUrl(
                                        max(
                                            1,
                                            $page - 1
                                        )
                                    )
                                ); ?>"
                            >
                                &laquo;
                            </a>

                        </li>


                        <?php

                        $startPage =
                            max(
                                1,
                                $page - 2
                            );

                        $endPage =
                            min(
                                $totalPages,
                                $page + 2
                            );

                        ?>


                        <?php for (
                            $i = $startPage;
                            $i <= $endPage;
                            $i++
                        ): ?>

                            <li>

                                <?php if ($i === $page): ?>

                                    <span class="active">
                                        <?= $i; ?>
                                    </span>

                                <?php else: ?>

                                    <a
                                        href="<?= htmlspecialchars(
                                            pageUrl($i)
                                        ); ?>"
                                    >
                                        <?= $i; ?>
                                    </a>

                                <?php endif; ?>

                            </li>

                        <?php endfor; ?>


                        <li>

                            <a
                                class="<?= $page >= $totalPages ? "disabled" : ""; ?>"
                                href="<?= htmlspecialchars(
                                    pageUrl(
                                        min(
                                            $totalPages,
                                            $page + 1
                                        )
                                    )
                                ); ?>"
                            >
                                &raquo;
                            </a>

                        </li>


                    </ul>

                </div>

            <?php endif; ?>


        </div>

    </section>

</main>


<script>

const menuToggle =
    document.getElementById("menuToggle");

const sidebar =
    document.getElementById("sidebar");

const overlay =
    document.getElementById("overlay");

function setSidebar(open) {

    if (!sidebar || !menuToggle) return;

    sidebar.classList.toggle("open", open);

    if (overlay) {
        overlay.classList.toggle("show", open);
    }

    menuToggle.setAttribute(
        "aria-expanded",
        open ? "true" : "false"
    );

    document.body.style.overflow =
        open ? "hidden" : "";
}

if (menuToggle && sidebar) {

    menuToggle.addEventListener("click", function () {
        setSidebar(!sidebar.classList.contains("open"));
    });

    if (overlay) {
        overlay.addEventListener("click", function () {
            setSidebar(false);
        });
    }

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") setSidebar(false);
    });

    document.querySelectorAll(".menu a").forEach(function (a) {
        a.addEventListener("click", function () {
            if (window.innerWidth <= 900) setSidebar(false);
        });
    });

    window.addEventListener("resize", function () {
        if (window.innerWidth > 900) setSidebar(false);
    });
}

</script>

</body>
</html>