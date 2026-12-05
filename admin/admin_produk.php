
<?php
session_start();
require_once "../koneksi.php";

// Memastikan hanya admin yang bisa masuk
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = "";

// Proses hapus produk
if (isset($_POST['hapus'])) {

    $id_produk = (int) $_POST['id_produk'];

    // Mengambil nama foto produk
    $stmtFoto = mysqli_prepare(
        $koneksi,
        "SELECT foto FROM produk WHERE id_produk = ?"
    );

    mysqli_stmt_bind_param($stmtFoto, "i", $id_produk);
    mysqli_stmt_execute($stmtFoto);

    $hasilFoto = mysqli_stmt_get_result($stmtFoto);
    $dataFoto = mysqli_fetch_assoc($hasilFoto);

    mysqli_stmt_close($stmtFoto);

    if ($dataFoto) {

        $stmtHapus = mysqli_prepare(
            $koneksi,
            "DELETE FROM produk WHERE id_produk = ?"
        );

        mysqli_stmt_bind_param($stmtHapus, "i", $id_produk);

        if (mysqli_stmt_execute($stmtHapus)) {

            // Hapus file foto jika tidak digunakan produk lain
            $namaFoto = basename($dataFoto['foto']);

            if ($namaFoto != '') {

                $stmtCekFoto = mysqli_prepare(
                    $koneksi,
                    "SELECT COUNT(*) AS jumlah FROM produk WHERE foto = ?"
                );

                mysqli_stmt_bind_param($stmtCekFoto, "s", $namaFoto);
                mysqli_stmt_execute($stmtCekFoto);

                $hasilCekFoto = mysqli_stmt_get_result($stmtCekFoto);
                $cekFoto = mysqli_fetch_assoc($hasilCekFoto);

                mysqli_stmt_close($stmtCekFoto);

                if ($cekFoto['jumlah'] == 0) {
                    $lokasiFoto = "../uploads/" . $namaFoto;

                    if (is_file($lokasiFoto)) {
                        unlink($lokasiFoto);
                    }
                }
            }

            $pesan = "Produk berhasil dihapus.";

        } else {

            $pesan = "Produk tidak dapat dihapus. Produk mungkin sudah digunakan dalam pesanan atau keranjang.";
        }

        mysqli_stmt_close($stmtHapus);

    } else {

        $pesan = "Produk tidak ditemukan.";
    }
}

// Pencarian produk
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';

$sql = "SELECT produk.*, kategori.nama_kategori
        FROM produk
        LEFT JOIN kategori
        ON produk.id_kategori = kategori.id_kategori
        WHERE produk.nama_produk LIKE ?
        ORDER BY produk.id_produk DESC";

$stmt = mysqli_prepare($koneksi, $sql);

$kataCari = "%" . $cari . "%";

mysqli_stmt_bind_param($stmt, "s", $kataCari);
mysqli_stmt_execute($stmt);

