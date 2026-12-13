
<?php
session_start();
require_once "../koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$queryProduk = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM produk");
$dataProduk = mysqli_fetch_assoc($queryProduk);

$queryKategori = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kategori");
$dataKategori = mysqli_fetch_assoc($queryKategori);

$queryPesanan = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pesanan");
$dataPesanan = mysqli_fetch_assoc($queryPesanan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Campus Store</title>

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
            margin-bottom: 35px;
        }

        .header h1 {
            color: #004741;
            margin: 0;
        }

        .header a {
            color: #004741;
            text-decoration: none;
            font-weight: bold;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .card h3 {
            color: #777;
            font-size: 15px;
            font-weight: normal;
        }

        .card h2 {
            color: #004741;
            font-size: 32px;
            margin-bottom: 0;
        }

        .welcome {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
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
        }
    </style>
</head>

<body>

<div class="sidebar">

    <h2>CAMPUS STORE</h2>
    <p>ADMINISTRATION PANEL</p>

    <a href="index.php" class="aktif">Dashboard</a>
    <a href="produk.php">Kelola Produk</a>
    <a href="produk_tambah.php">Tambah Produk</a>
    <a href="pembayaran.php">Verifikasi Pembayaran</a>
    <a href="pesanan.php">Kelola Pesanan</a>
    <a href="../index.php">Lihat Website</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="content">

    <div class="header">
        <h1>Dashboard Admin</h1>
        <span>Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?></span>
    </div>

    <div class="welcome">
        <h2>Selamat Datang di Admin Campus Store</h2>
        <p>
            Kelola produk, kategori, pembayaran, dan pesanan Campus Store
            melalui halaman administrasi ini.
        </p>
    </div>

    <div class="cards">

        <div class="card">
            <h3>Total Produk</h3>
            <h2><?php echo $dataProduk['total']; ?></h2>
        </div>

        <div class="card">
            <h3>Total Kategori</h3>
            <h2><?php echo $dataKategori['total']; ?></h2>
        </div>

        <div class="card">
            <h3>Total Pesanan</h3>
            <h2><?php echo $dataPesanan['total']; ?></h2>
        </div>

    </div>

</div>

</body>
</html>
