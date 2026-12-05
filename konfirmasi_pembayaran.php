
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
require_once "koneksi.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

$id_pesanan = isset($_GET['id_pesanan'])
    ? (int) $_GET['id_pesanan']
    : 0;

if ($id_pesanan <= 0) {
    die("ID pesanan tidak ditemukan.");
}

// Ambil data pesanan
$stmt = $koneksi->prepare(
    "SELECT * FROM pesanan
     WHERE id_pesanan = ? AND id_user = ?"
);

$stmt->bind_param("ii", $id_pesanan, $id_user);
$stmt->execute();

$hasil = $stmt->get_result();

if ($hasil->num_rows != 1) {
    die("Pesanan tidak ditemukan.");
}

$pesanan = $hasil->fetch_assoc();

$pesan = "";
$jenis_pesan = "";

// Metode yang membutuhkan bukti pembayaran
$metode = $pesanan['metode_pembayaran'];

if ($metode == 'COD') {
    die("Pesanan COD tidak memerlukan upload bukti pembayaran.");
}

if (!in_array($metode, ['Transfer Bank', 'E-Wallet', 'QRIS'])) {
    die("Metode pembayaran tidak valid.");
}

// Proses upload bukti pembayaran
if (isset($_POST['upload_bukti'])) {

    if ($pesanan['status'] == 'dibatalkan') {
        $pesan = "Pesanan yang dibatalkan tidak dapat dibayar.";
        $jenis_pesan = "error";

    } elseif ($pesanan['status_pembayaran'] == 'dibayar') {
        $pesan = "Pesanan ini sudah dinyatakan lunas.";
        $jenis_pesan = "error";

    } elseif (
        !isset($_FILES['bukti_pembayaran']) ||
        $_FILES['bukti_pembayaran']['error'] != UPLOAD_ERR_OK
    ) {
        $pesan = "Silakan pilih gambar bukti pembayaran.";
        $jenis_pesan = "error";

    } else {

        $file = $_FILES['bukti_pembayaran'];

        // Batas ukuran file 2 MB
        if ($file['size'] > 2 * 1024 * 1024) {

            $pesan = "Ukuran gambar maksimal 2 MB.";
            $jenis_pesan = "error";

        } else {

            // Periksa apakah file benar-benar gambar
            $gambar = getimagesize($file['tmp_name']);

            if ($gambar === false) {

                $pesan = "File yang diunggah harus berupa gambar.";
                $jenis_pesan = "error";

            } else {

                $tipe = $gambar['mime'];

                $daftar_tipe = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($daftar_tipe[$tipe])) {

                    $pesan = "Format gambar harus JPG, PNG, atau WEBP.";
                    $jenis_pesan = "error";

                } else {

                    $folder = "uploads/pembayaran/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }

                    $nama_file = "bukti_" . $id_pesanan . "_" .
                        bin2hex(random_bytes(8)) . "." .
                        $daftar_tipe[$tipe];

                    $lokasi_file = $folder . $nama_file;

                    if (move_uploaded_file($file['tmp_name'], $lokasi_file)) {

                        $status_pembayaran = 'menunggu_verifikasi';
                        $tanggal_pembayaran = date('Y-m-d H:i:s');

                        $update = $koneksi->prepare(
                            "UPDATE pesanan
                             SET bukti_pembayaran = ?,
                                 status_pembayaran = ?,
                                 tanggal_pembayaran = ?
                             WHERE id_pesanan = ?
                             AND id_user = ?"
                        );

                        $update->bind_param(
                            "sssii",
                            $nama_file,
                            $status_pembayaran,
                            $tanggal_pembayaran,
                            $id_pesanan,
                            $id_user
                        );

                        if ($update->execute()) {

                            $pesan = "Bukti pembayaran berhasil diunggah. Silakan menunggu verifikasi admin.";
                            $jenis_pesan = "success";

                            $pesanan['bukti_pembayaran'] = $nama_file;
                            $pesanan['status_pembayaran'] = $status_pembayaran;
                            $pesanan['tanggal_pembayaran'] = $tanggal_pembayaran;

                        } else {

                            unlink($lokasi_file);

                            $pesan = "Gagal menyimpan bukti pembayaran ke database.";
                            $jenis_pesan = "error";
                        }

                    } else {

                        $pesan = "Gagal mengunggah gambar.";
                        $jenis_pesan = "error";
                    }
                }
            }
        }
    }
}

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Konfirmasi Pembayaran - Campus Store</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f5f7f7;
            color: #333;
        }

        header {
            background: #004741;
            color: white;
            padding: 20px 7%;
        }

        header h2 {
            font-size: 23px;
        }

        header p {
            color: #d4e5e2;
            font-size: 13px;
            margin-top: 5px;
        }

        .container {
            max-width: 750px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        h3 {
            color: #004741;
            margin-bottom: 18px;
        }

        .info p {
            margin-bottom: 12px;
            font-size: 14px;
        }

        .total {
            color: #004741;
            font-size: 21px;
            font-weight: bold;
        }

        .upload-area {
            border: 2px dashed #b5ceca;
            background: #f8fbfa;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            margin-top: 15px;
        }

        input[type="file"] {
            width: 100%;
            margin-top: 15px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 7px;
            background: white;
        }

        .btn {
            width: 100%;
            background: #004741;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 14px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 20px;
        }

        .btn:hover {
            background: #17645c;
        }

        .pesan {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            background: #e5f6ed;
            color: #176b3a;
        }

        .error {
            background: #fdeaea;
            color: #a52a2a;
        }

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            background: #fff3d6;
            color: #936400;
            font-size: 12px;
        }

        .bukti-lama {
            width: 100%;
            max-width: 250px;
            border-radius: 8px;
            margin-top: 12px;
            border: 1px solid #ddd;
        }

        .kembali {
            display: inline-block;
            color: #004741;
            text-decoration: none;
            font-size: 14px;
        }

        .kembali:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

