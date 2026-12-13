<?php
session_start();
require_once "koneksi.php";

// Pastikan pengguna sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

if (!isset($_GET['id_pesanan'])) {
    header("Location: index.php");
    exit;
}

$id_pesanan = (int) $_GET['id_pesanan'];

// Ambil data pesanan milik pengguna yang sedang login
$query = $koneksi->prepare(
    "SELECT * FROM pesanan WHERE id_pesanan = ? AND id_user = ?"
);
$query->bind_param("ii", $id_pesanan, $id_user);
$query->execute();

$pesanan = $query->get_result()->fetch_assoc();
$query->close();

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

$pesan = "";

// Daftar metode pembayaran yang diperbolehkan
$metode_valid = [
    "COD" => ["Bayar saat barang diterima"],
    "Transfer Bank" => ["BRI", "BNI", "BCA", "Mandiri"],
    "E-Wallet" => ["DANA", "OVO", "GoPay"],
    "QRIS" => ["QRIS"]
];

// Proses pemilihan metode pembayaran
if (isset($_POST['pilih_pembayaran'])) {

    $metode = trim($_POST['metode_pembayaran'] ?? '');
    $detail = trim($_POST['detail_pembayaran'] ?? '');

    if (
        !isset($metode_valid[$metode]) ||
        !in_array($detail, $metode_valid[$metode], true)
    ) {
        $pesan = "Metode pembayaran tidak valid.";

    } elseif ($pesanan['status'] == 'dibatalkan') {
        $pesan = "Pesanan sudah dibatalkan.";

    } elseif ($pesanan['status_pembayaran'] == 'dibayar') {
        $pesan = "Pesanan sudah dibayar.";

    } elseif ($pesanan['status'] != 'menunggu') {
        $pesan = "Metode tidak bisa diubah karena pesanan sudah diproses.";

    } else {

        // Simpan metode pembayaran
        $update = $koneksi->prepare("
            UPDATE pesanan
            SET metode_pembayaran = ?,
                detail_pembayaran = ?,
                status_pembayaran = 'belum_dibayar',
                bukti_pembayaran = NULL,
                tanggal_pembayaran = NULL
            WHERE id_pesanan = ?
            AND id_user = ?
        ");

        $update->bind_param(
            "ssii",
            $metode,
            $detail,
            $id_pesanan,
            $id_user
        );

        if ($update->execute()) {

            $update->close();

            // PERBAIKAN:
            // Jika pengguna memilih COD, langsung ke detail pesanan.
            if ($metode === "COD") {
                header(
                    "Location: pesanan_saya.php?cod=berhasil&id_pesanan=" .
                    $id_pesanan
                );
                exit;
            }

            // Metode selain COD tetap menuju halaman pembayaran.
            header(
                "Location: pembayaran.php?id_pesanan=" . $id_pesanan
            );
            exit;

        } else {
            $pesan = "Gagal menyimpan metode pembayaran.";
            $update->close();
        }
    }
}

// Ambil ulang data pesanan
$query = $koneksi->prepare(
    "SELECT * FROM pesanan WHERE id_pesanan = ? AND id_user = ?"
);
$query->bind_param("ii", $id_pesanan, $id_user);
$query->execute();

$pesanan = $query->get_result()->fetch_assoc();
$query->close();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pembayaran - Campus Store</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f7f6;
            color: #333;
        }

        header {
            background: #004741;
            color: white;
            padding: 20px 8%;
        }

        header h2 {
            margin: 0;
        }

        .container {
            max-width: 850px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            padding: 25px;
            margin-bottom: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        h3 {
            color: #004741;
            margin-top: 0;
        }

        .total {
            font-size: 25px;
            font-weight: bold;
            color: #004741;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
        }

        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 7px;
        }

        button,
        .btn {
            display: inline-block;
            background: #087f70;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            margin-top: 15px;
        }

        button:hover,
        .btn:hover {
            background: #004741;
        }

        .info {
            background: #e8f5f2;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .pesan {
            background: #fff3cd;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .status {
            font-weight: bold;
            color: #087f70;
        }

        .btn-upload {
            display: inline-block;
            background: #004741;
            color: white;
            padding: 13px 20px;
            border-radius: 7px;
            text-decoration: none;
            margin-top: 18px;
        }

        .btn-upload:hover {
            background: #087f70;
        }

        @media (max-width: 600px) {
            .container {
                margin-top: 20px;
            }

            .card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>
    <?php require_once "navbar.php"; ?>

<div class="container">

    <!-- RINGKASAN PESANAN -->
    <div class="card">

        <h3>Ringkasan Pesanan</h3>

        <p>
            Nomor Pesanan:
            #<?php echo htmlspecialchars($pesanan['id_pesanan']); ?>
        </p>

        <p>
            Nama Penerima:
            <?php echo htmlspecialchars($pesanan['nama_penerima']); ?>
        </p>

        <p>Total Pembayaran:</p>

        <div class="total">
            Rp <?php echo number_format($pesanan['total_harga'], 0, ',', '.'); ?>
        </div>

        <p>
            Status Pesanan:
            <?php echo htmlspecialchars($pesanan['status']); ?>
        </p>

        <p>
            Status Pembayaran:
            <span class="status">
                <?php echo htmlspecialchars($pesanan['status_pembayaran']); ?>
            </span>
        </p>

    </div>

    <!-- PILIH METODE PEMBAYARAN -->
    <div class="card">

        <h3>Pilih Metode Pembayaran</h3>

        <?php if ($pesan != ""): ?>
            <div class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <?php if (
            $pesanan['status'] == 'menunggu' &&
            $pesanan['status_pembayaran'] != 'dibayar'
        ): ?>

            <form method="POST">

                <label>Metode Pembayaran</label>

                <select name="metode_pembayaran" id="metode" required>
                    <option value="">-- Pilih Metode --</option>
                    <option value="COD">COD (Bayar di Tempat)</option>
                    <option value="Transfer Bank">Transfer Bank</option>
                    <option value="E-Wallet">E-Wallet</option>
                    <option value="QRIS">QRIS</option>
                </select>

                <label>Jenis Pembayaran</label>

                <select name="detail_pembayaran" id="detail" required>
                    <option value="">-- Pilih Jenis --</option>
                </select>

                <button type="submit" name="pilih_pembayaran">
                    Simpan Metode Pembayaran
                </button>

            </form>

        <?php endif; ?>

        <!-- INFORMASI METODE YANG DIPILIH -->
        <?php if (!empty($pesanan['metode_pembayaran'])): ?>

            <div class="info">

                <strong>Metode yang Dipilih:</strong>
                <?php echo htmlspecialchars($pesanan['metode_pembayaran']); ?>

                <br>

                <strong>Detail Pembayaran:</strong>
                <?php echo htmlspecialchars($pesanan['detail_pembayaran']); ?>

                <?php if ($pesanan['metode_pembayaran'] == 'COD'): ?>

                    <p>
                        Silakan lakukan pembayaran saat barang diterima.
                    </p>

                <?php else: ?>

                    <p>
                        Ini merupakan simulasi pembayaran untuk keperluan
                        proyek Campus Store. Tidak perlu melakukan transfer
                        uang sungguhan.
                    </p>

                <?php endif; ?>

            </div>

        <?php endif; ?>

        <!-- TOMBOL UPLOAD BUKTI PEMBAYARAN -->
        <?php if (
            in_array(
                $pesanan['metode_pembayaran'],
                ['Transfer Bank', 'E-Wallet', 'QRIS']
            ) &&
            in_array(
                $pesanan['status_pembayaran'],
                ['belum_dibayar', 'ditolak']
            ) &&
            $pesanan['status'] != 'dibatalkan'
        ): ?>

            <a
                href="konfirmasi_pembayaran.php?id_pesanan=<?php echo $id_pesanan; ?>"
                class="btn-upload"
            >
                Upload Bukti Pembayaran
            </a>

        <?php endif; ?>

        <!-- STATUS MENUNGGU VERIFIKASI -->
        <?php if ($pesanan['status_pembayaran'] == 'menunggu_verifikasi'): ?>

            <div class="info">
                Bukti pembayaran sudah dikirim dan sedang menunggu
                verifikasi admin.
            </div>

        <?php endif; ?>

        <!-- STATUS SUDAH DIBAYAR -->
        <?php if ($pesanan['status_pembayaran'] == 'dibayar'): ?>

            <div class="info">
                Pembayaran telah dikonfirmasi oleh admin.
            </div>

        <?php endif; ?>

        <!-- STATUS DITOLAK -->
        <?php if ($pesanan['status_pembayaran'] == 'ditolak'): ?>

            <div class="pesan">
                Bukti pembayaran ditolak. Silakan upload ulang bukti pembayaran.
            </div>

        <?php endif; ?>

        <!-- PESANAN DIBATALKAN -->
        <?php if ($pesanan['status'] == 'dibatalkan'): ?>

            <div class="pesan">
                Pesanan ini sudah dibatalkan.
            </div>

        <?php endif; ?>

    </div>

    <a href="index.php" class="btn">Kembali ke Beranda</a>

</div>

<script>
const metode = document.getElementById("metode");
const detail = document.getElementById("detail");

const pilihan = {
    "COD": ["Bayar saat barang diterima"],
    "Transfer Bank": ["BRI", "BNI", "BCA", "Mandiri"],
    "E-Wallet": ["DANA", "OVO", "GoPay"],
    "QRIS": ["QRIS"]
};

if (metode && detail) {

    metode.addEventListener("change", function () {

        detail.innerHTML = '<option value="">-- Pilih Jenis --</option>';

        const daftar = pilihan[this.value] || [];

        daftar.forEach(function (item) {

            const option = document.createElement("option");

            option.value = item;
            option.textContent = item;

            detail.appendChild(option);

        });

    });

}
</script>

    <?php require_once "footer.php"; ?>