
<?php
session_start();
require_once "koneksi.php";

// Pastikan pengguna sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$pesan = "";
$error = "";

// Ambil data pengguna
$stmt = $koneksi->prepare("
    SELECT id_user, nama, email, no_hp, alamat
    FROM users
    WHERE id_user = ?
");

$stmt->bind_param("i", $id_user);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "Data pengguna tidak ditemukan.";
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();


// Proses simpan perubahan profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $password_baru = $_POST['password_baru'] ?? '';

    if ($nama == '' || $email == '' || $no_hp == '' || $alamat == '') {

        $error = "Semua data profil wajib diisi.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Format email tidak valid.";

    } else {

        // Cek apakah email sudah digunakan pengguna lain
        $stmtCek = $koneksi->prepare("
            SELECT id_user
            FROM users
            WHERE email = ? AND id_user != ?
        ");

        $stmtCek->bind_param("si", $email, $id_user);
        $stmtCek->execute();

        $hasilCek = $stmtCek->get_result();

        if ($hasilCek->num_rows > 0) {

            $error = "Email sudah digunakan akun lain.";

        } else {

            if ($password_baru != '') {

                if (strlen($password_baru) < 8) {

                    $error = "Password baru minimal 8 karakter.";

                } else {

                    $password_hash = password_hash(
                        $password_baru,
                        PASSWORD_DEFAULT
                    );

                    $stmtUpdate = $koneksi->prepare("
                        UPDATE users
                        SET nama = ?,
                            email = ?,
                            no_hp = ?,
                            alamat = ?,
                            password = ?
                        WHERE id_user = ?
                    ");

                    $stmtUpdate->bind_param(
                        "sssssi",
                        $nama,
                        $email,
                        $no_hp,
                        $alamat,
                        $password_hash,
                        $id_user
                    );

                    if ($stmtUpdate->execute()) {
                        $pesan = "Profil dan password berhasil diperbarui.";
                    } else {
                        $error = "Gagal memperbarui profil.";
                    }

                    $stmtUpdate->close();
                }

            } else {

                $stmtUpdate = $koneksi->prepare("
                    UPDATE users
                    SET nama = ?,
                        email = ?,
                        no_hp = ?,
                        alamat = ?
                    WHERE id_user = ?
                ");

                $stmtUpdate->bind_param(
                    "ssssi",
                    $nama,
                    $email,
                    $no_hp,
                    $alamat,
                    $id_user
                );

                if ($stmtUpdate->execute()) {
                    $pesan = "Profil berhasil diperbarui.";
                } else {
                    $error = "Gagal memperbarui profil.";
                }

                $stmtUpdate->close();
            }

            // Perbarui session jika nama atau email berubah
            if ($pesan != '') {
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;

                $user['nama'] = $nama;
                $user['email'] = $email;
                $user['no_hp'] = $no_hp;
                $user['alamat'] = $alamat;
            }
        }

        $stmtCek->close();
    }

    // Ambil kembali data terbaru dari database
    $stmtRefresh = $koneksi->prepare("
        SELECT id_user, nama, email, no_hp, alamat
        FROM users
        WHERE id_user = ?
    ");

    $stmtRefresh->bind_param("i", $id_user);
    $stmtRefresh->execute();

    $hasilRefresh = $stmtRefresh->get_result();

    if ($hasilRefresh->num_rows > 0) {
        $user = $hasilRefresh->fetch_assoc();
    }

    $stmtRefresh->close();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Saya - Campus Store</title>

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
            gap: 22px;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .container {
            max-width: 750px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .judul {
            margin-bottom: 25px;
        }

        .judul h1 {
            color: #004741;
            margin-bottom: 8px;
        }

        .judul p {
            color: #777;
            font-size: 14px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #344b46;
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
            min-height: 100px;
            resize: vertical;
        }

        .form-group small {
            display: block;
            color: #888;
            margin-top: 7px;
        }

        .password-section {
            border-top: 1px solid #eee;
            padding-top: 22px;
            margin-top: 25px;
        }

        .password-section h3 {
            color: #004741;
            margin-bottom: 18px;
        }

        .btn-simpan {
            background: #004741;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-simpan:hover {
            background: #17645c;
        }

        .btn-kembali {
            display: inline-block;
            margin-left: 12px;
            color: #17645c;
            text-decoration: none;
        }

        .pesan {
            background: #e2f4e9;
            color: #21834a;
            padding: 13px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .error {
            background: #fbe5e5;
            color: #b02a37;
            padding: 13px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            header {
                flex-wrap: wrap;
                gap: 15px;
            }

            nav {
                flex-wrap: wrap;
            }

            .card {
                padding: 20px;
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
        <a href="keranjang.php">KERANJANG</a>
    </nav>

</header>


<div class="container">

    <div class="judul">
        <h1>Profil Saya</h1>
        <p>Kelola informasi akun dan data pribadi Anda.</p>
    </div>

    <div class="card">

        <?php if ($pesan != ''): ?>
            <div class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <?php if ($error != ''): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>


        <form method="POST">

            <div class="form-group">
                <label>Nama Lengkap</label>

                <input
                    type="text"
                    name="nama"
                    value="<?php echo htmlspecialchars($user['nama'] ?? ''); ?>"
                    required
                >
            </div>


            <div class="form-group">
                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                    required
                >
            </div>


            <div class="form-group">
                <label>Nomor HP</label>

                <input
                    type="text"
                    name="no_hp"
                    value="<?php echo htmlspecialchars($user['no_hp'] ?? ''); ?>"
                    required
                >
            </div>


            <div class="form-group">
                <label>Alamat Lengkap</label>

                <textarea
                    name="alamat"
                    required
                ><?php echo htmlspecialchars($user['alamat'] ?? ''); ?></textarea>
            </div>


            <div class="password-section">

                <h3>Ganti Password</h3>

                <div class="form-group">
                    <label>Password Baru</label>

                    <input
                        type="password"
                        name="password_baru"
                        placeholder="Kosongkan jika tidak ingin mengganti password"
                    >

                    <small>
                        Minimal 8 karakter. Kosongkan jika password tidak ingin diubah.
                    </small>
                </div>

            </div>


            <button type="submit" class="btn-simpan">
                SIMPAN PERUBAHAN
            </button>

            <a href="index.php" class="btn-kembali">
                Kembali
            </a>

        </form>

    </div>

</div>

</body>
</html>
