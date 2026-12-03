<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Buku - Fetch API</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }

        h1 {
            margin-top: 0;
            text-align: center;
            color: #2563eb;
        }

        .description {
            text-align: center;
            color: #64748b;
            margin-bottom: 25px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }

        th {
            background: #2563eb;
            color: white;
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }

        td {
            padding: 10px;
            border: 1px solid #ddd;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        tbody tr:hover {
            background: #eff6ff;
        }

        .center {
            text-align: center;
        }

        #loading {
            text-align: center;
            padding: 20px;
            color: #2563eb;
        }

        #error {
            display: none;
            padding: 15px;
            margin-bottom: 20px;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 8px;
            text-align: center;
        }
    </style>
</head>

<body>

    <div class="container">

        <h1>📚 Data Buku Perpustakaan</h1>

        <p class="description">
            Data ditampilkan menggunakan JavaScript Fetch API
        </p>

        <div id="error"></div>

        <div id="loading">
            ⏳ Memuat data buku...
        </div>

        <div class="table-wrapper">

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

                <tbody id="data-buku">
                    <!-- Data dari API akan masuk di sini -->
                </tbody>

            </table>

        </div>

    </div>


    <script>

        // URL API
        const apiURL = "http://localhost/perpus/data_json.php";

        // Ambil data dari API menggunakan Fetch
        fetch(apiURL)

            // Ubah response menjadi JSON
            .then(response => {

                if (!response.ok) {
                    throw new Error("Gagal mengambil data dari API");
                }

                return response.json();

            })

            // Tampilkan data ke tabel
            .then(data => {

                const tbody = document.getElementById("data-buku");

                const loading = document.getElementById("loading");

                loading.style.display = "none";

                // Cek apakah data tersedia
                if (data.length === 0) {

                    tbody.innerHTML = `
                        <tr>
                            <td colspan="8" class="center">
                                Tidak ada data buku.
                            </td>
                        </tr>
                    `;

                    return;
                }

                // Masukkan data ke tabel
                data.forEach((book, index) => {

                    const row = document.createElement("tr");

                    row.innerHTML = `
                        <td class="center">
                            ${index + 1}
                        </td>

                        <td class="center">
                            ${book.id}
                        </td>

                        <td>
                            ${book.kode_buku}
                        </td>

                        <td>
                            ${book.judul}
                        </td>

                        <td>
                            ${book.penulis}
                        </td>

                        <td>
                            ${book.kategori}
                        </td>

                        <td class="center">
                            ${book.tahun_terbit}
                        </td>

                        <td>
                            ${book.penerbit}
                        </td>
                    `;

                    tbody.appendChild(row);

                });

            })

            // Menangani error
            .catch(error => {

                document.getElementById("loading").style.display = "none";

                const errorBox = document.getElementById("error");

                errorBox.style.display = "block";

                errorBox.innerHTML =
                    "❌ Terjadi kesalahan: " + error.message;

                console.error(error);

            });

    </script>

</body>

</html>