<header>
    <h2>CAMPUS STORE</h2>
    <p>Konfirmasi Pembayaran</p>
</header>

<div class="container">

    <?php if ($pesan != ""): ?>
        <div class="pesan <?php echo $jenis_pesan; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <div class="card info">

        <h3>Informasi Pembayaran</h3>

        <p>
            Nomor Pesanan:
            <strong>#<?php echo $pesanan['id_pesanan']; ?></strong>
        </p>

        <p>
            Metode Pembayaran:
            <strong>
                <?php echo htmlspecialchars($pesanan['metode_pembayaran']); ?>
                -
                <?php echo htmlspecialchars($pesanan['detail_pembayaran']); ?>
            </strong>
        </p>

        <p>
            Total Pembayaran:
        </p>

        <p class="total">
            <?php echo rupiah($pesanan['total_harga']); ?>
        </p>

        <p>
            Status Pembayaran:
            <span class="status">
                <?php
                echo htmlspecialchars(
                    str_replace('_', ' ', $pesanan['status_pembayaran'])
                );
                ?>
            </span>
        </p>

    </div>

    <div class="card">

        <h3>Upload Bukti Pembayaran</h3>

        <?php if ($pesanan['status_pembayaran'] == 'dibayar'): ?>

            <p>Pembayaran pesanan ini sudah diverifikasi oleh admin.</p>

        <?php elseif ($pesanan['status_pembayaran'] == 'menunggu_verifikasi'): ?>

            <p>Bukti pembayaran sudah dikirim. Silakan menunggu pemeriksaan admin.</p>

            <?php if ($pesanan['bukti_pembayaran'] != ''): ?>
                <img
                    src="uploads/pembayaran/<?php echo htmlspecialchars($pesanan['bukti_pembayaran']); ?>"
                    class="bukti-lama"
                    alt="Bukti pembayaran"
                >
            <?php endif; ?>

        <?php elseif ($pesanan['status'] == 'dibatalkan'): ?>

            <p>Pesanan sudah dibatalkan. Upload pembayaran tidak tersedia.</p>

        <?php else: ?>

            <p style="font-size:14px; line-height:1.7;">
                Silakan unggah gambar bukti pembayaran sesuai metode yang dipilih.
                Ini hanya untuk simulasi sistem Campus Store, bukan transaksi uang sungguhan.
            </p>

            <form method="POST" enctype="multipart/form-data">

                <div class="upload-area">
                    <strong>Pilih Gambar Bukti Pembayaran</strong>

                    <p style="font-size:12px; color:#777; margin-top:8px;">
                        Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                    </p>

                    <input
                        type="file"
                        name="bukti_pembayaran"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >
                </div>

                <button
                    type="submit"
                    name="upload_bukti"
                    class="btn"
                >
                    Kirim Bukti Pembayaran
                </button>

            </form>

        <?php endif; ?>

    </div>

    <a href="pembayaran.php?id_pesanan=<?php echo $id_pesanan; ?>" class="kembali">
        &larr; Kembali ke halaman pembayaran
    </a>

</div>

</body>
</html>