$queryProduk = mysqli_stmt_get_result($stmt);
$jumlahProduk = mysqli_num_rows($queryProduk);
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
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f7f6;
            color: #333;
        }

        .sidebar {
            width: 240px;
            height: 100vh;
            background: #004741;
            color: white;
            position: fixed;
            padding: 30px 20px;
        }

        .sidebar h2 {
            margin-top: 0;
            font-size: 22px;
        }

        .sidebar p {
            color: #cbdad6;
            font-size: 13px;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px 15px;
            margin-bottom: 8px;
            border-radius: 7px;
        }

        .sidebar a:hover,
        .sidebar a.aktif {
            background: #17645c;
        }

        .content {
            margin-left: 240px;
            padding: 35px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .header h1 {
            color: #004741;
            margin: 0;
        }

        .btn {
            display: inline-block;
            padding: 11px 17px;
            background: #004741;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 13px;
        }

        .btn:hover {
            background: #17645c;
        }

        .search-box {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-box input {
            width: 300px;
            max-width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 7px;
        }

        .table-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 13px 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #f0f5f3;
            color: #004741;
        }

        .foto-produk {
            width: 65px;
            height: 65px;
            object-fit: contain;
            background: #f5f5f5;
            border-radius: 7px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: #d9f3e3;
            color: #176b3a;
            font-size: 12px;
        }

        .status-habis {
            background: #f8d7da;
            color: #842029;
        }

        .btn-hapus {
            background: #c0392b;
        }

        .btn-hapus:hover {
            background: #962d22;
        }

        .pesan {
            padding: 13px;
            background: #d9f3e3;
            color: #176b3a;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .kosong {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        .jumlah {
            color: #777;
            font-size: 14px;
            margin-bottom: 15px;
        }

        @media (max-width: 700px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .content {
                margin-left: 0;
                padding: 20px;
            }

            .search-box {
                flex-wrap: wrap;
            }

            .search-box input {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">

    <h2>CAMPUS STORE</h2>
    <p>ADMINISTRATION PANEL</p>

    <a href="index.php">Dashboard</a>
    <a href="produk.php" class="aktif">Kelola Produk</a>
    <a href="produk_tambah.php">Tambah Produk</a>
    <a href="../index.php">Lihat Website</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="content">

    <div class="header">
        <h1>Kelola Produk</h1>

        <a href="produk_tambah.php" class="btn">
            + Tambah Produk
        </a>
    </div>

    <?php if ($pesan != "") { ?>
        <div class="pesan">
            <?php echo htmlspecialchars($pesan); ?>
        </div>
    <?php } ?>

    <form method="GET" class="search-box">

        <input
            type="text"
            name="cari"
            placeholder="Cari nama produk..."
            value="<?php echo htmlspecialchars($cari); ?>"
        >

        <button type="submit" class="btn">
            Cari
        </button>

        <a href="produk.php" class="btn">
            Reset
        </a>

    </form>

    <p class="jumlah">
        Menampilkan <?php echo $jumlahProduk; ?> produk.
    </p>

    <div class="table-box">

        <?php if ($jumlahProduk > 0) { ?>

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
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

                    while ($produk = mysqli_fetch_assoc($queryProduk)) {

                        $namaFoto = trim($produk['foto']);

                        if ($namaFoto == '') {
                            $foto = "https://placehold.co/200x200?text=No+Image";
                        } elseif (preg_match('/^https?:\/\//i', $namaFoto)) {
                            $foto = $namaFoto;
                        } else {
                            $foto = "../uploads/" . basename($namaFoto);
                        }

                        $status = $produk['status'];
                    ?>

                        <tr>

                            <td><?php echo $no++; ?></td>

                            <td>
                                <img
                                    src="<?php echo htmlspecialchars($foto); ?>"
                                    class="foto-produk"
                                    alt="Foto produk"
                                >
                            </td>

                            <td>
                                <?php echo htmlspecialchars($produk['nama_produk']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($produk['nama_kategori'] ?? 'Tanpa Kategori'); ?>
                            </td>

                            <td>
                                Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                            </td>

                            <td>
                                <?php echo (int) $produk['stok']; ?>
                            </td>

                            <td>
                                <?php if ($status == 'tersedia') { ?>
                                    <span class="status">Tersedia</span>
                                <?php } else { ?>
                                    <span class="status status-habis">Habis</span>
                                <?php } ?>
                            </td>

                            <td>

                                <a
                                    href="produk_edit.php?id=<?php echo (int) $produk['id_produk']; ?>"
                                    class="btn"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    style="display:inline;"
                                    onsubmit="return confirm('Yakin ingin menghapus produk ini?');"
                                >

                                    <input
                                        type="hidden"
                                        name="id_produk"
                                        value="<?php echo (int) $produk['id_produk']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="hapus"
                                        class="btn btn-hapus"
                                    >
                                        Hapus
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        <?php } else { ?>

            <div class="kosong">
                <h3>Produk Belum Ditemukan</h3>
                <p>Belum ada produk atau pencarian tidak menemukan hasil.</p>

                <a href="produk_tambah.php" class="btn">
                    Tambah Produk
                </a>
            </div>

        <?php } ?>

    </div>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
