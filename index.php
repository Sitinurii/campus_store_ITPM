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

    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', 'Segoe UI', sans-serif;
        }

        /* ========== HERO ========== */
        .hero {
            background: linear-gradient(135deg, #004741 0%, #17645c 100%);
            color: white;
            padding: 140px 5% 100px;
            position: relative;
            overflow: hidden;
            border-radius: 0 0 60px 60px;
        }

        .hero::before {
            content: "";
            position: absolute;
            top: -100px;
            right: -100px;
            width: 500px;
            height: 500px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            filter: blur(60px);
            z-index: 0;
        }

        .hero-content {
            max-width: 700px;
            position: relative;
            z-index: 1;
        }

        .hero small {
            letter-spacing: 3px;
            color: #c6e5dc;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        .hero h1 {
            font-size: clamp(2.5rem, 5vw, 4.5rem);
            line-height: 1.15;
            margin: 18px 0 22px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .hero p {
            color: #e0eeeb;
            line-height: 1.8;
            font-size: 1.15rem;
            margin-bottom: 32px;
            font-weight: 400;
        }

        .btn-hero {
            display: inline-block;
            background: #fff;
            color: #004741;
            padding: 14px 30px;
            border-radius: 14px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 12px 28px rgba(0, 71, 65, 0.25);
        }

        .btn-hero:hover {
            transform: translateY(-3px);
            box-shadow: 0 18px 35px rgba(0, 71, 65, 0.35);
            background: #f0f0f0;
        }

        /* ========== KATEGORI ========== */
        .kategori-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-top: 30px;
        }

        .kategori-card {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 30px 20px;
            border-radius: 24px;
            text-align: center;
            color: #004741;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.05);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: block;
        }

        .kategori-card:hover {
            transform: translateY(-10px) scale(1.02);
            background: rgba(255, 255, 255, 0.9);
            border-color: rgba(0, 71, 65, 0.25);
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.1);
        }

        /* ========== PRODUK ========== */
        .produk-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 28px;
            margin-top: 30px;
        }

        .produk-card {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 24px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.06);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
        }

        .produk-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.1);
            border-color: rgba(0, 71, 65, 0.25);
        }

        .produk-image {
            width: 100%;
            height: 240px;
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
            transition: transform 0.5s ease;
        }

        .produk-card:hover .produk-image img {
            transform: scale(1.08);
        }

        .produk-info {
            padding: 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .produk-kategori {
            color: #17645c;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 10px;
        }

        .produk-info h3 {
            color: #004741;
            font-size: 1.15rem;
            margin: 0 0 14px;
            font-weight: 700;
            line-height: 1.3;
        }

        .produk-harga {
            color: #17645c;
            font-weight: 800;
            font-size: 1.25rem;
            margin-bottom: 20px;
            margin-top: auto;
        }

        .btn-detail {
            display: inline-block;
            background: transparent;
            color: #004741;
            padding: 12px 24px;
            text-align: center;
            border-radius: 12px;
            font-size: 0.88rem;
            font-weight: 700;
            border: 2px solid #004741;
            transition: all 0.3s ease;
        }

        .btn-detail:hover {
            background: #004741;
            color: #fff;
        }

        .btn-semua {
            display: inline-block;
            background: linear-gradient(135deg, #004741, #17645c);
            color: white;
            padding: 14px 30px;
            border-radius: 14px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 25px rgba(0, 71, 65, 0.3);
            margin-top: 30px;
        }

        .btn-semua:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 35px rgba(0, 71, 65, 0.45);
            filter: brightness(1.05);
        }

        /* ========== ABOUT ========== */
        .about {
            background: rgba(234, 242, 239, 0.6);
            backdrop-filter: blur(12px);
            text-align: center;
            padding: 100px 5%;
            border-radius: 40px;
            margin: 60px auto;
            max-width: 1100px;
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        .about h2 {
            color: #004741;
            margin-bottom: 20px;
            font-size: 2.2rem;
            font-weight: 800;
        }

        .about p {
            line-height: 1.9;
            color: #52736f;
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
            font-weight: 400;
        }

        /* ========== FOOTER ========== */
        footer {
            background: #003b36;
            color: #c6e5dc;
            padding: 80px 5% 40px;
            margin-top: 60px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        footer h3 {
            color: #fff;
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }

        footer p {
            color: #a9d8ce;
            font-size: 0.95rem;
            line-height: 1.8;
            margin-bottom: 8px;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .hero {
                padding: 100px 5% 70px;
                border-radius: 0 0 30px 30px;
            }

            .section {
                padding: 60px 5%;
            }

            .about {
                padding: 70px 5%;
                border-radius: 24px;
                margin: 40px auto;
            }

            .produk-list {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 20px;
            }
        }

        @media (max-width: 480px) {
            .hero h1 {
                font-size: 2.5rem;
            }

            .btn-hero {
                width: 100%;
                text-align: center;
            }

            .produk-list {
                grid-template-columns: 1fr;
            }
        }
    </style>

</head>

<body>
    <?php require_once "navbar.php"; ?>

    <!-- HERO -->
    <section class="hero">
        <div class="hero-content">
            <small>Official Campus Store</small>
            <h1>Temukan koleksi favorit kampusmu.</h1>
            <p>Jelajahi berbagai merchandise kampus pilihan untuk melengkapi aktivitas sehari-harimu. Temukan produk favoritmu hanya di Campus Store.</p>
            <a href="produk.php" class="btn-hero">Belanja Sekarang</a>
        </div>
    </section>

    <!-- KATEGORI -->
    <section class="section">
        <div class="section-title">
            <small>Our Categories</small>
            <h2>Kategori Produk</h2>
        </div>

        <div class="kategori-list">
            <?php if ($queryKategori && mysqli_num_rows($queryKategori) > 0): ?>
                <?php while ($kategori = mysqli_fetch_assoc($queryKategori)): ?>
                    <a href="kategori.php?id=<?php echo (int) $kategori['id_kategori']; ?>" class="kategori-card">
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
            <small>Our Product Collection</small>
            <h2>Produk Terbaru</h2>
        </div>

        <div class="produk-list">
            <?php if ($queryProduk && mysqli_num_rows($queryProduk) > 0): ?>
                <?php while ($produk = mysqli_fetch_assoc($queryProduk)): ?>
                    <?php
                    $namaFoto = trim($produk['foto'] ?? '');
                    if (strpos($namaFoto, 'http://') === 0 || strpos($namaFoto, 'https://') === 0) {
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
                                <img src="<?php echo htmlspecialchars($foto); ?>" alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                <span style="display:none;">Foto tidak tersedia</span>
                            <?php else: ?>
                                Foto tidak tersedia
                            <?php endif; ?>
                        </div>

                        <div class="produk-info">
                            <div class="produk-kategori"><?php echo htmlspecialchars($produk['nama_kategori'] ?? 'Produk'); ?></div>
                            <h3><?php echo htmlspecialchars($produk['nama_produk']); ?></h3>
                            <div class="produk-harga">
                                Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                            </div>
                            <a href="detail_produk.php?id=<?php echo (int) $produk['id_produk']; ?>" class="btn-detail">Lihat Detail</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>Belum ada produk yang tersedia.</p>
            <?php endif; ?>
        </div>

        <a href="produk.php" class="btn-semua">Lihat Semua Produk</a>
    </section>

    <!-- ABOUT -->
    <section class="about">
        <h2>Tentang Campus Store</h2>
        <p>Campus Store merupakan toko online yang menyediakan berbagai merchandise dan perlengkapan kampus. Kami menghadirkan produk pilihan untuk mendukung aktivitas dan kebutuhan mahasiswa sehari-hari.</p>
    </section>

    <?php require_once "footer.php"; ?>