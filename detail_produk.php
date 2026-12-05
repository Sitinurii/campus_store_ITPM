
<?php
session_start();
require_once "koneksi.php";

// Mengambil ID produk
$id_produk = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_produk <= 0) {
    header("Location: produk.php");
    exit;
}

// Mengambil data produk dari database
$stmt = $koneksi->prepare("
    SELECT produk.*, kategori.nama_kategori
    FROM produk
    LEFT JOIN kategori
    ON produk.id_kategori = kategori.id_kategori
    WHERE produk.id_produk = ?
");

$stmt->bind_param("i", $id_produk);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "Produk tidak ditemukan.";
    exit;
}

$produk = $result->fetch_assoc();

// Menentukan lokasi foto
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

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($produk['nama_produk']); ?> - Campus Store
    </title>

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
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            color: white;
            font-size: 23px;
            font-weight: bold;
        }

        nav {
            display: flex;
            gap: 25px;
        }

        nav a, .cart-link {
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .detail {
            max-width: 1100px;
            margin: 55px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 45px;
            align-items: center;
        }

        .detail-image {
            width: 100%;
            height: 430px;
            background: #edf2f0;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .detail-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .no-image {
            color: #888;
            font-size: 15px;
        }

        .detail-info small {
            color: #17645c;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .detail-info h1 {
            color: #004741;
            font-size: 32px;
            margin: 15px 0;
        }

        .harga {
            color: #17645c;
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .deskripsi {
            line-height: 1.8;
            color: #666;
            margin-bottom: 20px;
        }

        .informasi {
            margin-bottom: 12px;
            font-size: 14px;
        }

        .jumlah {
            margin-top: 25px;
            margin-bottom: 20px;
        }

        .jumlah label {
            display: block;
            margin-bottom: 9px;
            font-weight: bold;
        }

        .jumlah input {
            width: 100px;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .aksi {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            border: none;
            padding: 14px 22px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
            text-decoration: none;
            text-align: center;
        }

        .btn-keranjang {
            background: white;
            color: #004741;
            border: 1px solid #004741;
        }

        .btn-beli {
            background: #004741;
            color: white;
        }

        .btn:hover {
            opacity: 0.85;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .kembali {
            display: inline-block;
            margin-top: 25px;
            color: #17645c;
            text-decoration: none;
        }

        @media (max-width: 750px) {
            .detail {
                grid-template-columns: 1fr;
                margin-top: 30px;
            }

            .detail-image {
                height: 320px;
            }

            header {
                flex-wrap: wrap;
                gap: 15px;
            }
        }
    </style>
</head>

<body>

<header>

    <a href="index.php" class="logo" style="text-decoration:none;">
        CAMPUS STORE
    </a>

    <nav>
        <a href="index.php">BERANDA</a>
        <a href="produk.php">PRODUK</a>
        <a href="kategori.php">KATEGORI</a>
    </nav>

    <a href="keranjang.php" class="cart-link">
        🛒 KERANJANG
    </a>

</header>


<section class="detail">

    <div class="detail-image">

        <?php if ($foto != ''): ?>

            <img
                src="<?php echo htmlspecialchars($foto); ?>"
                alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>"
                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
            >

            <div class="no-image" style="display:none;">
                Gambar tidak tersedia
            </div>

        <?php else: ?>

            <div class="no-image">
                Belum ada foto produk
            </div>

        <?php endif; ?>

    </div>


    <div class="detail-info">

        <small>OFFICIAL CAMPUS STORE</small>

        <h1>
            <?php echo htmlspecialchars($produk['nama_produk']); ?>
        </h1>

        <div class="harga">
            Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?>
        </div>

        <p class="deskripsi">
            <?php echo nl2br(htmlspecialchars($produk['deskripsi'] ?? '')); ?>
        </p>

        <p class="informasi">
            <strong>Kategori:</strong>
            <?php echo htmlspecialchars($produk['nama_kategori'] ?? '-'); ?>
        </p>

        <p class="informasi">
            <strong>Stok tersedia:</strong>
            <?php echo (int) $produk['stok']; ?>
        </p>

        <p class="informasi">
            <strong>Ukuran:</strong>
            <?php echo htmlspecialchars($produk['ukuran'] ?? 'All Size'); ?>
        </p>


        <form action="keranjang.php" method="POST">

            <input
                type="hidden"
                name="id_produk"
                value="<?php echo $produk['id_produk']; ?>"
            >

            <div class="jumlah">

                <label>Jumlah Produk</label>

                <input
                    type="number"
                    name="jumlah"
                    value="1"
                    min="1"
                    max="<?php echo (int) $produk['stok']; ?>"
                    required
                >

            </div>


            <div class="aksi">

                <button
                    type="submit"
                    name="aksi"
                    value="tambah"
                    class="btn btn-keranjang"
                    <?php echo ((int) $produk['stok'] <= 0) ? 'disabled' : ''; ?>
                >
                    + KERANJANG
                </button>

                <button
                    type="submit"
                    name="aksi"
                    value="beli"
                    class="btn btn-beli"
                    <?php echo ((int) $produk['stok'] <= 0) ? 'disabled' : ''; ?>
                >
                    BELI SEKARANG
                </button>

            </div>

        </form>

        <a href="produk.php" class="kembali">
            &larr; Kembali ke Produk
        </a>

    </div>

</section>

</body>
</html>
