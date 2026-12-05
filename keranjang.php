
<?php
session_start();
require_once "koneksi.php";

// Keranjang hanya untuk pengguna yang sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// =====================================
// PROSES TAMBAH PRODUK KE KERANJANG
// =====================================

if (
    $_SERVER['REQUEST_METHOD'] == 'POST' &&
    isset($_POST['aksi']) &&
    in_array($_POST['aksi'], ['tambah', 'beli'])
) {

    $id_produk = isset($_POST['id_produk'])
        ? (int) $_POST['id_produk']
        : 0;

    $jumlah = isset($_POST['jumlah'])
        ? (int) $_POST['jumlah']
        : 1;

    $aksi = $_POST['aksi'];

    if ($id_produk <= 0 || $jumlah <= 0) {
        header("Location: produk.php");
        exit;
    }

    // Cek produk dan stok
    $stmtProduk = $koneksi->prepare("
        SELECT id_produk, stok
        FROM produk
        WHERE id_produk = ?
    ");

    $stmtProduk->bind_param("i", $id_produk);
    $stmtProduk->execute();

    $hasilProduk = $stmtProduk->get_result();

    if ($hasilProduk->num_rows == 0) {
        echo "Produk tidak ditemukan.";
        exit;
    }

    $dataProduk = $hasilProduk->fetch_assoc();
    $stok = (int) $dataProduk['stok'];

    $stmtProduk->close();

    if ($stok <= 0) {
        echo "<script>
            alert('Maaf, stok produk sedang habis.');
            window.location='produk.php';
        </script>";
        exit;
    }

    // Cek apakah produk sudah ada di keranjang
    $stmtCek = $koneksi->prepare("
        SELECT id_keranjang, jumlah
        FROM keranjang
        WHERE id_user = ? AND id_produk = ?
        LIMIT 1
    ");

    $stmtCek->bind_param("ii", $id_user, $id_produk);
    $stmtCek->execute();

    $hasilCek = $stmtCek->get_result();

    if ($hasilCek->num_rows > 0) {

        $dataKeranjang = $hasilCek->fetch_assoc();

        $jumlahBaru = (int) $dataKeranjang['jumlah'] + $jumlah;

        if ($jumlahBaru > $stok) {
            $stmtCek->close();

            echo "<script>
                alert('Jumlah produk melebihi stok yang tersedia.');
                window.location='detail_produk.php?id=$id_produk';
            </script>";
            exit;
        }

        $id_keranjang = (int) $dataKeranjang['id_keranjang'];

        $stmtUpdate = $koneksi->prepare("
            UPDATE keranjang
            SET jumlah = ?
            WHERE id_keranjang = ? AND id_user = ?
        ");

        $stmtUpdate->bind_param(
            "iii",
            $jumlahBaru,
            $id_keranjang,
            $id_user
        );

        $stmtUpdate->execute();
        $stmtUpdate->close();

    } else {

        if ($jumlah > $stok) {
            $stmtCek->close();

            echo "<script>
                alert('Jumlah produk melebihi stok yang tersedia.');
                window.location='detail_produk.php?id=$id_produk';
            </script>";
            exit;
        }

        $stmtInsert = $koneksi->prepare("
            INSERT INTO keranjang (id_user, id_produk, jumlah)
            VALUES (?, ?, ?)
        ");

        $stmtInsert->bind_param(
            "iii",
            $id_user,
            $id_produk,
            $jumlah
        );

        $stmtInsert->execute();
        $stmtInsert->close();
    }

    $stmtCek->close();

    if ($aksi == 'beli') {
        header("Location: checkout.php");
        exit;
    }

    header("Location: keranjang.php?pesan=tambah");
    exit;
}


// =====================================
// PROSES UPDATE JUMLAH PRODUK
// =====================================

if (
    $_SERVER['REQUEST_METHOD'] == 'POST' &&
    isset($_POST['aksi']) &&
    $_POST['aksi'] == 'update'
) {

    $id_keranjang = (int) $_POST['id_keranjang'];
    $jumlah = (int) $_POST['jumlah'];

    $stmt = $koneksi->prepare("
        SELECT keranjang.id_keranjang, produk.stok
        FROM keranjang
        JOIN produk
        ON keranjang.id_produk = produk.id_produk
        WHERE keranjang.id_keranjang = ?
        AND keranjang.id_user = ?
    ");

    $stmt->bind_param("ii", $id_keranjang, $id_user);
    $stmt->execute();

    $hasil = $stmt->get_result();

    if ($hasil->num_rows > 0) {

        $data = $hasil->fetch_assoc();
        $stok = (int) $data['stok'];

        if ($jumlah > 0 && $jumlah <= $stok) {

            $stmtUpdate = $koneksi->prepare("
                UPDATE keranjang
                SET jumlah = ?
                WHERE id_keranjang = ?
                AND id_user = ?
            ");

            $stmtUpdate->bind_param(
                "iii",
                $jumlah,
                $id_keranjang,
                $id_user
            );

            $stmtUpdate->execute();
            $stmtUpdate->close();

        } else {
            $stmt->close();

            header("Location: keranjang.php?pesan=stok");
            exit;
        }
    }

    $stmt->close();

    header("Location: keranjang.php");
    exit;
}


// =====================================
// PROSES HAPUS PRODUK DARI KERANJANG
// =====================================

if (
    $_SERVER['REQUEST_METHOD'] == 'POST' &&
    isset($_POST['aksi']) &&
    $_POST['aksi'] == 'hapus'
) {

    $id_keranjang = (int) $_POST['id_keranjang'];

    $stmt = $koneksi->prepare("
        DELETE FROM keranjang
        WHERE id_keranjang = ?
        AND id_user = ?
    ");

    $stmt->bind_param("ii", $id_keranjang, $id_user);
    $stmt->execute();
    $stmt->close();

    header("Location: keranjang.php?pesan=hapus");
    exit;
}


// =====================================
// MENGAMBIL DATA KERANJANG
// =====================================

$stmtKeranjang = $koneksi->prepare("
    SELECT
        keranjang.id_keranjang,
        keranjang.jumlah,
        produk.id_produk,
        produk.nama_produk,
        produk.harga,
        produk.foto,
        produk.stok
    FROM keranjang
    JOIN produk
    ON keranjang.id_produk = produk.id_produk
    WHERE keranjang.id_user = ?
    ORDER BY keranjang.id_keranjang DESC
");

$stmtKeranjang->bind_param("i", $id_user);
$stmtKeranjang->execute();

$result = $stmtKeranjang->get_result();

$items = [];
$subtotal = 0;
$totalItem = 0;

while ($item = $result->fetch_assoc()) {

    $jumlah = (int) $item['jumlah'];
    $harga = (float) $item['harga'];

    $item['total'] = $jumlah * $harga;

    $subtotal += $item['total'];
    $totalItem += $jumlah;

    $items[] = $item;
}

$stmtKeranjang->close();

// Ongkir mengikuti nilai default pada tabel pesanan
$ongkir = 20000;
$totalHarga = $subtotal + $ongkir;

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang Belanja - Campus Store</title>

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
            text-decoration: none;
        }

        nav {
            display: flex;
            gap: 25px;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .section {
            max-width: 1100px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .section h1 {
            color: #004741;
            margin-bottom: 25px;
        }

        .pesan {
            padding: 13px;
            margin-bottom: 20px;
            background: #e2f4e9;
            color: #21834a;
            border-radius: 5px;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 330px;
            gap: 25px;
            align-items: start;
        }

        .cart-list {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .cart-item {
            display: flex;
            gap: 18px;
            padding: 20px 0;
            border-bottom: 1px solid #eee;
            align-items: center;
        }

        .cart-item:first-child {
            padding-top: 0;
        }

        .product-image {
            width: 110px;
            height: 110px;
            flex-shrink: 0;
            background: #edf2f0;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #888;
            font-size: 12px;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-info {
            flex: 1;
        }

        .product-info h3 {
            color: #004741;
            margin-bottom: 9px;
        }

        .product-info p {
            color: #666;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .quantity-form {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-top: 10px;
        }

        .quantity-form input {
            width: 65px;
            padding: 7px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .btn-update {
            background: #17645c;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 8px;
        }

        .summary {
            background: white;
            padding: 23px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: fit-content;
        }

        .summary h2 {
            color: #004741;
            margin-bottom: 20px;
        }

        .summary p {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            color: #666;
            font-size: 14px;
        }

        .summary .total {
            border-top: 1px solid #eee;
            padding-top: 18px;
            color: #004741;
            font-size: 18px;
            font-weight: bold;
        }

        .btn-checkout {
            display: block;
            width: 100%;
            background: #004741;
            color: white;
            text-align: center;
            text-decoration: none;
            padding: 14px;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 20px;
        }

        .btn-checkout:hover {
            background: #17645c;
        }

        .btn-back {
            display: inline-block;
            margin-top: 20px;
            color: #17645c;
            text-decoration: none;
        }

        .empty {
            background: white;
            padding: 45px;
            text-align: center;
            border-radius: 10px;
            color: #777;
        }

        @media (max-width: 800px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }

            header {
                flex-wrap: wrap;
                gap: 15px;
            }
        }

        @media (max-width: 500px) {
            .cart-item {
                align-items: flex-start;
            }

            .product-image {
                width: 85px;
                height: 85px;
            }
        }
    </style>
</head>

<body>

<header>

    <a href="index.php" class="logo">
        CAMPUS STORE
    </a>

    <nav>
        <a href="index.php">BERANDA</a>
        <a href="produk.php">PRODUK</a>
        <a href="kategori.php">KATEGORI</a>
    </nav>

</header>


<section class="section">

    <h1>Keranjang Belanja</h1>

    <?php if (isset($_GET['pesan'])): ?>

        <?php if ($_GET['pesan'] == 'tambah'): ?>
            <div class="pesan">
                Produk berhasil ditambahkan ke keranjang.
            </div>

        <?php elseif ($_GET['pesan'] == 'hapus'): ?>
            <div class="pesan">
                Produk berhasil dihapus dari keranjang.
            </div>

        <?php elseif ($_GET['pesan'] == 'stok'): ?>
            <div class="pesan">
                Jumlah produk melebihi stok yang tersedia.
            </div>
        <?php endif; ?>

    <?php endif; ?>


    <?php if (count($items) > 0): ?>

        <div class="cart-layout">

            <div class="cart-list">

                <?php foreach ($items as $item): ?>

                    <?php
                    $namaFoto = trim($item['foto'] ?? '');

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

                    <div class="cart-item">

                        <div class="product-image">

                            <?php if ($foto != ''): ?>

                                <img
                                    src="<?php echo htmlspecialchars($foto); ?>"
                                    alt="<?php echo htmlspecialchars($item['nama_produk']); ?>"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                                >

                                <span style="display:none;">
                                    Foto tidak tersedia
                                </span>

                            <?php else: ?>

                                Foto tidak tersedia

                            <?php endif; ?>

                        </div>


                        <div class="product-info">

                            <h3>
                                <?php echo htmlspecialchars($item['nama_produk']); ?>
                            </h3>

                            <p>
                                Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?>
                            </p>

                            <p>
                                Jumlah: <?php echo $item['jumlah']; ?>
                            </p>

                            <p>
                                <strong>
                                    Total: Rp <?php echo number_format($item['total'], 0, ',', '.'); ?>
                                </strong>
                            </p>


                            <form method="POST" class="quantity-form">

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="update"
                                >

                                <input
                                    type="hidden"
                                    name="id_keranjang"
                                    value="<?php echo $item['id_keranjang']; ?>"
                                >

                                <input
                                    type="number"
                                    name="jumlah"
                                    value="<?php echo $item['jumlah']; ?>"
                                    min="1"
                                    max="<?php echo $item['stok']; ?>"
                                    required
                                >

                                <button type="submit" class="btn-update">
                                    Update
                                </button>

                            </form>


                            <form
                                method="POST"
                                onsubmit="return confirm('Hapus produk ini dari keranjang?');"
                            >

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="hapus"
                                >

                                <input
                                    type="hidden"
                                    name="id_keranjang"
                                    value="<?php echo $item['id_keranjang']; ?>"
                                >

                                <button type="submit" class="btn-delete">
                                    Hapus
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>


            <div class="summary">

                <h2>Ringkasan Belanja</h2>

                <p>
                    <span>Total Item</span>
                    <strong><?php echo $totalItem; ?></strong>
                </p>

                <p>
                    <span>Subtotal</span>
                    <strong>
                        Rp <?php echo number_format($subtotal, 0, ',', '.'); ?>
                    </strong>
                </p>

                <p>
                    <span>Ongkir</span>
                    <strong>
                        Rp <?php echo number_format($ongkir, 0, ',', '.'); ?>
                    </strong>
                </p>

                <p class="total">
                    <span>Total</span>
                    <span>
                        Rp <?php echo number_format($totalHarga, 0, ',', '.'); ?>
                    </span>
                </p>

                <a href="checkout.php" class="btn-checkout">
                    LANJUT CHECKOUT
                </a>

            </div>

        </div>

    <?php else: ?>

        <div class="empty">

            <h2>Keranjang Masih Kosong</h2>

            <p style="margin-top:12px;">
                Kamu belum menambahkan produk ke keranjang belanja.
            </p>

            <a href="produk.php" class="btn-checkout">
                MULAI BELANJA
            </a>

        </div>

    <?php endif; ?>

    <a href="produk.php" class="btn-back">
        &larr; Lanjut Belanja
    </a>

</section>

</body>
</html>
