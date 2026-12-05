
<?php
require_once 'koneksi.php';

// Mengambil semua kategori
$queryKategori = mysqli_query(
    $koneksi,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

// Mengecek kategori yang dipilih
$id_kategori = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mengambil nama kategori yang dipilih
$kategoriDipilih = null;

if ($id_kategori > 0) {
    $stmtKategori = mysqli_prepare(
        $koneksi,
        "SELECT * FROM kategori WHERE id_kategori = ?"
    );

    mysqli_stmt_bind_param($stmtKategori, "i", $id_kategori);
    mysqli_stmt_execute($stmtKategori);

    $hasilKategori = mysqli_stmt_get_result($stmtKategori);
    $kategoriDipilih = mysqli_fetch_assoc($hasilKategori);

    mysqli_stmt_close($stmtKategori);

    // Jika kategori tidak ditemukan, tampilkan semua produk
    if (!$kategoriDipilih) {
        $id_kategori = 0;
    }
}

// Mengambil produk sesuai kategori
if ($id_kategori > 0) {
    $stmtProduk = mysqli_prepare(
        $koneksi,
        "SELECT * FROM produk
         WHERE id_kategori = ?
         ORDER BY id_produk DESC"
    );

    mysqli_stmt_bind_param($stmtProduk, "i", $id_kategori);
} else {
    $stmtProduk = mysqli_prepare(
        $koneksi,
        "SELECT * FROM produk
         ORDER BY id_produk DESC"
    );
}

mysqli_stmt_execute($stmtProduk);
$queryProduk = mysqli_stmt_get_result($stmtProduk);
$jumlahProduk = mysqli_num_rows($queryProduk);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kategori - Campus Store</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .kategori-container {
            width: 90%;
            max-width: 1200px;
            margin: 40px auto;
        }

        .kategori-header {
            margin-bottom: 30px;
        }

        .kategori-header h1 {
            color: #004741;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .kategori-list {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin: 25px 0 35px;
        }

        .kategori-item {
            padding: 11px 22px;
            background: #f0f5f3;
            color: #004741;
            text-decoration: none;
            border-radius: 25px;
            border: 1px solid #dce8e3;
            transition: 0.3s;
        }

        .kategori-item:hover,
        .kategori-item.aktif {
            background: #004741;
            color: white;
        }

        .kategori-judul {
            color: #004741;
            margin-bottom: 8px;
            font-size: 25px;
        }

        .kategori-jumlah {
            color: #777;
            margin-bottom: 25px;
        }

        .kategori-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    gap: 25px;
    align-items: start;
}

        .kategori-card {
            background: white;
            border: 1px solid #eee;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.06);
            transition: 0.3s;
        }

        .kategori-card:hover {
            transform: translateY(-5px);
        }

        .kategori-card img {
            width: 100%;
            height: 230px;
            object-fit: cover;
            display: block;
        }

        .kategori-info {
            padding: 18px;
        }

        .kategori-info h3 {
            color: #004741;
            margin: 0 0 10px;
        }

        .kategori-harga {
            color: #004741;
            font-size: 18px;
            font-weight: bold;
        }

        .kategori-stok {
            color: #777;
            font-size: 14px;
        }

        .kategori-tombol {
            display: inline-block;
            margin-top: 12px;
            padding: 10px 17px;
            background: #004741;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .kategori-kosong {
            padding: 35px;
            background: #f5f5f5;
            border-radius: 12px;
            text-align: center;
        }

        @media (max-width: 600px) {
            .kategori-header h1 {
                font-size: 25px;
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

<main class="kategori-container">

    <section class="kategori-header">
        <h1>Jelajahi Kategori Produk</h1>
        <p>
            Temukan berbagai merchandise kampus berdasarkan kategori
            yang kamu inginkan.
        </p>
    </section>

    <!-- Daftar kategori -->
    <section class="kategori-list">

        <a
            href="kategori.php"
            class="kategori-item <?php echo ($id_kategori == 0) ? 'aktif' : ''; ?>"
        >
            Semua Kategori
        </a>

        <?php while ($kategori = mysqli_fetch_assoc($queryKategori)) { ?>

            <a
                href="kategori.php?id=<?php echo (int) $kategori['id_kategori']; ?>"
                class="kategori-item <?php echo ($id_kategori == $kategori['id_kategori']) ? 'aktif' : ''; ?>"
            >
                <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
            </a>

        <?php } ?>

    </section>

    <!-- Judul produk -->
    <section>

        <?php if ($kategoriDipilih) { ?>

            <h2 class="kategori-judul">
                <?php echo htmlspecialchars($kategoriDipilih['nama_kategori']); ?>
            </h2>

        <?php } else { ?>

            <h2 class="kategori-judul">
                Semua Produk
            </h2>

        <?php } ?>

        <p class="kategori-jumlah">
            <?php echo $jumlahProduk; ?> produk ditemukan
        </p>

        <!-- Daftar produk -->
        <?php if ($jumlahProduk > 0) { ?>

            <div class="kategori-grid">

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

                    <div class="kategori-card">

                        <img
                            src="<?php echo htmlspecialchars($foto); ?>"
                            alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>"
                            onerror="this.onerror=null;this.src='https://placehold.co/500x400?text=Foto+Tidak+Tersedia';"
                        >

                        <div class="kategori-info">

                            <h3>
                                <?php echo htmlspecialchars($produk['nama_produk']); ?>
                            </h3>

                            <p class="kategori-harga">
                                Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                            </p>

                            <p class="kategori-stok">
                                Stok: <?php echo (int) $produk['stok']; ?>
                            </p>

                            <a
                                href="detail_produk.php?id=<?php echo (int) $produk['id_produk']; ?>"
                                class="kategori-tombol"
                            >
                                Lihat Detail
                            </a>

                        </div>

                    </div>

                <?php } ?>

            </div>

        <?php } else { ?>

            <div class="kategori-kosong">
                <h3>Belum Ada Produk</h3>
                <p>
                    Belum ada produk yang tersedia dalam kategori ini.
                </p>
            </div>

        <?php } ?>

    </section>

</main>

</body>
</html>

<?php
mysqli_stmt_close($stmtProduk);
?>
