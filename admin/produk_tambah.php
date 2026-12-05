
<?php
session_start();
require_once "../koneksi.php";

// Memastikan hanya admin yang bisa masuk
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = "";

// Mengambil kategori dari database
$queryKategori = mysqli_query(
    $koneksi,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

// Proses menyimpan produk
if (isset($_POST['simpan'])) {

    $nama_produk = trim($_POST['nama_produk']);
    $id_kategori = (int) $_POST['id_kategori'];
    $deskripsi = trim($_POST['deskripsi']);
    $harga = (float) $_POST['harga'];
    $stok = (int) $_POST['stok'];
    $ukuran = trim($_POST['ukuran']);

    // Validasi kategori
    $cekKategori = mysqli_prepare(
        $koneksi,
        "SELECT id_kategori FROM kategori WHERE id_kategori = ?"
    );

    mysqli_stmt_bind_param($cekKategori, "i", $id_kategori);
    mysqli_stmt_execute($cekKategori);
    $hasilKategori = mysqli_stmt_get_result($cekKategori);

    if (mysqli_num_rows($hasilKategori) == 0) {

        $pesan = "Kategori yang dipilih tidak ditemukan.";

    } elseif (
        $nama_produk == "" ||
        $deskripsi == "" ||
        $harga <= 0 ||
        $stok < 0 ||
        $ukuran == ""
    ) {

        $pesan = "Periksa kembali data produk yang kamu masukkan.";

    } elseif (
        !isset($_FILES['foto']) ||
        $_FILES['foto']['error'] != UPLOAD_ERR_OK
    ) {

        $pesan = "Silakan pilih foto produk terlebih dahulu.";

    } else {

        $folderUpload = "../uploads/";

        if (!is_dir($folderUpload)) {
            mkdir($folderUpload, 0755, true);
        }

        $fileSementara = $_FILES['foto']['tmp_name'];
        $ukuranFile = $_FILES['foto']['size'];

        $infoGambar = getimagesize($fileSementara);

        if ($infoGambar === false || $ukuranFile > 2 * 1024 * 1024) {

            $pesan = "Foto tidak valid atau ukurannya melebihi 2 MB.";

        } else {

            $tipeGambar = $infoGambar['mime'];

            $formatGambar = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatGambar[$tipeGambar])) {

                $pesan = "Format foto harus JPG, PNG, atau WEBP.";

            } else {

                $namaFile = bin2hex(random_bytes(16)) . '.' .
                    $formatGambar[$tipeGambar];

                $tujuanFile = $folderUpload . $namaFile;

                if (move_uploaded_file($fileSementara, $tujuanFile)) {

                    $status = ($stok > 0) ? 'tersedia' : 'habis';

                    $stmt = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO produk
                        (id_kategori, nama_produk, deskripsi, harga, stok, ukuran, foto, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "issdisss",
                        $id_kategori,
                        $nama_produk,
                        $deskripsi,
                        $harga,
                        $stok,
                        $ukuran,
                        $namaFile,
                        $status
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        mysqli_stmt_close($stmt);
                        mysqli_stmt_close($cekKategori);

                        header("Location: produk.php?pesan=berhasil");
                        exit;

                    } else {

                        if (file_exists($tujuanFile)) {
                            unlink($tujuanFile);
                        }

                        $pesan = "Gagal menyimpan produk: " . mysqli_stmt_error($stmt);
                        mysqli_stmt_close($stmt);
                    }

                } else {

                    $pesan = "Foto gagal diunggah. Periksa folder uploads.";
                }
            }
        }
    }

    mysqli_stmt_close($cekKategori);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk - Campus Store</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5f7f6;
            font-family: Arial, sans-serif;
            color: #333;
        }

        .container {
            width: 90%;
            max-width: 850px;
            margin: 40px auto;
        }

        .form-box {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        h1 {
            color: #004741;
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-family: inherit;
            font-size: 14px;
        }

        textarea {
            min-height: 110px;
            resize: vertical;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            background: #004741;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn:hover {
            background: #17645c;
        }

        .btn-kembali {
            background: #777;
        }

        .pesan {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .catatan {
            color: #777;
            font-size: 13px;
            margin-top: 7px;
        }

        @media (max-width: 600px) {
            .form-box {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="form-box">

        <h1>Tambah Produk</h1>

        <p>Masukkan informasi produk baru Campus Store.</p>

        <?php if ($pesan != "") { ?>
            <div class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php } ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Nama Produk</label>
                <input
                    type="text"
                    name="nama_produk"
                    placeholder="Contoh: Jaket Almamater"
                    required
                >
            </div>

            <div class="form-group">
                <label>Kategori Produk</label>

                <select name="id_kategori" required>
                    <option value="">-- Pilih Kategori --</option>

                    <?php while ($kategori = mysqli_fetch_assoc($queryKategori)) { ?>
                        <option value="<?php echo $kategori['id_kategori']; ?>">
                            <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                        </option>
                    <?php } ?>

                </select>
            </div>

            <div class="form-group">
                <label>Deskripsi Produk</label>
                <textarea
                    name="deskripsi"
                    placeholder="Masukkan deskripsi produk..."
                    required
                ></textarea>
            </div>

            <div class="form-group">
                <label>Harga Produk (Rp)</label>
                <input
                    type="number"
                    name="harga"
                    min="1"
                    placeholder="Contoh: 150000"
                    required
                >
            </div>

            <div class="form-group">
                <label>Jumlah Stok</label>
                <input
                    type="number"
                    name="stok"
                    min="0"
                    placeholder="Contoh: 20"
                    required
                >
            </div>

            <div class="form-group">
                <label>Ukuran Produk</label>
                <input
                    type="text"
                    name="ukuran"
                    placeholder="Contoh: S, M, L, XL atau All Size"
                    required
                >
            </div>

            <div class="form-group">
                <label>Foto Produk</label>
                <input
                    type="file"
                    name="foto"
                    accept=".jpg,.jpeg,.png,.webp"
                    required
                >
                <p class="catatan">
                    Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                </p>
            </div>

            <button type="submit" name="simpan" class="btn">
                Simpan Produk
            </button>

            <a href="index.php" class="btn btn-kembali">
                Kembali
            </a>

        </form>

    </div>

</div>

</body>
</html>
