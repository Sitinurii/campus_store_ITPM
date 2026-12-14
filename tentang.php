<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang - Campus Store</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .tentang {
            max-width: 800px;
            min-height: 55vh;
            margin: 0 auto;
            padding: 100px 5% 60px;
            text-align: center;
        }
        .tentang h1 { color: #004741; font-size: 2.2rem; margin-bottom: 20px; }
        .tentang p { color: #52736f; font-size: 1.1rem; line-height: 1.9; margin-bottom: 25px; }
        .tentang a.tombol {
            display: inline-block;
            background: #004741;
            color: #fff;
            padding: 14px 30px;
            border-radius: 14px;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <?php require_once "navbar.php"; ?>

    <main class="tentang">
        <h1>Tentang Campus Store</h1>
        <p>Campus Store merupakan toko online yang menyediakan berbagai merchandise dan perlengkapan kampus. Kami menghadirkan produk pilihan untuk mendukung aktivitas dan kebutuhan mahasiswa sehari-hari.</p>
        <a href="produk.php" class="tombol">Lihat Produk</a>
    </main>

    <?php require_once "footer.php"; ?>