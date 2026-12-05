
<?php
session_start();
require_once "../koneksi.php";

// Memastikan hanya admin yang bisa masuk
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

// Memeriksa ID produk
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: produk.php");
    exit;
}

$id_produk = (int) $_GET['id'];
$pesan = "";

// Mengambil data produk
$stmt = $koneksi->prepare(
    "SELECT * FROM produk WHERE id_produk = ?"
);

$stmt->bind_param("i", $id_produk);
$stmt->execute();

$hasil = $stmt->get_result();
$produk = $hasil->fetch_assoc();
$stmt->close();

if (!$produk) {
    die("Produk tidak ditemukan.");
}

// Mengambil kategori
$queryKategori = $koneksi->query(
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

// Proses update produk
if (isset($_POST['update'])) {

    $nama_produk = trim($_POST['nama_produk']);
    $id_kategori = (int) $_POST['id_kategori'];
    $deskripsi = trim($_POST['deskripsi']);
    $harga = (float) $_POST['harga'];
    $stok = (int) $_POST['stok'];
    $ukuran = trim($_POST['ukuran']);

    $foto = $produk['foto'];

    if ($nama_produk == "" || $id_kategori <= 0 || $harga < 0 || $stok < 0) {

        $pesan = "Mohon isi data produk dengan benar.";

    } else {

        // Memeriksa foto baru
        if (
            isset($_FILES['foto']) &&
            $_FILES['foto']['error'] != UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['foto']['error'] != UPLOAD_ERR_OK) {

                $pesan = "Upload foto gagal.";

            } else {

                $namaFile = $_FILES['foto']['name'];
                $tmpFile = $_FILES['foto']['tmp_name'];
                $ukuranFile = $_FILES['foto']['size'];

                $ekstensi = strtolower(
                    pathinfo($namaFile, PATHINFO_EXTENSION)
                );

                $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ekstensi, $ekstensiValid)) {

                    $pesan = "Format foto harus JPG, JPEG, PNG, atau WEBP.";

                } elseif ($ukuranFile > 2 * 1024 * 1024) {

                    $pesan = "Ukuran foto maksimal 2 MB.";

                } elseif (getimagesize($tmpFile) === false) {

                    $pesan = "File yang dipilih bukan gambar yang valid.";

                } else {

                    $folder = "../uploads/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }

                    $namaBaru = uniqid("produk_") . "." . $ekstensi;

                    if (move_uploaded_file($tmpFile, $folder . $namaBaru)) {
                        $foto = $namaBaru;
                    } else {
                        $pesan = "Gagal menyimpan foto baru.";
                    }
                }
            }
        }

        // Memperbarui data jika tidak ada error
        if ($pesan == "") {

            $status = ($stok > 0) ? "tersedia" : "habis";

            $stmtUpdate = $koneksi->prepare(
                "UPDATE produk SET
                    id_kategori = ?,
                    nama_produk = ?,
                    deskripsi = ?,
                    harga = ?,
                    stok = ?,
                    ukuran = ?,
                    foto = ?,
                    status = ?
                 WHERE id_produk = ?"
            );

            $stmtUpdate->bind_param(
                "issdisssi",
                $id_kategori,
                $nama_produk,
                $deskripsi,
                $harga,
                $stok,
                $ukuran,
                $foto,
                $status,
                $id_produk
            );

            if ($stmtUpdate->execute()) {

                // Hapus foto lama jika foto diganti
                if ($foto != $produk['foto']) {

                    $fotoLama = basename($produk['foto']);

                    if ($fotoLama != '') {

                        $cek = $koneksi->prepare(
                            "SELECT COUNT(*) AS jumlah
                             FROM produk WHERE foto = ?"
                        );

                        $cek->bind_param("s", $produk['foto']);
                        $cek->execute();

                        $hasilCek = $cek->get_result();
                        $dataCek = $hasilCek->fetch_assoc();

                        $cek->close();

                        if ($dataCek['jumlah'] == 0) {

                            $lokasiLama = "../uploads/" . $fotoLama;

                            if (is_file($lokasiLama)) {
                                unlink($lokasiLama);
                            }
                        }
                    }
                }

                header("Location: produk.php?pesan=edit_berhasil");
                exit;

            } else {

                $pesan = "Gagal memperbarui produk: " . $stmtUpdate->error;

            }

            $stmtUpdate->close();
        }
    }
}

