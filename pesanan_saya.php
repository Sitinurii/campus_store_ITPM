<?php
session_start();
require_once "koneksi.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Proses batalkan pesanan
if (isset($_POST['batalkan'])) {
    $id = (int) $_POST['batalkan'];
    $koneksi->begin_transaction();

    // Ubah status HANYA kalau memenuhi syarat
    $stmt = $koneksi->prepare(
        "UPDATE pesanan SET status = 'dibatalkan'
         WHERE id_pesanan = ? AND id_user = ?
         AND status = 'menunggu'
         AND status_pembayaran IN ('belum_dibayar', 'ditolak')"
    );
    $stmt->bind_param("ii", $id, $id_user);
    $stmt->execute();

    // Kalau berhasil dibatalkan, kembalikan stok
    if ($stmt->affected_rows == 1) {
        $stok = $koneksi->prepare(
            "UPDATE produk p
             JOIN (SELECT id_produk, SUM(jumlah) AS jumlah
                   FROM detail_pesanan WHERE id_pesanan = ?
                   GROUP BY id_produk) d ON p.id_produk = d.id_produk
             SET p.stok = p.stok + d.jumlah"
        );
        $stok->bind_param("i", $id);
        $stok->execute();
    }

    $koneksi->commit();
    header("Location: pesanan_saya.php");
    exit;
}

$queryPesanan = mysqli_query($koneksi, "
    SELECT *
    FROM pesanan
    WHERE id_user = '$id_user'
    ORDER BY tanggal_pesanan DESC
");

if (!$queryPesanan) {
    die("Gagal mengambil data pesanan: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Campus Store</title>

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

        header {
            background: #004741;
            color: white;
            padding: 20px 7%;
        }

        header h2 {
            margin: 0;
        }

        .container {
            width: 86%;
            max-width: 1100px;
            margin: 35px auto;
        }

        .judul {
            color: #004741;
            margin-bottom: 25px;
        }

        .pesanan {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .pesanan-header {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }

        .pesanan-header h3 {
            margin: 0 0 7px;
            color: #004741;
        }

        .tanggal {
            color: #777;
            font-size: 13px;
        }

        .produk {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .produk p {
            margin: 5px 0;
        }

        .rincian {
            margin-top: 20px;
            background: #f8faf9;
            padding: 15px;
            border-radius: 8px;
        }

        .rincian p {
            margin: 8px 0;
        }

        .total {
            color: #004741;
            font-size: 19px;
            font-weight: bold;
        }

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            background: #e0f2ef;
            color: #004741;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .kosong {
            background: white;
            padding: 40px;
            text-align: center;
            border-radius: 12px;
        }

        .btn {
            display: inline-block;
            background: #087f70;
            color: white;
            padding: 10px 16px;
            border-radius: 7px;
            text-decoration: none;
            margin-top: 15px;
        }

        .btn:hover {
            background: #004741;
        }

        .kembali {
            display: inline-block;
            color: #087f70;
            text-decoration: none;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .container {
                width: 92%;
            }

            .pesanan {
                padding: 18px;
            }

            .produk {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <?php require_once "navbar.php"; ?>

<div class="container">

    <a href="index.php" class="kembali">← Kembali ke Beranda</a>

    <h1 class="judul">Pesanan Saya</h1>

    <?php if (mysqli_num_rows($queryPesanan) > 0): ?>

        <?php while ($pesanan = mysqli_fetch_assoc($queryPesanan)): ?>

            <div class="pesanan">

                <div class="pesanan-header">
                    <div>
                        <h3>Pesanan #<?php echo $pesanan['id_pesanan']; ?></h3>
                        <span class="tanggal">
                            <?php echo date('d-m-Y H:i', strtotime($pesanan['tanggal_pesanan'])); ?>
                        </span>
                    </div>

                    <div>
                        <span class="status">
                            <?php echo htmlspecialchars($pesanan['status']); ?>
                        </span>
                    </div>
                </div>

                <h4>Produk yang Dipesan</h4>

                <?php
                $id_pesanan = $pesanan['id_pesanan'];

                $queryDetail = mysqli_query($koneksi, "
                    SELECT detail_pesanan.*, produk.nama_produk
                    FROM detail_pesanan
                    LEFT JOIN produk
                        ON detail_pesanan.id_produk = produk.id_produk
                    WHERE detail_pesanan.id_pesanan = '$id_pesanan'
                ");
                ?>

                <?php while ($detail = mysqli_fetch_assoc($queryDetail)): ?>

                    <div class="produk">
                        <div>
                            <strong>
                                <?php echo htmlspecialchars($detail['nama_produk'] ?? 'Produk tidak tersedia'); ?>
                            </strong>

                            <p>
                                <?php echo $detail['jumlah']; ?> ×
                                Rp <?php echo number_format($detail['harga'], 0, ',', '.'); ?>
                            </p>
                        </div>

                        <strong>
                            Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?>
                        </strong>
                    </div>

                <?php endwhile; ?>

                <div class="rincian">

                    <p>
                        Metode Pembayaran:
                        <strong>
                            <?php echo htmlspecialchars($pesanan['metode_pembayaran'] ?? '-'); ?>
                        </strong>
                    </p>

                    <p>
                        Detail Pembayaran:
                        <strong>
                            <?php echo htmlspecialchars($pesanan['detail_pembayaran'] ?? '-'); ?>
                        </strong>
                    </p>

                    <p>
                        Status Pembayaran:
                        <span class="status">
                            <?php echo htmlspecialchars($pesanan['status_pembayaran'] ?? 'belum_dibayar'); ?>
                        </span>
                    </p>

                    <p>
                        Subtotal:
                        Rp <?php echo number_format($pesanan['subtotal'], 0, ',', '.'); ?>
                    </p>

                    <p>
                        Ongkir:
                        Rp <?php echo number_format($pesanan['ongkir'], 0, ',', '.'); ?>
                    </p>

                    <p class="total">
                        Total:
                        Rp <?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?>
                    </p>

                </div>

                <?php if (
                    in_array($pesanan['metode_pembayaran'], ['Transfer Bank', 'E-Wallet', 'QRIS']) &&
                    in_array($pesanan['status_pembayaran'], ['belum_dibayar', 'ditolak']) &&
                    $pesanan['status'] != 'dibatalkan'
                ): ?>

                    <a href="konfirmasi_pembayaran.php?id_pesanan=<?php echo $pesanan['id_pesanan']; ?>"
                       class="btn">
                        Upload Bukti Pembayaran
                    </a>

                <?php endif; ?>

                <?php if (
                    $pesanan['status'] == 'menunggu' &&
                    in_array($pesanan['status_pembayaran'], ['belum_dibayar', 'ditolak'])
                ): ?>

                    <form method="post" onsubmit="return confirm('Batalkan pesanan ini?');">
                        <button type="submit" name="batalkan" class="btn"
                                style="border:none; cursor:pointer;"
                                value="<?php echo (int) $pesanan['id_pesanan']; ?>">
                            Batalkan Pesanan
                        </button>
                    </form>

                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="kosong">
            <h3>Belum Ada Pesanan</h3>
            <p>Kamu belum memiliki riwayat pesanan di Campus Store.</p>
            <a href="produk.php" class="btn">Belanja Sekarang</a>
        </div>

    <?php endif; ?>

</div>

    <?php require_once "footer.php"; ?>