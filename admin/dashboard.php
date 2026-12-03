<?php

session_start();

require_once __DIR__ . "/../confing/database.php";

// ===============================
// CEK LOGIN ADMIN
// ===============================
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$username = $_SESSION["username"] ?? "Admin";

// ===============================
// HELPER
// ===============================
function ambilData(PDO $pdo, string $sql): array
{
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function siapkanChart(array $rows): array
{
    return [
        "labels" => array_map("strval", array_column($rows, "label")),
        "values" => array_map("intval", array_column($rows, "total")),
    ];
}

function icon(string $nama, string $style = ""): string
{
    static $paths = [
        "book" =>
            '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
             <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',

        "home" =>
            '<path d="M3 11.5 12 4l9 7.5"/>
             <path d="M5.5 10v9.5a1 1 0 0 0 1 1H9a1 1 0 0 0 1-1V15a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v4.5a1 1 0 0 0 1 1h2.5a1 1 0 0 0 1-1V10"/>',

        "folder" =>
            '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',

        "pen" =>
            '<path d="M12 20h9"/>
             <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',

        "cal" =>
            '<rect x="3" y="4" width="18" height="18" rx="2"/>
             <path d="M16 2v4"/>
             <path d="M8 2v4"/>
             <path d="M3 10h18"/>',

        "logout" =>
            '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
             <path d="M16 17l5-5-5-5"/>
             <path d="M21 12H9"/>',

        "menu" =>
            '<path d="M3 6h18"/>
             <path d="M3 12h18"/>
             <path d="M3 18h18"/>',

        "inbox" =>
            '<path d="M22 12h-6l-2 3h-4l-2-3H2"/>
             <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',

        "moon" =>
            '<path d="M21 12.79A9 9 0 1 1 11.21 3
                     7 7 0 0 0 21 12.79z"/>',

        "sun" =>
            '<circle cx="12" cy="12" r="4"/>
             <path d="M12 2v2"/>
             <path d="M12 20v2"/>
             <path d="m4.93 4.93 1.41 1.41"/>
             <path d="m17.66 17.66 1.41 1.41"/>
             <path d="M2 12h2"/>
             <path d="M20 12h2"/>
             <path d="m6.34 17.66-1.41 1.41"/>
             <path d="m19.07 4.93-1.41 1.41"/>',
    ];

    if (!isset($paths[$nama])) {
        return "";
    }

    $s = $style ? ' style="' . htmlspecialchars($style) . '"' : "";

    return '<svg class="icon"
                viewBox="0 0 24 24"
                aria-hidden="true"' . $s . '>'
                . $paths[$nama] .
           '</svg>';
}

// ===============================
// STATISTIK DATA BUKU
// ===============================
$stat = $pdo->query("
    SELECT
        COUNT(*) AS total,
        COUNT(DISTINCT kategori) AS kategori,
        COUNT(DISTINCT penulis) AS penulis,
        MAX(tahun_terbit) AS terbaru
    FROM books
")->fetch(PDO::FETCH_ASSOC);

$totalBuku     = (int) ($stat["total"] ?? 0);
$totalKategori = (int) ($stat["kategori"] ?? 0);
$totalPenulis  = (int) ($stat["penulis"] ?? 0);
$tahunTerbaru  = $stat["terbaru"] ?? null;

// ===============================
// DATA GRAFIK
// ===============================

// Buku per kategori
$kategoriRows = ambilData($pdo, "
    SELECT kategori AS label, COUNT(*) AS total
    FROM books
    WHERE kategori IS NOT NULL
      AND kategori <> ''
    GROUP BY kategori
    ORDER BY total DESC
");

$kategoriTop = array_slice($kategoriRows, 0, 6);

$sisaKategori = array_sum(
    array_column(
        array_slice($kategoriRows, 6),
        "total"
    )
);

if ($sisaKategori > 0) {
    $kategoriTop[] = [
        "label" => "Lainnya",
        "total" => $sisaKategori
    ];
}

// Buku per tahun
$tahunRows = ambilData($pdo, "
    SELECT *
    FROM (
        SELECT
            tahun_terbit AS label,
            COUNT(*) AS total
        FROM books
        WHERE tahun_terbit IS NOT NULL
          AND tahun_terbit > 0
        GROUP BY tahun_terbit
        ORDER BY tahun_terbit DESC
        LIMIT 10
    ) t
    ORDER BY label ASC
");

// Penulis terbanyak
$penulisRows = ambilData($pdo, "
    SELECT
        penulis AS label,
        COUNT(*) AS total
    FROM books
    WHERE penulis IS NOT NULL
      AND penulis <> ''
    GROUP BY penulis
    ORDER BY total DESC, penulis ASC
    LIMIT 5
");

// Penerbit terbanyak
$penerbitRows = ambilData($pdo, "
    SELECT
        penerbit AS label,
        COUNT(*) AS total
    FROM books
    WHERE penerbit IS NOT NULL
      AND penerbit <> ''
    GROUP BY penerbit
    ORDER BY total DESC, penerbit ASC
    LIMIT 5
");

$chartData = [
    "kategori" => siapkanChart($kategoriTop),
    "tahun"    => siapkanChart($tahunRows),
    "penulis"  => siapkanChart($penulisRows),
    "penerbit" => siapkanChart($penerbitRows),
];

$grafik = [
    [
        "chartKategori",
        "Buku per Kategori",
        "Sebaran koleksi berdasarkan kategori"
    ],
    [
        "chartTahun",
        "Buku per Tahun Terbit",
        "10 tahun terbit terakhir yang tercatat"
    ],
    [
        "chartPenulis",
        "Penulis Terbanyak",
        "5 penulis dengan jumlah buku terbanyak"
    ],
    [
        "chartPenerbit",
        "Penerbit Terbanyak",
        "5 penerbit dengan jumlah buku terbanyak"
    ],
];

// ===============================
// DATA BUKU TERBARU
// ===============================
$bukuTerbaru = ambilData($pdo, "
    SELECT
        id,
        kode_buku,
        judul,
        penulis,
        kategori,
        tahun_terbit,
        penerbit
    FROM books
    ORDER BY id DESC
    LIMIT 5
");

// ===============================
// DATA STATISTIK
// ===============================
$statistik = [
    [
        "blue",
        "book",
        "Total Buku",
        number_format($totalBuku)
    ],
    [
        "purple",
        "folder",
        "Jumlah Kategori",
        number_format($totalKategori)
    ],
    [
        "green",
        "pen",
        "Jumlah Penulis",
        number_format($totalPenulis)
    ],
    [
        "orange",
        "cal",
        "Tahun Terbit Terbaru",
        $tahunTerbaru ?: "-"
    ],
];

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="theme-color"
        content="#1e1b4b"
        id="themeColor"
    >

    <meta
        name="description"
        content="Dashboard Admin Perpustakaan - Sistem Informasi Data Buku"
    >

    <title>Dashboard Admin - Perpustakaan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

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

/* =====================================
   RESET & BASE
===================================== */

*,
*::before,
*::after {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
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

    --border: #e6e9f0;
    --bg: #f4f6fb;

    --danger: #e11d48;

    --radius: 16px;

    --shadow-sm:
        0 1px 3px rgba(15, 23, 42, .06);

    --shadow-lg:
        0 16px 40px rgba(30, 27, 75, .14);

    --transition:
        .25s cubic-bezier(.4, 0, .2, 1);
}

html {
    scroll-behavior: smooth;
}

body {
    font-family:
        "Plus Jakarta Sans",
        "Segoe UI",
        system-ui,
        -apple-system,
        Arial,
        sans-serif;

    background:
        var(--bg)
        radial-gradient(
            circle at 0% 0%,
            rgba(79, 70, 229, .05),
            transparent 40%
        )
        fixed;

    color: var(--text);

    line-height: 1.5;

    -webkit-font-smoothing: antialiased;

    transition:
        background .25s ease,
        color .25s ease;
}

a {
    text-decoration: none;
    color: inherit;
}

::selection {
    background: var(--primary-light);
    color: var(--primary-dark);
}

:focus-visible {
    outline: 2px solid var(--primary);
    outline-offset: 2px;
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

.logout .icon {
    width: 17px;
    height: 17px;
}

.stat-icon .icon {
    width: 26px;
    height: 26px;
}

.table-header h2 .icon {
    width: 19px;
    height: 19px;

    margin-right: 4px;

    vertical-align: -4px;

    color: var(--primary);
}

.empty-icon .icon {
    width: 44px;
    height: 44px;

    stroke-width: 1.5;

    color: var(--text-light);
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

/* =====================================
   MAIN & TOPBAR
===================================== */

.main {
    margin-left: 264px;

    min-height: 100vh;
}

.topbar {
    height: 78px;

    background:
        rgba(255, 255, 255, .85);

    backdrop-filter: blur(12px);

    border-bottom:
        1px solid var(--border);

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding:
        0
        32px;

    position: sticky;

    top: 0;

    z-index: 50;

    transition:
        background .25s ease,
        border-color .25s ease;
}

.topbar-left {
    display: flex;

    align-items: center;

    gap: 16px;
}

.topbar-title h1 {
    font-size: 20px;

    font-weight: 800;

    color: var(--text-dark);

    letter-spacing: -.3px;
}

.admin-area {
    display: flex;

    align-items: center;

    gap: 10px;
}

.admin-profile {
    display: flex;

    align-items: center;

    gap: 11px;

    padding:
        6px
        14px
        6px
        6px;

    border-radius: 30px;

    border:
        1px solid var(--border);

    background: #fff;

    transition: all var(--transition);
}

.admin-profile:hover {
    border-color: var(--primary);

    box-shadow:
        0 6px 16px rgba(79, 70, 229, .14);
}

.admin-avatar {
    width: 38px;
    height: 38px;

    border-radius: 50%;

    background:
        linear-gradient(
            135deg,
            var(--primary),
            var(--accent)
        );

    color: #fff;

    display: flex;

    align-items: center;
    justify-content: center;

    font-weight: 700;

    font-size: 15px;

    flex-shrink: 0;

    box-shadow:
        0 3px 8px rgba(79, 70, 229, .35);
}

.admin-info strong {
    display: block;

    font-size: 13px;

    color: var(--text);

    font-weight: 700;
}

.admin-info span {
    display: block;

    font-size: 11px;

    color: var(--text-muted);
}

/* =====================================
   DARK MODE BUTTON
===================================== */

.dark-mode-toggle {
    display: inline-flex;

    align-items: center;
    justify-content: center;

    gap: 7px;

    min-height: 40px;

    padding:
        8px
        12px;

    border:
        1px solid var(--border);

    border-radius: 10px;

    background: #fff;

    color: var(--text);

    cursor: pointer;

    font-family: inherit;

    font-size: 12px;

    font-weight: 700;

    transition: all var(--transition);
}

.dark-mode-toggle:hover {
    border-color: var(--primary);

    color: var(--primary);

    transform: translateY(-1px);
}

/* =====================================
   CONTENT
===================================== */

.content {
    padding:
        28px
        32px
        40px;

    animation:
        fadeIn .45s ease;
}

@keyframes fadeIn {

    from {
        opacity: 0;
        transform: translateY(10px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

.welcome-box {
    background:
        linear-gradient(
            120deg,
            #4338ca 0%,
            #4f46e5 45%,
            #0891b2 100%
        );

    border-radius: 20px;

    padding:
        30px
        32px;

    color: #fff;

    margin-bottom: 28px;

    position: relative;

    overflow: hidden;

    box-shadow:
        0 16px 36px rgba(67, 56, 202, .28);
}

.welcome-box::before,
.welcome-box::after {
    content: "";

    position: absolute;

    border-radius: 50%;

    background:
        rgba(255, 255, 255, .08);
}

.welcome-box::before {
    width: 240px;
    height: 240px;

    right: -80px;
    top: -100px;
}

.welcome-box::after {
    width: 140px;
    height: 140px;

    right: 90px;
    bottom: -80px;
}

.welcome-box h2 {
    font-size: 23px;

    margin-bottom: 6px;

    position: relative;

    z-index: 1;

    font-weight: 800;
}

.welcome-box p {
    color: rgba(255, 255, 255, .88);

    font-size: 14px;

    position: relative;

    z-index: 1;
}

.section-title {
    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 16px;

    flex-wrap: wrap;

    gap: 8px;
}

.section-title h2 {
    font-size: 18px;

    font-weight: 800;

    color: var(--text-dark);

    letter-spacing: -.2px;
}

.section-title span {
    color: var(--text-muted);

    font-size: 12px;

    font-weight: 500;

    background: #fff;

    padding:
        6px
        13px;

    border-radius: 20px;

    border:
        1px solid var(--border);
}

/* =====================================
   STATISTIK
===================================== */

.stats-grid {
    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 18px;

    margin-bottom: 30px;
}

.stat-card {
    background: #fff;

    border-radius: var(--radius);

    padding: 22px;

    border:
        1px solid var(--border);

    display: flex;

    align-items: center;

    gap: 16px;

    transition: all var(--transition);

    position: relative;

    overflow: hidden;
}

.stat-card::before {
    content: "";

    position: absolute;

    top: 0;
    left: 0;
    right: 0;

    height: 3px;

    background:
        linear-gradient(
            90deg,
            var(--primary),
            var(--accent)
        );

    transform: scaleX(0);

    transform-origin: left;

    transition:
        transform var(--transition);
}

.stat-card:hover {
    transform: translateY(-5px);

    box-shadow: var(--shadow-lg);

    border-color: transparent;
}

.stat-card:hover::before {
    transform: scaleX(1);
}

.stat-icon {
    width: 54px;
    height: 54px;

    min-width: 54px;

    border-radius: 14px;

    display: flex;

    align-items: center;
    justify-content: center;

    transition:
        transform var(--transition);
}

.stat-card:hover .stat-icon {
    transform:
        scale(1.08)
        rotate(-4deg);
}

.blue {
    background:
        linear-gradient(
            135deg,
            #e0e7ff,
            #c7d2fe
        );

    color: #4338ca;
}

.purple {
    background:
        linear-gradient(
            135deg,
            #ede9fe,
            #ddd6fe
        );

    color: #7c3aed;
}

.green {
    background:
        linear-gradient(
            135deg,
            #dcfce7,
            #bbf7d0
        );

    color: #16a34a;
}

.orange {
    background:
        linear-gradient(
            135deg,
            #ffedd5,
            #fed7aa
        );

    color: #ea580c;
}

.stat-info small {
    display: block;

    color: var(--text-muted);

    font-size: 12px;

    margin-bottom: 5px;

    font-weight: 600;
}

.stat-info strong {
    display: block;

    color: var(--text-dark);

    font-size: 25px;

    line-height: 1;

    font-weight: 800;

    letter-spacing: -.5px;
}

/* =====================================
   GRAFIK
===================================== */

.charts-grid {
    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 18px;

    margin-bottom: 30px;
}

.chart-card {
    background: #fff;

    border:
        1px solid var(--border);

    border-radius: var(--radius);

    padding:
        20px
        22px
        22px;

    box-shadow: var(--shadow-sm);

    min-width: 0;

    transition:
        background .25s ease,
        border-color .25s ease;
}

.chart-card h3 {
    font-size: 15px;

    font-weight: 800;

    color: var(--text-dark);
}

.chart-card p {
    margin:
        2px
        0
        16px;

    font-size: 12px;

    color: var(--text-muted);
}

.chart-box {
    position: relative;

    height: 280px;
}

.chart-empty {
    display: flex;

    align-items: center;

    justify-content: center;

    height: 100%;

    color: var(--text-light);

    font-size: 13px;

    font-style: italic;
}

/* =====================================
   TABEL
===================================== */

.table-card {
    background: #fff;

    border:
        1px solid var(--border);

    border-radius: var(--radius);

    overflow: hidden;

    box-shadow: var(--shadow-sm);

    transition:
        background .25s ease,
        border-color .25s ease;
}

.table-header {
    padding:
        20px
        22px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    border-bottom:
        1px solid var(--border);

    flex-wrap: wrap;

    gap: 12px;
}

.table-header h2 {
    font-size: 17px;

    font-weight: 800;

    color: var(--text-dark);
}

.table-header a {
    background:
        linear-gradient(
            135deg,
            var(--primary),
            var(--primary-mid)
        );

    color: #fff;

    padding:
        10px
        18px;

    border-radius: 9px;

    font-size: 12px;

    font-weight: 700;

    transition: all var(--transition);

    box-shadow:
        0 4px 10px rgba(79, 70, 229, .3);
}

.table-header a:hover {
    transform: translateY(-2px);

    box-shadow:
        0 8px 18px rgba(79, 70, 229, .42);
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;

    border-collapse: collapse;

    min-width: 720px;
}

thead th {
    background: #f8fafc;

    color: var(--text-muted);

    font-size: 11px;

    font-weight: 700;

    text-align: left;

    padding:
        14px
        20px;

    border-bottom:
        1px solid var(--border);

    text-transform: uppercase;

    letter-spacing: .6px;

    white-space: nowrap;
}

tbody td {
    padding:
        15px
        20px;

    font-size: 13px;

    color: #334155;

    border-bottom:
        1px solid #f1f5f9;

    vertical-align: middle;
}

tbody tr {
    transition:
        background var(--transition);
}

tbody tr:hover {
    background: #f8fafc;
}

tbody tr:last-child td {
    border-bottom: none;
}

.kode {
    font-weight: 700;

    color: var(--primary);

    font-family:
        "Courier New",
        monospace;

    font-size: 12.5px;
}

.category {
    display: inline-block;

    padding:
        5px
        12px;

    border-radius: 20px;

    background: var(--primary-light);

    color: var(--primary-mid);

    font-size: 11px;

    font-weight: 700;

    border:
        1px solid #dbeafe;

    white-space: nowrap;
}

.judul {
    font-weight: 700;

    color: var(--text-dark);
}

.empty {
    text-align: center;

    padding:
        44px
        20px !important;

    color: var(--text-light);

    font-style: italic;
}

.empty-icon {
    display: block;

    margin-bottom: 10px;

    opacity: .6;
}

/* =====================================
   DARK MODE
===================================== */

body.dark-mode {
    --text-dark: #f8fafc;
    --text: #e2e8f0;
    --text-muted: #94a3b8;
    --text-light: #64748b;
    --border: #334155;
    --bg: #0f172a;

    background:
        #0f172a
        radial-gradient(
            circle at 0% 0%,
            rgba(79, 70, 229, .12),
            transparent 40%
        )
        fixed;

    color: #e2e8f0;
}

/* TOPBAR */

body.dark-mode .topbar {
    background:
        rgba(15, 23, 42, .94);

    border-color: #334155;
}

body.dark-mode .topbar-title h1 {
    color: #f8fafc;
}

/* ADMIN */

body.dark-mode .admin-profile {
    background: #1e293b;

    border-color: #334155;
}

body.dark-mode .admin-info strong {
    color: #f8fafc;
}

body.dark-mode .admin-info span {
    color: #94a3b8;
}

/* MENU BUTTON */

body.dark-mode .menu-toggle {
    background: #1e293b;

    border-color: #334155;

    color: #f8fafc;
}

body.dark-mode .menu-toggle:hover {
    background: #334155;
}

/* DARK BUTTON */

body.dark-mode .dark-mode-toggle {
    background: #1e293b;

    border-color: #475569;

    color: #f8fafc;
}

body.dark-mode .dark-mode-toggle:hover {
    background: #334155;

    border-color: #64748b;

    color: #fff;
}

/* SECTION */

body.dark-mode .section-title h2 {
    color: #f8fafc;
}

body.dark-mode .section-title span {
    background: #1e293b;

    color: #94a3b8;

    border-color: #334155;
}

/* STAT CARD */

body.dark-mode .stat-card {
    background: #1e293b;

    border-color: #334155;

    box-shadow:
        0 8px 24px rgba(0, 0, 0, .18);
}

body.dark-mode .stat-card:hover {
    box-shadow:
        0 16px 35px rgba(0, 0, 0, .35);
}

body.dark-mode .stat-info small {
    color: #94a3b8;
}

body.dark-mode .stat-info strong {
    color: #f8fafc;
}

/* STAT ICON */

body.dark-mode .blue {
    background:
        linear-gradient(
            135deg,
            #312e81,
            #3730a3
        );

    color: #c7d2fe;
}

body.dark-mode .purple {
    background:
        linear-gradient(
            135deg,
            #4c1d95,
            #5b21b6
        );

    color: #ddd6fe;
}

body.dark-mode .green {
    background:
        linear-gradient(
            135deg,
            #14532d,
            #166534
        );

    color: #bbf7d0;
}

body.dark-mode .orange {
    background:
        linear-gradient(
            135deg,
            #7c2d12,
            #9a3412
        );

    color: #fed7aa;
}

/* CHART */

body.dark-mode .chart-card {
    background: #1e293b;

    border-color: #334155;

    box-shadow:
        0 8px 24px rgba(0, 0, 0, .18);
}

body.dark-mode .chart-card h3 {
    color: #f8fafc;
}

body.dark-mode .chart-card p {
    color: #94a3b8;
}

body.dark-mode .chart-empty {
    color: #64748b;
}

/* TABLE */

body.dark-mode .table-card {
    background: #1e293b;

    border-color: #334155;

    box-shadow:
        0 8px 24px rgba(0, 0, 0, .18);
}

body.dark-mode .table-header {
    border-color: #334155;
}

body.dark-mode .table-header h2 {
    color: #f8fafc;
}

body.dark-mode thead th {
    background: #0f172a;

    color: #94a3b8;

    border-color: #334155;
}

body.dark-mode tbody td {
    color: #cbd5e1;

    border-color: #334155;
}

body.dark-mode tbody tr:hover {
    background: #273449;
}

body.dark-mode .kode {
    color: #a5b4fc;
}

body.dark-mode .judul {
    color: #f8fafc;
}

body.dark-mode .category {
    background: #312e81;

    color: #c7d2fe;

    border-color: #4338ca;
}

body.dark-mode .empty {
    color: #64748b;
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 1100px) {

    .stats-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }

}

@media (max-width: 900px) {

    .menu-toggle {
        display: flex;
    }

    .sidebar {
        transform: translateX(-100%);
    }

    .sidebar.open {
        transform: none;
    }

    .main {
        margin-left: 0;
    }

    .topbar {
        padding:
            0
            20px;
    }

    .content {
        padding: 20px;
    }

    .charts-grid {
        grid-template-columns: 1fr;
    }

    .chart-box {
        height: 260px;
    }

}

@media (max-width: 600px) {

    .stats-grid {
        grid-template-columns: 1fr;

        gap: 14px;
    }

    .admin-info {
        display: none;
    }

    .admin-profile {
        padding: 4px;
    }

    .topbar-title h1 {
        font-size: 17px;
    }

    .welcome-box {
        padding: 22px;
    }

    .welcome-box h2 {
        font-size: 19px;
    }

    .welcome-box p {
        font-size: 13px;
    }

    .content {
        padding: 16px;
    }

    .section-title h2 {
        font-size: 16px;
    }

    .dark-mode-toggle span {
        display: none;
    }

    .dark-mode-toggle {
        width: 40px;
        height: 40px;

        padding: 0;

        margin-right: 2px;
    }

}

@media (prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {
        animation: none !important;

        transition: none !important;
    }

}

</style>

</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <div class="brand">

        <div class="brand-icon">
            <?= icon("book") ?>
        </div>

        <div class="brand-text">

            <h2>Perpustakaan</h2>

            <span>Admin Panel</span>

        </div>

    </div>

    <div class="menu-title">
        Menu Utama
    </div>

    <ul class="menu">

        <li>
            <a
                href="dashboard.php"
                class="active"
                aria-current="page"
            >
                <?= icon("home") ?>
                <span>Dashboard</span>
            </a>
        </li>

        <li>
            <a href="books.php">
                <?= icon("book") ?>
                <span>Data Buku</span>
            </a>
        </li>

    </ul>

    <div class="sidebar-bottom">

        <a
            href="../auth/logout.php"
            class="logout"
        >
            <?= icon("logout") ?>
            <span>Logout</span>
        </a>

    </div>

</aside>

<div
    class="overlay"
    id="overlay"
></div>

<!-- MAIN -->

<main class="main">

    <header class="topbar">

        <div class="topbar-left">

            <button
                class="menu-toggle"
                id="menuToggle"
                type="button"
                aria-label="Buka menu"
                aria-controls="sidebar"
                aria-expanded="false"
            >
                <?= icon("menu") ?>
            </button>

            <div class="topbar-title">

                <h1>Dashboard</h1>

            </div>

        </div>

        <div class="admin-area">

            <!-- DARK MODE -->

            <button
                class="dark-mode-toggle"
                id="darkModeToggle"
                type="button"
                aria-label="Aktifkan mode gelap"
                title="Aktifkan mode gelap"
            >
                <?= icon("moon") ?>
                <span>Dark Mode</span>
            </button>

            <!-- ADMIN -->

            <div class="admin-profile">

                <div class="admin-avatar">

                    <?= htmlspecialchars(
                        strtoupper(
                            mb_substr(
                                $username,
                                0,
                                1
                            )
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

        </div>

    </header>

    <section class="content">

        <!-- WELCOME -->

        <div class="welcome-box">

            <h2>
                Selamat Datang,
                <?= htmlspecialchars($username); ?>! 👋
            </h2>

            <p>
                Kelola data buku perpustakaan
                melalui dashboard admin.
            </p>

        </div>

        <!-- STATISTIK -->

        <div class="section-title">

            <h2>
                Statistik Perpustakaan
            </h2>

            <span>
                Data dari database
            </span>

        </div>

        <div class="stats-grid">

            <?php foreach (
                $statistik
                as [$warna, $ikon, $label, $nilai]
            ): ?>

                <div class="stat-card">

                    <div class="stat-icon <?= $warna ?>">

                        <?= icon($ikon) ?>

                    </div>

                    <div class="stat-info">

                        <small>
                            <?= htmlspecialchars($label); ?>
                        </small>

                        <strong>
                            <?= htmlspecialchars((string) $nilai); ?>
                        </strong>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- GRAFIK -->

        <div class="section-title">

            <h2>
                Grafik Perpustakaan
            </h2>

            <span>
                Ringkasan visual koleksi buku
            </span>

        </div>

        <div class="charts-grid">

            <?php foreach (
                $grafik
                as [$id, $judul, $keterangan]
            ): ?>

                <div class="chart-card">

                    <h3>
                        <?= htmlspecialchars($judul); ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($keterangan); ?>
                    </p>

                    <div class="chart-box">

                        <canvas
                            id="<?= htmlspecialchars($id); ?>"
                            role="img"
                            aria-label="<?= htmlspecialchars($judul); ?>"
                        ></canvas>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- DATA BUKU TERBARU -->

        <div class="table-card">

            <div class="table-header">

                <h2>

                    <?= icon("book") ?>

                    Data Buku Terbaru

                </h2>

                <a href="books.php">
                    Lihat Semua →
                </a>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>Kode</th>

                            <th>Judul</th>

                            <th>Penulis</th>

                            <th>Kategori</th>

                            <th>Tahun</th>

                            <th>Penerbit</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($bukuTerbaru): ?>

                            <?php foreach (
                                $bukuTerbaru
                                as $buku
                            ): ?>

                                <tr>

                                    <td class="kode">

                                        <?= htmlspecialchars(
                                            $buku["kode_buku"] ?? "-"
                                        ); ?>

                                    </td>

                                    <td class="judul">

                                        <?= htmlspecialchars(
                                            $buku["judul"] ?? "-"
                                        ); ?>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            $buku["penulis"] ?? "-"
                                        ); ?>

                                    </td>

                                    <td>

                                        <span class="category">

                                            <?= htmlspecialchars(
                                                $buku["kategori"] ?? "-"
                                            ); ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            $buku["tahun_terbit"] ?? "-"
                                        ); ?>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            $buku["penerbit"] ?? "-"
                                        ); ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="6"
                                    class="empty"
                                >

                                    <span class="empty-icon">

                                        <?= icon("inbox") ?>

                                    </span>

                                    Belum ada data buku.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </section>

</main>

<!-- CHART.JS -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<script>

/* =====================================
   DATA CHART DARI PHP
===================================== */

const chartData = <?= json_encode(
    $chartData,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_UNESCAPED_UNICODE
); ?>;

/* =====================================
   SIDEBAR MOBILE
===================================== */

const menuToggle =
    document.getElementById("menuToggle");

const sidebar =
    document.getElementById("sidebar");

const overlay =
    document.getElementById("overlay");

function setSidebar(buka) {

    sidebar.classList.toggle(
        "open",
        buka
    );

    overlay.classList.toggle(
        "show",
        buka
    );

    menuToggle.setAttribute(
        "aria-expanded",
        buka ? "true" : "false"
    );

    document.body.style.overflow =
        buka ? "hidden" : "";

}

menuToggle.addEventListener(
    "click",
    function () {

        setSidebar(
            !sidebar.classList.contains("open")
        );

    }
);

overlay.addEventListener(
    "click",
    function () {

        setSidebar(false);

    }
);

document.addEventListener(
    "keydown",
    function (e) {

        if (e.key === "Escape") {
            setSidebar(false);
        }

    }
);

document.querySelectorAll(".menu a")
    .forEach(function (a) {

        a.addEventListener(
            "click",
            function () {

                if (window.innerWidth <= 900) {
                    setSidebar(false);
                }

            }
        );

    });

window.addEventListener(
    "resize",
    function () {

        if (window.innerWidth > 900) {
            setSidebar(false);
        }

    }
);

/* =====================================
   DARK MODE
===================================== */

const darkModeToggle =
    document.getElementById("darkModeToggle");

const themeColor =
    document.getElementById("themeColor");

function isDarkMode() {

    return document.body.classList.contains(
        "dark-mode"
    );

}

function updateThemeColor() {

    if (!themeColor) {
        return;
    }

    themeColor.setAttribute(
        "content",
        isDarkMode()
            ? "#0f172a"
            : "#1e1b4b"
    );

}

function updateDarkModeButton() {

    if (!darkModeToggle) {
        return;
    }

    if (isDarkMode()) {

        darkModeToggle.innerHTML =
            `<?= icon("sun") ?>
             <span>Light Mode</span>`;

        darkModeToggle.setAttribute(
            "aria-label",
            "Aktifkan mode terang"
        );

        darkModeToggle.setAttribute(
            "title",
            "Aktifkan mode terang"
        );

    } else {

        darkModeToggle.innerHTML =
            `<?= icon("moon") ?>
             <span>Dark Mode</span>`;

        darkModeToggle.setAttribute(
            "aria-label",
            "Aktifkan mode gelap"
        );

        darkModeToggle.setAttribute(
            "title",
            "Aktifkan mode gelap"
        );

    }

    updateThemeColor();

}

function simpanDarkMode() {

    localStorage.setItem(
        "dashboardDarkMode",
        isDarkMode()
            ? "true"
            : "false"
    );

}

function loadDarkMode() {

    const savedMode =
        localStorage.getItem(
            "dashboardDarkMode"
        );

    if (savedMode === "true") {

        document.body.classList.add(
            "dark-mode"
        );

    } else {

        document.body.classList.remove(
            "dark-mode"
        );

    }

    updateDarkModeButton();

}

loadDarkMode();

/* =====================================
   GRAFIK
===================================== */

const palette = [
    "#4f46e5",
    "#06b6d4",
    "#10b981",
    "#f59e0b",
    "#e11d48",
    "#7c3aed",
    "#94a3b8"
];

const charts = [];

function kosong(id) {

    const canvas =
        document.getElementById(id);

    if (!canvas) {
        return;
    }

    const parent =
        canvas.parentElement;

    parent.innerHTML =
        '<div class="chart-empty">' +
        'Belum ada data untuk ditampilkan.' +
        '</div>';

}

function chartTextColor() {

    return isDarkMode()
        ? "#cbd5e1"
        : "#64748b";

}

function chartGridColor() {

    return isDarkMode()
        ? "#334155"
        : "#eef1f6";

}

function updateChartTheme() {

    if (!window.Chart) {
        return;
    }

    Chart.defaults.color =
        chartTextColor();

    charts.forEach(function (chart) {

        if (!chart) {
            return;
        }

        chart.options.color =
            chartTextColor();

        if (
            chart.options.plugins &&
            chart.options.plugins.legend &&
            chart.options.plugins.legend.labels
        ) {

            chart.options.plugins.legend.labels.color =
                chartTextColor();

        }

        if (chart.options.scales) {

            Object.values(
                chart.options.scales
            ).forEach(function (scale) {

                if (scale.ticks) {

                    scale.ticks.color =
                        chartTextColor();

                }

                if (scale.grid) {

                    scale.grid.color =
                        chartGridColor();

                }

            });

        }

        if (
            chart.data &&
            chart.data.datasets
        ) {

            chart.data.datasets.forEach(
                function (dataset) {

                    if (
                        Array.isArray(
                            dataset.borderColor
                        )
                    ) {
                        return;
                    }

                    if (
                        chart.config.type ===
                        "doughnut"
                    ) {

                        dataset.borderColor =
                            isDarkMode()
                                ? "#1e293b"
                                : "#ffffff";

                    }

                }
            );

        }

        chart.update();

    });

}

if (window.Chart) {

    Chart.defaults.font.family =
        '"Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif';

    Chart.defaults.font.size = 12;

    Chart.defaults.color =
        chartTextColor();

    const tooltip = {

        callbacks: {

            label: function (c) {

                return " " +
                    c.raw +
                    " buku";

            }

        }

    };

    const sumbuAngka = {

        beginAtZero: true,

        ticks: {
            precision: 0,
            color: chartTextColor()
        },

        grid: {
            color: chartGridColor()
        },

        border: {
            display: false
        }

    };

    const dasar = {

        responsive: true,

        maintainAspectRatio: false

    };

    function buat(
        id,
        data,
        config
    ) {

        const canvas =
            document.getElementById(id);

        if (!canvas) {
            return;
        }

        if (
            !data ||
            !data.labels ||
            !data.labels.length
        ) {

            kosong(id);

            return;

        }

        const chart =
            new Chart(
                canvas,
                config
            );

        charts.push(chart);

    }

    /* ==========================
       CHART KATEGORI
    ========================== */

    const k =
        chartData.kategori;

    buat(
        "chartKategori",
        k,
        {

            type: "doughnut",

            data: {

                labels: k.labels,

                datasets: [

                    {

                        data: k.values,

                        backgroundColor:
                            palette,

                        borderColor:
                            isDarkMode()
                                ? "#1e293b"
                                : "#ffffff",

                        borderWidth: 3

                    }

                ]

            },

            options: {

                ...dasar,

                cutout: "62%",

                plugins: {

                    tooltip,

                    legend: {

                        position: "bottom",

                        labels: {

                            color:
                                chartTextColor(),

                            usePointStyle: true,

                            boxWidth: 8,

                            padding: 14

                        }

                    }

                }

            }

        }
    );

    /* ==========================
       CHART TAHUN
    ========================== */

    const t =
        chartData.tahun;

    buat(
        "chartTahun",
        t,
        {

            type: "bar",

            data: {

                labels: t.labels,

                datasets: [

                    {

                        data: t.values,

                        backgroundColor:
                            "#4f46e5",

                        hoverBackgroundColor:
                            "#4338ca",

                        borderRadius: 6,

                        maxBarThickness: 36

                    }

                ]

            },

            options: {

                ...dasar,

                plugins: {

                    tooltip,

                    legend: {
                        display: false
                    }

                },

                scales: {

                    x: {

                        ticks: {
                            color:
                                chartTextColor()
                        },

                        grid: {
                            display: false
                        }

                    },

                    y: sumbuAngka

                }

            }

        }
    );

    /* ==========================
       CHART PENULIS & PENERBIT
    ========================== */

    [
        [
            "chartPenulis",
            chartData.penulis,
            "#06b6d4"
        ],

        [
            "chartPenerbit",
            chartData.penerbit,
            "#10b981"
        ]

    ].forEach(
        function ([id, data, warna]) {

            buat(
                id,
                data,
                {

                    type: "bar",

                    data: {

                        labels:
                            data.labels,

                        datasets: [

                            {

                                data:
                                    data.values,

                                backgroundColor:
                                    warna,

                                borderRadius: 6,

                                maxBarThickness: 26

                            }

                        ]

                    },

                    options: {

                        ...dasar,

                        indexAxis: "y",

                        plugins: {

                            tooltip,

                            legend: {
                                display: false
                            }

                        },

                        scales: {

                            x: sumbuAngka,

                            y: {

                                ticks: {
                                    color:
                                        chartTextColor()
                                },

                                grid: {
                                    display: false
                                }

                            }

                        }

                    }

                }
            );

        }
    );

}

/* =====================================
   EVENT DARK MODE
===================================== */

if (darkModeToggle) {

    darkModeToggle.addEventListener(
        "click",
        function () {

            document.body.classList.toggle(
                "dark-mode"
            );

            simpanDarkMode();

            updateDarkModeButton();

            updateChartTheme();

        }
    );

}

</script>

</body>

</html>