// Mengambil ulang kategori jika diperlukan
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Produk - Campus Store</title>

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

        .sidebar {
            width: 240px;
            height: 100vh;
            position: fixed;
            background: #004741;
            padding: 30px 20px;
            color: white;
        }

        .sidebar h2 {
            font-size: 22px;
            margin-top: 0;
        }

        .sidebar p {
            color: #cbdad6;
            font-size: 13px;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px 15px;
            margin-bottom: 8px;
            border-radius: 7px;
        }

        .sidebar a:hover,
        .sidebar a.aktif {
            background: #17645c;
        }

        .content {
            margin-left: 240px;
            padding: 35px;
        }

        h1 {
            color: #004741;
            margin-top: 0;
        }

        .form-box {
            max-width: 750px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        label {
            display: block;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 8px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            margin-bottom: 20px;
            font-family: Arial, sans-serif;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        .foto-lama {
            width: 130px;
            height: 130px;
            object-fit: contain;
            background: #f5f5f5;
            border-radius: 8px;
            display: block;
            margin-bottom: 15px;
        }

        .btn {
            display: inline-block;
            padding: 12px 18px;
            background: #004741;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        .btn:hover {
            background: #17645c;
        }

        .btn-kembali {
            background: #777;
            margin-left: 8px;
        }

        .pesan {
            padding: 13px;
            background: #f8d7da;
            color: #842029;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        @media (max-width: 700px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .content {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">

    <h2>CAMPUS STORE</h2>
    <p>ADMINISTRATION PANEL</p>

    <a href="index.php">Dashboard</a>
    <a href="produk.php" class="aktif">Kelola Produk</a>
    <a href="produk_tambah.php">Tambah Produk</a>
    <a href="../index.php">Lihat Website</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="content">

    <h1>Edit Produk</h1>

    <div class="form-box">

        <?php if ($pesan != "") { ?>
            <div class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <form method="POST" enctype="multipart/form-data">

            <label>Nama Produk</label>

            <input
                type="text"
                name="nama_produk"
                value="<?php echo htmlspecialchars($produk['nama_produk']); ?>"
                required
            >

            <label>Kategori Produk</label>

            <select name="id_kategori" required>

                <option value="">Pilih Kategori</option>

                <?php while ($kategori = $queryKategori->fetch_assoc()) { ?>

                    <option
                        value="<?php echo $kategori['id_kategori']; ?>"
                        <?php echo ($produk['id_kategori'] == $kategori['id_kategori']) ? 'selected' : ''; ?>
                    >
                        <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                    </option>

                <?php } ?>

            </select>

            <label>Deskripsi Produk</label>

            <textarea name="deskripsi"><?php echo htmlspecialchars($produk['deskripsi']); ?></textarea>

            <label>Harga Produk</label>

            <input
                type="number"
                name="harga"
                min="0"
                step="1"
                value="<?php echo htmlspecialchars($produk['harga']); ?>"
                required
            >

            <label>Stok Produk</label>

            <input
                type="number"
                name="stok"
                min="0"
                value="<?php echo htmlspecialchars($produk['stok']); ?>"
                required
            >

            <label>Ukuran Produk</label>

            <input
                type="text"
                name="ukuran"
                value="<?php echo htmlspecialchars($produk['ukuran']); ?>"
                placeholder="Contoh: S, M, L, XL"
            >

            <label>Foto Produk Saat Ini</label>

            <?php
            $fotoLama = trim($produk['foto']);

            if ($fotoLama != '') {

                if (preg_match('/^https?:\/\//i', $fotoLama)) {
                    $alamatFoto = $fotoLama;
                } else {
                    $alamatFoto = "../uploads/" . basename($fotoLama);
                }
            } else {
                $alamatFoto = "";
            }
            ?>

            <?php if ($alamatFoto != '') { ?>

                <img
                    src="<?php echo htmlspecialchars($alamatFoto); ?>"
                    class="foto-lama"
                    alt="Foto produk saat ini"
                >

            <?php } else { ?>

                <p>Belum ada foto produk.</p>

            <?php } ?>

            <label>Ganti Foto Produk (Opsional)</label>

            <input
                type="file"
                name="foto"
                accept=".jpg,.jpeg,.png,.webp"
            >

            <p style="font-size:12px;color:#777;">
                Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
            </p>

            <button type="submit" name="update" class="btn">
                Simpan Perubahan
            </button>

            <a href="produk.php" class="btn btn-kembali">
                Kembali
            </a>

        </form>

    </div>

</div>

</body>
</html>
