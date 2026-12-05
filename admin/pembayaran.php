
<?php
session_start();
require_once __DIR__ . "/../koneksi.php";

// Memastikan pengguna sudah login sebagai admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$jenis_pesan = "";

// Membuat token keamanan form
if (!isset($_SESSION['token_pembayaran'])) {
    $_SESSION['token_pembayaran'] = bin2hex(random_bytes(32));
}

// Proses verifikasi pembayaran
if (isset($_POST['verifikasi'])) {

    $id_pesanan = (int) $_POST['id_pesanan'];
    $aksi = $_POST['aksi'] ?? '';
    $token = $_POST['token'] ?? '';

    if (!hash_equals($_SESSION['token_pembayaran'], $token)) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenis_pesan = "error";

    } elseif (!in_array($aksi, ['setujui', 'tolak'])) {
        $pesan = "Tindakan tidak valid.";
        $jenis_pesan = "error";

    } else {

        if ($aksi == 'setujui') {

            $sql = "UPDATE pesanan
                    SET status_pembayaran = 'dibayar',
                        tanggal_pembayaran = COALESCE(tanggal_pembayaran, NOW()),
                        status = CASE
                            WHEN status = 'menunggu' THEN 'diproses'
                            ELSE status
                        END
                    WHERE id_pesanan = ?
                    AND status_pembayaran = 'menunggu_verifikasi'
                    AND status != 'dibatalkan'
                    AND bukti_pembayaran IS NOT NULL";

        } else {

            $sql = "UPDATE pesanan
                    SET status_pembayaran = 'ditolak'
                    WHERE id_pesanan = ?
                    AND status_pembayaran = 'menunggu_verifikasi'
                    AND status != 'dibatalkan'
                    AND bukti_pembayaran IS NOT NULL";
        }

        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("i", $id_pesanan);

        if ($stmt->execute()) {

            if ($stmt->affected_rows > 0) {

                if ($aksi == 'setujui') {
                    $pesan = "Pembayaran berhasil disetujui. Pesanan masuk ke tahap diproses.";
                } else {
                    $pesan = "Pembayaran berhasil ditolak.";
                }

                $jenis_pesan = "success";

            } else {
                $pesan = "Pembayaran tidak ditemukan atau sudah diverifikasi sebelumnya.";
                $jenis_pesan = "error";
            }

        } else {
            $pesan = "Terjadi kesalahan saat memperbarui pembayaran.";
            $jenis_pesan = "error";
        }
    }
}

// Mengambil daftar pembayaran yang menunggu verifikasi
$sql = "SELECT
            p.*,
            u.nama,
            u.email
        FROM pesanan p
        LEFT JOIN users u ON p.id_user = u.id_user
        WHERE p.status_pembayaran = 'menunggu_verifikasi'
        ORDER BY p.tanggal_pembayaran DESC";

$hasil = $koneksi->query($sql);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verifikasi Pembayaran - Admin Campus Store</title>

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
            max-width: 1150px;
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
            min-width: 850px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
            vertical-align: top;
            font-size: 14px;
        }

        th {
            background: #e8f3f1;
            color: #004741;
        }

        .bukti {
            width: 130px;
            height: 130px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .btn {
            border: none;
            padding: 10px 14px;
            border-radius: 6px;
            color: white;
            cursor: pointer;
            margin: 3px 0;
            font-size: 13px;
        }

        .setujui {
            background: #087f70;
        }

        .setujui:hover {
            background: #004741;
        }

        .tolak {
            background: #c0392b;
        }

        .tolak:hover {
            background: #922b21;
        }

        .kosong {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        .harga {
            color: #004741;
            font-weight: bold;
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
        <h2>Verifikasi Pembayaran</h2>
        <p>Periksa bukti pembayaran pelanggan dan tentukan status pembayarannya.</p>
    </div>

    <?php if ($pesan != ""): ?>
        <div class="pesan <?php echo $jenis_pesan; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <h3>Daftar Pembayaran Menunggu Verifikasi</h3>

        <div class="tabel-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Tanggal Pembayaran</th>
                        <th>Bukti Pembayaran</th>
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
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['nama'] ?? '-'); ?>
                                <br>
                                <small>
                                    <?php echo htmlspecialchars($row['email'] ?? '-'); ?>
                                </small>
                                <br>
                                <small>
                                    Penerima:
                                    <?php echo htmlspecialchars($row['nama_penerima']); ?>
                                </small>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['metode_pembayaran']); ?>
                                <br>
                                <?php echo htmlspecialchars($row['detail_pembayaran']); ?>
                            </td>

                            <td class="harga">
                                Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?>
                            </td>

                            <td>
                                <?php
                                if (!empty($row['tanggal_pembayaran'])) {
                                    echo date(
                                        'd-m-Y H:i',
                                        strtotime($row['tanggal_pembayaran'])
                                    );
                                } else {
                                    echo "-";
                                }
                                ?>
                            </td>

                            <td>

                                <?php if (!empty($row['bukti_pembayaran'])): ?>

                                    <?php
                                    $nama_file = basename($row['bukti_pembayaran']);
                                    $lokasi_foto = "../uploads/pembayaran/" . rawurlencode($nama_file);
                                    ?>

                                    <a href="<?php echo htmlspecialchars($lokasi_foto); ?>"
                                       target="_blank">

                                        <img
                                            src="<?php echo htmlspecialchars($lokasi_foto); ?>"
                                            class="bukti"
                                            alt="Bukti Pembayaran"
                                        >

                                    </a>

                                <?php else: ?>

                                    Tidak ada bukti

                                <?php endif; ?>

                            </td>

                            <td>

                                <form method="POST"
                                      onsubmit="return confirm('Yakin ingin menyetujui pembayaran ini?');">

                                    <input type="hidden" name="id_pesanan"
                                           value="<?php echo $row['id_pesanan']; ?>">

                                    <input type="hidden" name="token"
                                           value="<?php echo htmlspecialchars($_SESSION['token_pembayaran']); ?>">

                                    <input type="hidden" name="aksi" value="setujui">

                                    <button type="submit"
                                            name="verifikasi"
                                            class="btn setujui">
                                        Setujui
                                    </button>

                                </form>

                                <form method="POST"
                                      onsubmit="return confirm('Yakin ingin menolak pembayaran ini?');">

                                    <input type="hidden" name="id_pesanan"
                                           value="<?php echo $row['id_pesanan']; ?>">

                                    <input type="hidden" name="token"
                                           value="<?php echo htmlspecialchars($_SESSION['token_pembayaran']); ?>">

                                    <input type="hidden" name="aksi" value="tolak">

                                    <button type="submit"
                                            name="verifikasi"
                                            class="btn tolak">
                                        Tolak
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="kosong">
                            Belum ada pembayaran yang menunggu verifikasi.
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
