
<?php
session_start();
require_once __DIR__ . "/../koneksi.php";

// Memastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['id_user']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$jenis_pesan = "";

// PROSES PERUBAHAN STATUS PESANAN
if (isset($_POST['ubah_status'])) {

    $id_pesanan = (int) ($_POST['id_pesanan'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    $koneksi->begin_transaction();

    try {

        // Mengambil data pesanan
        $stmt = $koneksi->prepare(
            "SELECT * FROM pesanan
             WHERE id_pesanan = ?
             FOR UPDATE"
        );

        $stmt->bind_param("i", $id_pesanan);
        $stmt->execute();

        $pesanan = $stmt->get_result()->fetch_assoc();

        if (!$pesanan) {
            throw new Exception("Pesanan tidak ditemukan.");
        }

        $status_baru = "";
        $update_pembayaran_cod = false;

        // KONFIRMASI PESANAN
        if ($aksi == "konfirmasi") {

            if ($pesanan['status'] != 'menunggu') {
                throw new Exception("Pesanan tidak berada dalam status menunggu.");
            }

            if ($pesanan['metode_pembayaran'] == 'COD') {

                // COD boleh diproses meskipun belum dibayar
                $status_baru = 'diproses';

            } elseif (
                in_array($pesanan['metode_pembayaran'], [
                    'Transfer Bank',
                    'E-Wallet',
                    'QRIS'
                ]) &&
                $pesanan['status_pembayaran'] == 'dibayar'
            ) {

                // Pembayaran non-COD harus sudah disetujui
                $status_baru = 'diproses';

            } else {

                throw new Exception(
                    "Pesanan belum dapat dikonfirmasi. Pembayaran harus disetujui terlebih dahulu."
                );
            }

        // PESANAN DIKIRIM
        } elseif ($aksi == "kirim") {

            if ($pesanan['status'] != 'diproses') {
                throw new Exception("Pesanan belum berada dalam tahap diproses.");
            }

            if (
                $pesanan['metode_pembayaran'] != 'COD' &&
                $pesanan['status_pembayaran'] != 'dibayar'
            ) {
                throw new Exception("Pembayaran belum dikonfirmasi.");
            }

            $status_baru = 'dikirim';

        // PESANAN SELESAI
        } elseif ($aksi == "selesai") {

            if ($pesanan['status'] != 'dikirim') {
                throw new Exception("Pesanan belum dikirim.");
            }

            $status_baru = 'selesai';

            // COD dianggap dibayar setelah pesanan selesai diterima
            if ($pesanan['metode_pembayaran'] == 'COD') {
                $update_pembayaran_cod = true;
            }

        } else {

            throw new Exception("Aksi tidak valid.");
        }

        // Memperbarui status pesanan
        if ($update_pembayaran_cod) {

            $update = $koneksi->prepare(
                "UPDATE pesanan
                 SET status = ?,
                     status_pembayaran = 'dibayar',
                     tanggal_pembayaran = NOW()
                 WHERE id_pesanan = ?"
            );

        } else {

            $update = $koneksi->prepare(
                "UPDATE pesanan
                 SET status = ?
                 WHERE id_pesanan = ?"
            );
        }

        $update->bind_param("si", $status_baru, $id_pesanan);

        if (!$update->execute()) {
            throw new Exception("Gagal memperbarui status pesanan.");
        }

        $koneksi->commit();

        if ($aksi == "konfirmasi") {
            $pesan = "Pesanan berhasil dikonfirmasi dan masuk tahap diproses.";
        } elseif ($aksi == "kirim") {
            $pesan = "Status pesanan berhasil diubah menjadi dikirim.";
        } else {
            $pesan = "Pesanan berhasil diselesaikan.";
        }

        $jenis_pesan = "success";

    } catch (Exception $e) {

        $koneksi->rollback();

        $pesan = $e->getMessage();
        $jenis_pesan = "error";
    }
}

// MENGAMBIL SEMUA DATA PESANAN
$sql = "SELECT
            p.*,
            u.nama,
            u.email
        FROM pesanan p
        LEFT JOIN users u ON p.id_user = u.id_user
        ORDER BY p.tanggal_pesanan DESC";

$hasil = $koneksi->query($sql);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Pesanan - Campus Store</title>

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
            padding: 20px 7%;
        }

        header h2 {
            margin: 0 0 15px;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-size: 14px;
        }

        nav a:hover {
            color: #b5e5dc;
        }

        .container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .judul {
            margin-bottom: 25px;
        }

        .judul h2 {
            color: #004741;
            margin-bottom: 8px;
        }

        .judul p {
            color: #777;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .pesan {
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success {
            background: #d9f3e8;
            color: #176b45;
        }

        .error {
            background: #ffe1e1;
            color: #a52b2b;
        }

        .tabel-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
            vertical-align: top;
            font-size: 13px;
        }

        th {
            background: #e8f3f1;
            color: #004741;
        }

        .badge-status {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
            background: #eee;
        }

        .menunggu {
            background: #fff0c2;
            color: #896300;
        }

        .diproses {
            background: #dcecff;
            color: #205a91;
        }

        .dikirim {
            background: #e9defc;
            color: #6841a5;
        }

        .selesai {
            background: #d9f3e8;
            color: #176b45;
        }

        .dibatalkan {
            background: #ffe1e1;
            color: #a52b2b;
        }

        .dibayar {
            color: #176b45;
        }

        .belum_dibayar {
            color: #a36b00;
        }

        .ditolak {
            color: #a52b2b;
        }

        .harga {
            color: #004741;
            font-weight: bold;
        }

        .btn {
            display: inline-block;
            border: none;
            padding: 9px 12px;
            border-radius: 6px;
            color: white;
            cursor: pointer;
            font-size: 12px;
            margin: 3px 0;
        }

        .btn-konfirmasi {
            background: #087f70;
        }

        .btn-kirim {
            background: #2878b8;
        }

        .btn-selesai {
            background: #328451;
        }

        .btn:hover {
            opacity: 0.85;
        }

        .kosong {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        .detail-produk {
            line-height: 1.7;
        }

        .info-pembayaran {
            font-size: 12px;
            line-height: 1.7;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #777;
        }
    </style>
</head>

<body>

<header>

    <h2>CAMPUS STORE - ADMIN</h2>

    <nav>
        <a href="index.php">Dashboard</a>
        <a href="produk.php">Kelola Produk</a>
        <a href="pembayaran.php">Verifikasi Pembayaran</a>
        <a href="pesanan.php">Kelola Pesanan</a>
        <a href="../index.php">Lihat Website</a>
    </nav>

</header>

<div class="container">

    <div class="judul">
        <h2>Kelola Pesanan</h2>
        <p>Kelola konfirmasi pesanan dan proses pengiriman pelanggan.</p>
    </div>

    <?php if ($pesan != ""): ?>

        <div class="pesan <?php echo $jenis_pesan; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>

    <?php endif; ?>

    <div class="card">

        <h3>Daftar Semua Pesanan</h3>

        <div class="tabel-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Detail Produk</th>
                        <th>Pembayaran</th>
                        <th>Total</th>
                        <th>Status Pesanan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($hasil && $hasil->num_rows > 0): ?>

                    <?php $no = 1; ?>

                    <?php while ($row = $hasil->fetch_assoc()): ?>

                        <tr>

                            <td><?php echo $no++; ?></td>

                            <td>
                                <strong>
                                    #<?php echo $row['id_pesanan']; ?>
                                </strong>

                                <br><br>

                                <small>
                                    <?php echo date(
                                        'd-m-Y H:i',
                                        strtotime($row['tanggal_pesanan'])
                                    ); ?>
                                </small>
                            </td>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($row['nama_penerima']); ?>
                                </strong>

                                <br>

                                <small>
                                    <?php echo htmlspecialchars($row['email'] ?? '-'); ?>
                                </small>

                                <br>

                                <small>
                                    <?php echo htmlspecialchars($row['no_hp']); ?>
                                </small>

                                <br>

                                <small>
                                    <?php echo htmlspecialchars($row['alamat']); ?>
                                </small>
                            </td>

                            <td class="detail-produk">

                                <?php
                                $id_detail = (int) $row['id_pesanan'];

                                $detail = $koneksi->prepare(
                                    "SELECT
                                        dp.jumlah,
                                        dp.harga,
                                        dp.subtotal,
                                        pr.nama_produk
                                     FROM detail_pesanan dp
                                     LEFT JOIN produk pr
                                        ON dp.id_produk = pr.id_produk
                                     WHERE dp.id_pesanan = ?"
                                );

                                $detail->bind_param("i", $id_detail);
                                $detail->execute();

                                $hasil_detail = $detail->get_result();

                                while ($item = $hasil_detail->fetch_assoc()):
                                ?>

                                    <strong>
                                        <?php echo htmlspecialchars($item['nama_produk'] ?? 'Produk tidak tersedia'); ?>
                                    </strong>

                                    <br>

                                    <?php echo $item['jumlah']; ?> x
                                    Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?>

                                    <br><br>

                                <?php endwhile; ?>

                            </td>

                            <td class="info-pembayaran">

                                <strong>
                                    <?php echo htmlspecialchars($row['metode_pembayaran'] ?? 'Belum dipilih'); ?>
                                </strong>

                                <br>

                                <?php echo htmlspecialchars($row['detail_pembayaran'] ?? '-'); ?>

                                <br><br>

                                Status pembayaran:

                                <br>

                                <strong class="<?php echo htmlspecialchars($row['status_pembayaran']); ?>">
                                    <?php echo htmlspecialchars($row['status_pembayaran']); ?>
                                </strong>

                            </td>

                            <td class="harga">
                                Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?>
                            </td>

                            <td>

                                <span class="badge-status <?php echo htmlspecialchars($row['status']); ?>">
                                    <?php echo htmlspecialchars($row['status']); ?>
                                </span>

                            </td>

                            <td>

                                <?php if ($row['status'] == 'menunggu'): ?>

                                    <?php
                                    $boleh_konfirmasi = false;

                                    if ($row['metode_pembayaran'] == 'COD') {
                                        $boleh_konfirmasi = true;
                                    } elseif (
                                        in_array($row['metode_pembayaran'], [
                                            'Transfer Bank',
                                            'E-Wallet',
                                            'QRIS'
                                        ]) &&
                                        $row['status_pembayaran'] == 'dibayar'
                                    ) {
                                        $boleh_konfirmasi = true;
                                    }
                                    ?>

                                    <?php if ($boleh_konfirmasi): ?>

                                        <form method="POST"
                                              onsubmit="return confirm('Konfirmasi pesanan ini?');">

                                            <input type="hidden"
                                                   name="id_pesanan"
                                                   value="<?php echo $row['id_pesanan']; ?>">

                                            <input type="hidden"
                                                   name="aksi"
                                                   value="konfirmasi">

                                            <button type="submit"
                                                    name="ubah_status"
                                                    class="btn btn-konfirmasi">
                                                Konfirmasi Pesanan
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <small>
                                            Menunggu pembayaran disetujui.
                                        </small>

                                    <?php endif; ?>

                                <?php elseif ($row['status'] == 'diproses'): ?>

                                    <form method="POST"
                                          onsubmit="return confirm('Ubah status menjadi dikirim?');">

                                        <input type="hidden"
                                               name="id_pesanan"
                                               value="<?php echo $row['id_pesanan']; ?>">

                                        <input type="hidden"
                                               name="aksi"
                                               value="kirim">

                                        <button type="submit"
                                                name="ubah_status"
                                                class="btn btn-kirim">
                                            Tandai Dikirim
                                        </button>

                                    </form>

                                <?php elseif ($row['status'] == 'dikirim'): ?>

                                    <form method="POST"
                                          onsubmit="return confirm('Tandai pesanan sudah selesai diterima?');">

                                        <input type="hidden"
                                               name="id_pesanan"
                                               value="<?php echo $row['id_pesanan']; ?>">

                                        <input type="hidden"
                                               name="aksi"
                                               value="selesai">

                                        <button type="submit"
                                                name="ubah_status"
                                                class="btn btn-selesai">
                                            Selesaikan Pesanan
                                        </button>

                                    </form>

                                <?php elseif ($row['status'] == 'selesai'): ?>

                                    <small>Pesanan sudah selesai.</small>

                                <?php elseif ($row['status'] == 'dibatalkan'): ?>

                                    <small>Pesanan dibatalkan.</small>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="kosong">
                            Belum ada pesanan pelanggan.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<footer>
    &copy; <?php echo date('Y'); ?> Campus Store
</footer>

</body>
</html>
