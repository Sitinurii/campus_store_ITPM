
<?php
require_once 'koneksi.php';

// Mengambil semua kategori
$queryKategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

// Mengambil kata pencarian
$cari = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, $_GET['cari']) : '';

// Mengambil produk
$sql = "SELECT produk.*, kategori.nama_kategori
        FROM produk
        LEFT JOIN kategori ON produk.id_kategori = kategori.id_kategori
        WHERE produk.nama_produk LIKE '%$cari%'
        ORDER BY produk.id_produk DESC";

$queryProduk = mysqli_query($koneksi, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk - Campus Store</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .produk-container {
            width: 90%;
            max-width: 1200px;
            margin: 40px auto;
        }

        .produk-header {
            margin-bottom: 30px;
        }

        .produk-header h1 {
            font-size: 32px;
            color: #004741;
        }

        .produk-search {
            display: flex;
            gap: 10px;
            margin: 20px 0;
        }

        .produk-search input {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .produk-search button {
            padding: 12px 22px;
            border: none;
            border-radius: 8px;
            background: #004741;
            color: white;
            cursor: pointer;
        }

        .produk-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
        }

        .produk-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #eee;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .produk-card img {
            width: 100%;
            height: 230px;
            object-fit: cover;
            display: block;
        }

        .produk-info {
            padding: 18px;
        }

        .produk-info h3 {
            margin: 0 0 8px;
            color: #004741;
        }

        .produk-info p {
            margin: 6px 0;
        }

        .produk-harga {
            color: #004741;
            font-weight: bold;
            font-size: 18px;
        }

        .produk-tombol {
            display: inline-block;
            margin-top: 12px;
            padding: 10px 16px;
            background: #004741;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .produk-kosong {
            padding: 30px;
            text-align: center;
            background: #f5f5f5;
            border-radius: 10px;
        }

        @media (max-width: 600px) {
            .produk-search {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<header>
    <nav>
        <a href="index.php">CAMPUS STORE</a>
        <a href="index.php">Beranda</a>
        <a href="produk.php">Produk</a>
        <a href="kategori.php">Kategori</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="login.php">Login</a>
    </nav>
</header>

<main class="produk-container">

    <div class="produk-header">
        <h1>Temukan Koleksi Favorit Kampusmu</h1>
        <p>Berbagai produk dan merchandise resmi Campus Store.</p>
    </div>

    <form method="GET" class="produk-search">
        <input
            type="text"
            name="cari"
            placeholder="Cari nama produk..."
            value="<?php echo htmlspecialchars($cari); ?>"
        >
        <button type="submit">Cari Produk</button>
    </form>

    <div class="produk-grid">

        <?php if (mysqli_num_rows($queryProduk) > 0) { ?>

            <?php while ($produk = mysqli_fetch_assoc($queryProduk)) { ?>

                <?php
                $namaFoto = trim($produk['foto']);

                if ($namaFoto == '') {
                    $foto = 'https://placehold.co/500x400?text=Campus+Store';
                } elseif (preg_match('/^https?:\/\//i', $namaFoto)) {
                    $foto = $namaFoto;
                } else {
                    $foto = 'uploads/' . basename($namaFoto);
                }
                ?>

                <div class="produk-card">

                    <img
                        src="<?php echo htmlspecialchars($foto); ?>"
                        alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>"
                        onerror="this.onerror=null;this.src='https://placehold.co/500x400?text=Foto+Tidak+Tersedia';"
                    >

                    <div class="produk-info">

                        <h3>
                            <?php echo htmlspecialchars($produk['nama_produk']); ?>
                        </h3>

                        <p>
                            <?php echo htmlspecialchars($produk['nama_kategori'] ?? 'Tanpa Kategori'); ?>
                        </p>

                        <p class="produk-harga">
                            Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                        </p>

                        <p>
                            Stok: <?php echo (int)$produk['stok']; ?>
                        </p>

                        <a
                            href="detail_produk.php?id=<?php echo (int)$produk['id_produk']; ?>"
                            class="produk-tombol"
                        >
                            Lihat Detail
                        </a>

                    </div>
                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="produk-kosong">
                <h3>Produk Tidak Ditemukan</h3>
                <p>Belum ada produk yang sesuai dengan pencarian.</p>
            </div>

        <?php } ?>

    </div>

</main>

</body>
</html>
