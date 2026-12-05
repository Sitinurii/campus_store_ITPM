
<?php
session_start();
require_once "koneksi.php";

// Mengambil data kategori
$queryKategori = mysqli_query($koneksi, "
    SELECT * FROM kategori
    ORDER BY id_kategori DESC
");

// Mengambil data produk terbaru
$queryProduk = mysqli_query($koneksi, "
    SELECT produk.*, kategori.nama_kategori
    FROM produk
    LEFT JOIN kategori
    ON produk.id_kategori = kategori.id_kategori
    ORDER BY produk.id_produk DESC
    LIMIT 8
");

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Campus Store - Official Campus Store</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f7f9f8;
            color: #263b38;
        }

        header {
            background: #004741;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
        }

        .logo {
            color: white;
            font-size: 24px;
            font-weight: bold;
            text-decoration: none;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 22px;
            flex-wrap: wrap;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            transition: 0.3s;
        }

        nav a:hover {
            color: #a9d8ce;
        }

        .hero {
            background: linear-gradient(120deg, #004741, #17645c);
            color: white;
            padding: 95px 7%;
        }

        .hero-content {
            max-width: 650px;
        }

        .hero small {
            letter-spacing: 3px;
            color: #c6e5dc;
            font-weight: bold;
        }

        .hero h1 {
            font-size: 48px;
            line-height: 1.2;
            margin: 22px 0;
        }

        .hero p {
            color: #e0eeeb;
            line-height: 1.8;
            font-size: 15px;
            margin-bottom: 30px;
        }

        .btn-hero {
            display: inline-block;
            background: white;
            color: #004741;
            padding: 14px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
        }

        .section {
            padding: 65px 7%;
        }

        .section-title {
            text-align: center;
            margin-bottom: 35px;
        }

        .section-title small {
            color: #17645c;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .section-title h2 {
            color: #004741;
            font-size: 30px;
            margin-top: 12px;
        }

        .kategori-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
        }

        .kategori-card {
            background: white;
            padding: 25px 15px;
            border-radius: 9px;
            text-align: center;
            text-decoration: none;
            color: #004741;
            font-weight: bold;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
            transition: 0.3s;
        }

        .kategori-card:hover {
            transform: translateY(-5px);
            background: #eaf3f0;
        }

        .produk-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
        }

        .produk-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
            transition: 0.3s;
        }

        .produk-card:hover {
            transform: translateY(-5px);
        }

        .produk-image {
            width: 100%;
            height: 230px;
            background: #edf2f0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            color: #888;
            font-size: 13px;
        }

        .produk-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .produk-info {
            padding: 20px;
        }

        .produk-kategori {
            color: #17645c;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .produk-info h3 {
            color: #004741;
            font-size: 17px;
            margin: 10px 0;
        }

        .produk-harga {
            color: #17645c;
            font-weight: bold;
            font-size: 17px;
            margin-bottom: 15px;
        }

        .btn-detail {
            display: block;
            background: #004741;
            color: white;
            padding: 12px;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        .btn-detail:hover {
            background: #17645c;
        }

        .btn-semua {
            display: table;
            margin: 35px auto 0;
            background: #004741;
            color: white;
            padding: 14px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
        }

        .about {
            background: #eaf2ef;
            text-align: center;
            padding: 65px 15%;
        }

        .about h2 {
            color: #004741;
            margin-bottom: 20px;
        }

        .about p {
            line-height: 1.9;
            color: #66736f;
        }

        footer {
            background: #003b36;
            color: white;
            padding: 30px 7%;
            text-align: center;
            font-size: 13px;
            line-height: 1.8;
        }

        @media (max-width: 650px) {
            header {
                flex-direction: column;
                align-items: flex-start;
            }

            nav {
                gap: 14px;
            }

            .hero {
                padding: 65px 7%;
            }

            .hero h1 {
                font-size: 35px;
            }

            .section {
                padding: 45px 6%;
            }

            .about {
                padding: 45px 7%;
            }
        }
    </style>

</head>

<body>

<!-- HEADER -->
<header>

    <a href="index.php" class="logo">
        CAMPUS STORE
    </a>

    <nav>

       
<nav>

    <a href="index.php">BERANDA</a>

    <a href="produk.php">PRODUK</a>

    <a href="kategori.php">KATEGORI</a>

    <a href="tentang.php">TENTANG</a>

    <?php if (isset($_SESSION['id_user'])): ?>

        <a href="profil.php">PROFIL SAYA</a>

        <a href="keranjang.php">KERANJANG</a>

        <a href="pesanan_saya.php">PESANAN SAYA</a>

        <a href="logout.php">LOGOUT</a>

    <?php else: ?>

        <a href="login.php">LOGIN</a>

    <?php endif; ?>

</nav>


        <?php if (isset($_SESSION['id_user'])): ?>

            <a href="profil.php">PROFIL SAYA</a>

            <a href="keranjang.php">KERANJANG</a>

            <a href="logout.php">LOGOUT</a>

        <?php else: ?>

            <a href="login.php">LOGIN</a>

        <?php endif; ?>

    </nav>

</header>


<!-- HERO -->
<section class="hero">

    <div class="hero-content">

        <small>OFFICIAL CAMPUS STORE</small>

        <h1>
            Temukan koleksi
            favorit kampusmu.
        </h1>

        <p>
            Jelajahi berbagai merchandise kampus pilihan
            untuk melengkapi aktivitas sehari-harimu.
            Temukan produk favoritmu hanya di Campus Store.
        </p>

        <a href="produk.php" class="btn-hero">
            BELANJA SEKARANG
        </a>

    </div>

</section>


<!-- KATEGORI -->
<section class="section">

    <div class="section-title">

        <small>OUR CATEGORIES</small>

        <h2>Kategori Produk</h2>

    </div>


    <div class="kategori-list">

        <?php if ($queryKategori && mysqli_num_rows($queryKategori) > 0): ?>

            <?php while ($kategori = mysqli_fetch_assoc($queryKategori)): ?>

                <a
                    href="kategori.php?id=<?php echo (int) $kategori['id_kategori']; ?>"
                    class="kategori-card"
                >

                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>

                </a>

            <?php endwhile; ?>

        <?php else: ?>

            <p>Belum ada kategori produk.</p>

        <?php endif; ?>

    </div>

</section>


<!-- PRODUK -->
<section class="section">

    <div class="section-title">

        <small>OUR PRODUCT COLLECTION</small>

        <h2>Produk Terbaru</h2>

    </div>


    <div class="produk-list">

        <?php if ($queryProduk && mysqli_num_rows($queryProduk) > 0): ?>

            <?php while ($produk = mysqli_fetch_assoc($queryProduk)): ?>

                <?php
                $namaFoto = trim($produk['foto'] ?? '');

                if (
                    strpos($namaFoto, 'http://') === 0 ||
                    strpos($namaFoto, 'https://') === 0
                ) {
                    $foto = $namaFoto;
                } elseif ($namaFoto != '') {
                    if (strpos($namaFoto, 'uploads/') === 0) {
                        $foto = $namaFoto;
                    } else {
                        $foto = "uploads/" . basename($namaFoto);
                    }
                } else {
                    $foto = "";
                }
                ?>

                <div class="produk-card">

                    <div class="produk-image">

                        <?php if ($foto != ''): ?>

                            <img
                                src="<?php echo htmlspecialchars($foto); ?>"
                                alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            >

                            <span style="display:none;">
                                Foto tidak tersedia
                            </span>

                        <?php else: ?>

                            Foto tidak tersedia

                        <?php endif; ?>

                    </div>


                    <div class="produk-info">

                        <div class="produk-kategori">

                            <?php
                            echo htmlspecialchars(
                                $produk['nama_kategori'] ?? 'Produk'
                            );
                            ?>

                        </div>

                        <h3>
                            <?php
                            echo htmlspecialchars($produk['nama_produk']);
                            ?>
                        </h3>

                        <div class="produk-harga">

                            Rp
                            <?php
                            echo number_format(
                                $produk['harga'],
                                0,
                                ',',
                                '.'
                            );
                            ?>

                        </div>

                        <a
                            href="detail_produk.php?id=<?php echo (int) $produk['id_produk']; ?>"
                            class="btn-detail"
                        >
                            LIHAT DETAIL
                        </a>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>Belum ada produk yang tersedia.</p>

        <?php endif; ?>

    </div>


    <a href="produk.php" class="btn-semua">
        LIHAT SEMUA PRODUK
    </a>

</section>


<!-- ABOUT -->
<section class="about">

    <h2>Tentang Campus Store</h2>

    <p>
        Campus Store merupakan toko online yang menyediakan
        berbagai merchandise dan perlengkapan kampus.
        Kami menghadirkan produk pilihan untuk mendukung
        aktivitas dan kebutuhan mahasiswa sehari-hari.
    </p>

</section>


<!-- FOOTER -->
<footer>

    <h3>CAMPUS STORE</h3>

    <p>
        Official Campus Store
    </p>

    <p>
        &copy; <?php echo date('Y'); ?> Campus Store.
        All Rights Reserved.
    </p>

</footer>

</body>
</html>
