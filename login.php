<?php
session_start();
require_once "koneksi.php";

if (isset($_SESSION['id_user'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/index.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$pesan = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $koneksi->prepare(
        "SELECT id_user, nama, email, password, role 
         FROM users 
         WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $hasil = $stmt->get_result();

    if ($hasil->num_rows == 1) {
        $user = $hasil->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] == 'admin') {
                header("Location: admin/index.php");
            } else {
                header("Location: index.php");
            }

            exit;

        } else {
            $pesan = "Email atau password salah.";
        }

    } else {
        $pesan = "Email atau password salah.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Campus Store</title>

    <link rel="stylesheet" href="style.css">
    <style>
        .login-section {
            min-height: 70vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 60px 20px;
            background: #f3f6fa;
        }

        .login-box {
            background: #ffffff;
            width: min(100%, 420px);
            padding: 40px;
            border: 1px solid #ddd;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border-radius: 4px;
        }

        .login-box h1 {
            margin-top: 0;
            margin-bottom: 10px;
            text-align: center;
            font-size: 28px;
            letter-spacing: 1px;
        }

        .login-box .description {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            font-size: 14px;
            font-family: inherit;
            box-sizing: border-box;
            border-radius: 4px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #222;
        }

        .btn-login {
            width: 100%;
            display: block;
            text-align: center;
            padding: 12px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            box-sizing: border-box;
        }

        .pesan {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
            border-radius: 4px;
            border: 1px solid #f5c2c7;
        }

        .register {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #555;
        }

        .register a {
            color: #222;
            font-weight: bold;
            text-decoration: none;
        }

        .register a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-box {
                padding: 30px 20px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">CAMPUS STORE</div>

    <nav>
        <a href="index.php">BERANDA</a>
        <a href="produk.php">PRODUK</a>
        <a href="index.php#kategori">KATEGORI</a>
        <a href="index.php#tentang">TENTANG</a>
    </nav>

    <div class="header-right">
        <form class="header-search" action="produk.php" method="get" role="search">
            <input type="search" name="q" placeholder="Cari produk..." aria-label="Cari produk">
            <button type="submit">Cari</button>
        </form>
        <a href="keranjang.php">🛒</a>
        <a href="login.php" aria-label="Masuk">👤</a>
    </div>
</header>

<section class="login-section">
    <div class="login-box">
        <h1>LOGIN</h1>
        <p class="description">
            Masuk ke akun Campus Store kamu
        </p>

        <?php if ($pesan != ""): ?>
            <div class="pesan">
                <?php echo $pesan; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Masukkan email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <button
                type="submit"
                name="login"
                class="btn btn-login"
            >
                LOGIN
            </button>
        </form>

        <div class="register">
            Belum punya akun?
            <a href="register.php">DAFTAR SEKARANG</a>
        </div>
    </div>
</section>

<footer>
    <p>© 2026 Campus Store</p>
</footer>

</body>
</html>