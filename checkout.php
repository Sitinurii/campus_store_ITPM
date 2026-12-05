
<?php
session_start();
require_once "koneksi.php";

// Pastikan pengguna sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

$pesan_error = "";
$keranjang = [];
$subtotal = 0;

// =====================================
// AMBIL DATA PROFIL PENGGUNA
// =====================================

$stmtUser = $koneksi->prepare("
    SELECT nama, email, no_hp, alamat
    FROM users
    WHERE id_user = ?
");

$stmtUser->bind_param("i", $id_user);
$stmtUser->execute();

$hasilUser = $stmtUser->get_result();

if ($hasilUser->num_rows == 0) {
    echo "Data pengguna tidak ditemukan.";
    exit;
}

$user = $hasilUser->fetch_assoc();
$stmtUser->close();


// =====================================
// AMBIL DATA KERANJANG
// =====================================

$sql = "
    SELECT
        k.id_keranjang,
        k.id_produk,
        k.jumlah,
        p.nama_produk,
        p.harga,
        p.stok
    FROM keranjang k
    JOIN produk p
        ON k.id_produk = p.id_produk
    WHERE k.id_user = ?
";

$stmt = $koneksi->prepare($sql);
$stmt->bind_param("i", $id_user);
$stmt->execute();

$hasil = $stmt->get_result();

while ($row = $hasil->fetch_assoc()) {

    $row['subtotal'] = $row['harga'] * $row['jumlah'];

    $subtotal += $row['subtotal'];

    $keranjang[] = $row;
}

$stmt->close();

$ongkir = 20000;
$total = $subtotal + $ongkir;


// =====================================
// NILAI AWAL FORMULIR
// =====================================

$nama_penerima = $user['nama'] ?? '';
$no_hp = $user['no_hp'] ?? '';
$alamat = $user['alamat'] ?? '';


// =====================================
// PROSES CHECKOUT
// =====================================

if (isset($_POST['checkout'])) {

    // Mengambil data dari formulir
    $nama_penerima = trim($_POST['nama_penerima'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if (count($keranjang) == 0) {

        $pesan_error = "Keranjang masih kosong.";

    } elseif (
        $nama_penerima == "" ||
        $no_hp == "" ||
        $alamat == ""
    ) {

        $pesan_error = "Data penerima harus lengkap.";

    } else {

        $koneksi->begin_transaction();

        try {

            // Simpan data pesanan
            $stmtPesanan = $koneksi->prepare("
                INSERT INTO pesanan
                (
                    id_user,
                    nama_penerima,
                    no_hp,
                    alamat,
                    subtotal,
                    ongkir,
                    total_harga,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu')
            ");

            $stmtPesanan->bind_param(
                "isssddd",
                $id_user,
                $nama_penerima,
                $no_hp,
                $alamat,
                $subtotal,
                $ongkir,
                $total
            );

            if (!$stmtPesanan->execute()) {
                throw new Exception("Gagal menyimpan pesanan.");
            }

            $id_pesanan = $koneksi->insert_id;
            $stmtPesanan->close();


            // Siapkan penyimpanan detail pesanan
            $stmtDetail = $koneksi->prepare("
                INSERT INTO detail_pesanan
                (
                    id_pesanan,
                    id_produk,
                    jumlah,
                    harga,
                    subtotal
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            // Siapkan pengurangan stok
            $stmtStok = $koneksi->prepare("
                UPDATE produk
                SET stok = stok - ?
                WHERE id_produk = ?
                AND stok >= ?
            ");


            // Simpan setiap produk dalam pesanan
            foreach ($keranjang as $item) {

                $id_produk = (int) $item['id_produk'];
                $jumlah = (int) $item['jumlah'];
                $harga = (float) $item['harga'];
                $subtotal_item = (float) $item['subtotal'];

                if ($jumlah <= 0 || $jumlah > (int) $item['stok']) {
                    throw new Exception(
                        "Stok produk " .
                        $item['nama_produk'] .
                        " tidak mencukupi."
                    );
                }

                // Simpan detail produk
                $stmtDetail->bind_param(
                    "iiidd",
                    $id_pesanan,
                    $id_produk,
                    $jumlah,
                    $harga,
                    $subtotal_item
                );

                if (!$stmtDetail->execute()) {
                    throw new Exception("Gagal menyimpan detail pesanan.");
                }

                // Kurangi stok produk
                $stmtStok->bind_param(
                    "iii",
                    $jumlah,
                    $id_produk,
                    $jumlah
                );

                if (!$stmtStok->execute() || $stmtStok->affected_rows != 1) {
                    throw new Exception(
                        "Stok produk " .
                        $item['nama_produk'] .
                        " tidak mencukupi."
                    );
                }
            }

            $stmtDetail->close();
            $stmtStok->close();


            // Kosongkan keranjang setelah pesanan berhasil
            $stmtHapus = $koneksi->prepare("
                DELETE FROM keranjang
                WHERE id_user = ?
            ");

            $stmtHapus->bind_param("i", $id_user);
            $stmtHapus->execute();
            $stmtHapus->close();


            // Simpan seluruh perubahan
            $koneksi->commit();


            // Lanjut ke halaman pembayaran
            header(
                "Location: pembayaran.php?id_pesanan=" . $id_pesanan
            );

            exit;

        } catch (Exception $e) {

            $koneksi->rollback();

            $pesan_error = $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout - Campus Store</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f5f8f7;
            color: #333;
        }

        header {
            background: #004741;
            padding: 20px 7%;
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
            gap: 22px;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .container {
            max-width: 1100px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .judul {
            color: #004741;
            margin-bottom: 25px;
        }

        .checkout-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 25px;
            align-items: start;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .card h3 {
            color: #004741;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d5dfdc;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-group textarea {
            min-height: 110px;
            resize: vertical;
        }

        .info-profil {
            background: #eaf4f1;
            padding: 13px;
            border-radius: 5px;
            color: #17645c;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 8px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 13px;
        }

        th {
            color: #004741;
        }

        .summary p {
            display: flex;
            justify-content: space-between;
            margin-bottom: 16px;
            font-size: 14px;
            color: #666;
        }

        .summary .total {
            border-top: 1px solid #eee;
            padding-top: 18px;
            color: #004741;
            font-size: 19px;
            font-weight: bold;
        }

        .btn-checkout {
            width: 100%;
            background: #004741;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 15px;
        }

        .btn-checkout:hover {
            background: #17645c;
        }

        .error {
            background: #fbe5e5;
            color: #b02a37;
            padding: 14px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .empty {
            background: white;
            padding: 30px;
            border-radius: 8px;
            text-align: center;
        }

        .empty a {
            display: inline-block;
            margin-top: 15px;
            color: #17645c;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #17645c;
            text-decoration: none;
        }

        @media (max-width: 800px) {

            .checkout-layout {
                grid-template-columns: 1fr;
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

    <a href="index.php" class="logo">
        CAMPUS STORE
    </a>

    <nav>
        <a href="index.php">BERANDA</a>
        <a href="produk.php">PRODUK</a>
        <a href="profil.php">PROFIL SAYA</a>
        <a href="keranjang.php">KERANJANG</a>
    </nav>

</header>


<div class="container">

    <h2 class="judul">Checkout Pesanan</h2>

    <?php if ($pesan_error != ""): ?>

        <div class="error">
            <?php echo htmlspecialchars($pesan_error); ?>
        </div>

    <?php endif; ?>


    <?php if (count($keranjang) == 0): ?>

        <div class="empty">

            <h3>Keranjang masih kosong</h3>

            <p>Silakan pilih produk terlebih dahulu.</p>

            <a href="produk.php">Kembali ke Produk</a>

        </div>

    <?php else: ?>


    <form method="POST">

        <div class="checkout-layout">

            <!-- DATA PENERIMA -->
            <div>

                <div class="card">

                    <h3>Data Penerima</h3>

                    <div class="info-profil">
                        Data di bawah ini otomatis diambil dari Profil Saya.
                        Kamu masih bisa mengubahnya untuk pesanan ini.
                    </div>


                    <div class="form-group">

                        <label>Nama Penerima</label>

                        <input
                            type="text"
                            name="nama_penerima"
                            value="<?php echo htmlspecialchars($nama_penerima); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Nomor HP</label>

                        <input
                            type="text"
                            name="no_hp"
                            value="<?php echo htmlspecialchars($no_hp); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Alamat Lengkap</label>

                        <textarea
                            name="alamat"
                            required
                        ><?php echo htmlspecialchars($alamat); ?></textarea>

                    </div>


                    <p style="font-size:13px; color:#777;">
                        Ingin mengubah data akun secara permanen?
                        <a href="profil.php" style="color:#17645c;">
                            Edit Profil Saya
                        </a>
                    </p>

                </div>


                <!-- RINCIAN PRODUK -->
                <div class="card">

                    <h3>Rincian Produk</h3>

                    <table>

                        <tr>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                        </tr>

                        <?php foreach ($keranjang as $item): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($item['nama_produk']); ?>
                                </td>

                                <td>
                                    Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    <?php echo $item['jumlah']; ?>
                                </td>

                                <td>
                                    Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </table>

                </div>

            </div>


            <!-- RINGKASAN -->
            <div>

                <div class="card summary">

                    <h3>Ringkasan Pembayaran</h3>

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
                            Rp <?php echo number_format($total, 0, ',', '.'); ?>
                        </span>

                    </p>


                    <button
                        type="submit"
                        name="checkout"
                        class="btn-checkout"
                    >
                        BUAT PESANAN
                    </button>

                </div>

            </div>

        </div>

    </form>

    <?php endif; ?>


    <a href="keranjang.php" class="back">
        &larr; Kembali ke Keranjang
    </a>

</div>

</body>
</html>
