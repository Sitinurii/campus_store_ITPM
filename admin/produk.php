
<?php
session_start();
require_once "../koneksi.php";

// Cek hak akses admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

// Pencarian produk
$keyword = "";

if (isset($_GET['cari'])) {
    $keyword = trim($_GET['cari']);
}

$sql = "SELECT produk.*, kategori.nama_kategori
        FROM produk
        LEFT JOIN kategori
        ON produk.id_kategori = kategori.id_kategori";

if ($keyword != "") {
    $sql .= " WHERE produk.nama_produk LIKE ?";
}

$sql .= " ORDER BY produk.id_produk DESC";

$stmt = $koneksi->prepare($sql);

if ($keyword != "") {
    $cari = "%" . $keyword . "%";
    $stmt->bind_param("s", $cari);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Campus Store</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f6;
            color: #333;
        }

        .sidebar {
            width: 230px;
            height: 100vh;
            background: #004741;
            position: fixed;
            padding: 25px 15px;
            color: white;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 35px;
            font-size: 23px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px 15px;
            margin-bottom: 8px;
            border-radius: 6px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #17645c;
        }

        .main {
            margin-left: 230px;
            padding: 30px;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            color: #004741;
            margin-bottom: 8px;
        }

        .header p {
            color: #777;
        }

        .content {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .search-form {
            display: flex;
            gap: 8px;
        }

        .search-form input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 230px;
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            color: white;
            cursor: pointer;
            font-size: 13px;
        }

        .btn-search {
            background: #17645c;
        }

        .btn-add {
            background: #004741;
        }

        .btn-edit {
            background: #e0a52b;
            display: inline-block;
        }

        .btn-delete {
            background: #dc3545;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 14px;
        }

        th {
            background: #004741;
            color: white;
        }

        tr:hover {
            background: #f8fafa;
        }

        .foto {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 6px;
        }

        .status {
            padding: 5px 9px;
            border-radius: 15px;
            font-size: 12px;
            background: #e2f4e9;
            color: #21834a;
        }

        .aksi {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .pesan {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 5px;
            background: #e2f4e9;
            color: #21834a;
        }

        .pesan.error {
            background: #fbe5e5;
            color: #b02a37;
        }

        @media (max-width: 800px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 15px;
                overflow-x: auto;
            }

            .content {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>CAMPUS STORE</h2>

    <a href="index.php">Dashboard</a>
    <a href="produk.php" class="active">Kelola Produk</a>
    <a href="produk_tambah.php">Tambah Produk</a>
    <a href="../index.php">Lihat Website</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <div class="header">
        <h1>Kelola Produk</h1>
        <p>Kelola seluruh produk yang tersedia di Campus Store.</p>
    </div>

    <div class="content">

        <?php if (isset($_GET['pesan'])): ?>

            <?php if ($_GET['pesan'] == 'hapus_berhasil'): ?>
                <div class="pesan">
                    Produk berhasil dihapus.
                </div>

            <?php elseif ($_GET['pesan'] == 'edit_berhasil'): ?>
                <div class="pesan">
                    Produk berhasil diperbarui.
                </div>

            <?php elseif ($_GET['pesan'] == 'gagal_hapus'): ?>
                <div class="pesan error">
                    Produk gagal dihapus. Periksa apakah produk masih terhubung dengan data pesanan.
                </div>

            <?php elseif ($_GET['pesan'] == 'produk_tidak_ditemukan'): ?>
                <div class="pesan error">
                    Produk tidak ditemukan.
                </div>

            <?php elseif ($_GET['pesan'] == 'id_tidak_valid'): ?>
                <div class="pesan error">
                    ID produk tidak valid.
                </div>
            <?php endif; ?>

        <?php endif; ?>

        <div class="top-bar">

            <form method="GET" class="search-form">
                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nama produk..."
                    value="<?php echo htmlspecialchars($keyword); ?>"
                >

                <button type="submit" class="btn btn-search">
                    Cari
                </button>
            </form>

            <a href="produk_tambah.php" class="btn btn-add">
                + Tambah Produk
            </a>

        </div>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Foto</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php
            $no = 1;

            if ($result->num_rows > 0):
                while ($produk = $result->fetch_assoc()):

                    $namaFoto = $produk['foto'] ?? '';

                    if (
                        strpos($namaFoto, 'http://') === 0 ||
                        strpos($namaFoto, 'https://') === 0
                    ) {
                        $foto = $namaFoto;
                    } else {
                        $foto = "../uploads/" . basename($namaFoto);
                    }
            ?>

                <tr>
                    <td><?php echo $no++; ?></td>

                    <td>
                        <?php if (!empty($namaFoto)): ?>
                            <img
                                src="<?php echo htmlspecialchars($foto); ?>"
                                class="foto"
                                alt="Foto produk"
                            >
                        <?php else: ?>
                            Tidak ada foto
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($produk['nama_produk']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($produk['nama_kategori'] ?? '-'); ?>
                    </td>

                    <td>
                        Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($produk['stok']); ?>
                    </td>

                    <td>
                        <span class="status">
                            <?php echo htmlspecialchars($produk['status']); ?>
                        </span>
                    </td>

                    <td>
                        <div class="aksi">

                            <a
                                href="produk_edit.php?id=<?php echo $produk['id_produk']; ?>"
                                class="btn btn-edit"
                            >
                                Edit
                            </a>

                            <form
                                action="produk_hapus.php"
                                method="POST"
                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk ini?');"
                            >
                                <input
                                    type="hidden"
                                    name="id_produk"
                                    value="<?php echo $produk['id_produk']; ?>"
                                >

                                <button type="submit" class="btn btn-delete">
                                    Hapus
                                </button>
                            </form>

                        </div>
                    </td>
                </tr>

            <?php
                endwhile;
            else:
            ?>

                <tr>
                    <td colspan="8" style="text-align:center;">
                        Produk tidak ditemukan.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
