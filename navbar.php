<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!-- LIQUID GLASS NAVBAR -->
<nav class="liquid-navbar">
  <div class="nav-container">
    <a href="index.php" class="nav-logo">
      CAMPUS STORE
    </a>

    <div class="nav-links">
      <a href="index.php">BERANDA</a>
      <a href="produk.php">PRODUK</a>
      <a href="kategori.php">KATEGORI</a>
      <a href="tentang.php">TENTANG</a>

      <?php if (isset($_SESSION['id_user'])): ?>
        <a href="profil.php">PROFIL SAYA</a>
        <a href="keranjang.php">KERANJANG</a>
        <a href="pesanan_saya.php">PESANAN SAYA</a>
        <a href="logout.php" class="nav-logout">LOGOUT</a>
      <?php else: ?>
        <a href="login.php">LOGIN</a>
        <a href="register.php" class="nav-register">DAFTAR</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<style>
  /* ========== LIQUID GLASS NAVBAR ========== */
  .liquid-navbar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    width: 100%;
    backdrop-filter: blur(28px) saturate(180%);
    -webkit-backdrop-filter: blur(28px) saturate(180%);
    background: rgba(255, 255, 255, 0.55);
    border-bottom: 1px solid rgba(255, 255, 255, 0.45);
    box-shadow: 0 8px 32px rgba(0, 71, 65, 0.08);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  }

  .liquid-navbar.scrolled {
    background: rgba(255, 255, 255, 0.75);
    box-shadow: 0 12px 40px rgba(0, 71, 65, 0.12);
    padding: 0.85rem 5%;
  }

  .nav-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 1.1rem 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: padding 0.3s ease;
  }

  .nav-logo {
    font-size: 1.5rem;
    font-weight: 800;
    letter-spacing: -0.5px;
    color: #004741;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 10px;
    filter: drop-shadow(0 2px 4px rgba(0, 71, 65, 0.1));
    z-index: 1001;
  }

  .nav-logo::before {
    content: "";
    width: 30px;
    height: 30px;
    background: linear-gradient(135deg, #004741, #17645c);
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0, 71, 65, 0.3);
  }

  .nav-links {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
  }

  .nav-links a {
    text-decoration: none;
    font-size: 0.88rem;
    font-weight: 600;
    color: #004741;
    padding: 0.75rem 1.35rem;
    border-radius: 16px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.5);
    border: 1px solid rgba(255, 255, 255, 0.35);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
  }

  .nav-links a::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(0, 71, 65, 0.08), transparent);
    opacity: 0;
    transition: opacity 0.3s ease;
  }

  .nav-links a:hover::before {
    opacity: 1;
  }

  .nav-links a:hover {
    background: rgba(0, 71, 65, 0.12);
    color: #004741;
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0, 71, 65, 0.15);
    border-color: rgba(0, 71, 65, 0.3);
  }

  .nav-links a:active {
    transform: translateY(-1px);
  }

  .nav-logout {
    background: rgba(200, 60, 60, 0.12);
    color: #c0392b;
    border: 1px solid rgba(200, 60, 60, 0.25);
  }

  .nav-logout:hover {
    background: rgba(200, 60, 60, 0.25);
    color: #c0392b;
    box-shadow: 0 10px 25px rgba(200, 60, 60, 0.2);
  }

  .nav-register {
    background: transparent;
    color: #004741 !important;
    border: 2px solid #004741;
    box-shadow: none;
    text-shadow: none;
    font-weight: 800;
  }

  .nav-register:hover {
    background: #004741;
    color: #fff !important;
    border-color: #004741;
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0, 71, 65, 0.3);
  }

  /* ========== GLOBAL MODERN STYLES ========== */
  * {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
  }

  html {
    scroll-behavior: smooth;
  }

  body {
    font-family: 'Segoe UI', 'Inter', -apple-system, BlinkMacSystemFont, 'Roboto', sans-serif;
    color: #263b38;
    background: linear-gradient(180deg, #f7f9f8 0%, #eef5f3 100%);
    line-height: 1.6;
    padding-top: 90px; /* ruang untuk navbar fixed */
    overflow-x: hidden;
  }

  a {
    text-decoration: none;
    color: inherit;
  }

  .section {
    padding: 90px 5%;
    max-width: 1300px;
    margin: 0 auto;
  }

  .section-title {
    text-align: center;
    margin-bottom: 50px;
  }

  .section-title small {
    display: block;
    color: #17645c;
    font-size: 0.85rem;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 14px;
  }

  .section-title h2 {
    color: #004741;
    font-size: 2.5rem;
    font-weight: 800;
    letter-spacing: -1px;
    margin: 0;
  }

  .btn-modern {
    display: inline-block;
    background: linear-gradient(135deg, #004741, #17645c);
    color: #fff;
    padding: 1rem 2rem;
    border-radius: 14px;
    font-weight: 700;
    font-size: 0.95rem;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 10px 25px rgba(0, 71, 65, 0.3);
    border: none;
    cursor: pointer;
  }

  .btn-modern:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 35px rgba(0, 71, 65, 0.45);
    filter: brightness(1.05);
  }

  .btn-modern:active {
    transform: translateY(-1px);
  }

  .btn-outline {
    display: inline-block;
    background: transparent;
    color: #004741;
    padding: 1rem 2rem;
    border-radius: 14px;
    font-weight: 700;
    font-size: 0.95rem;
    transition: all 0.4s ease;
    border: 2px solid #004741;
  }

  .btn-outline:hover {
    background: #004741;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(0, 71, 65, 0.3);
  }

  /* Glass card */
  .glass-card {
    background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.5);
    border-radius: 24px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.06);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  }

  .glass-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 28px 50px rgba(0, 0, 0, 0.1);
    border-color: rgba(0, 71, 65, 0.25);
  }

  footer {
    background: #003b36;
    color: #c6e5dc;
    padding: 80px 5% 40px;
    margin-top: 40px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
  }

  footer h3 {
    color: #fff;
    font-size: 1.8rem;
    font-weight: 800;
    margin-bottom: 10px;
    letter-spacing: -0.5px;
  }

  footer p {
    color: #a9d8ce;
    font-size: 0.95rem;
    line-height: 1.8;
    margin-bottom: 8px;
  }

  /* ========== RESPONSIVE ========== */
  @media (max-width: 900px) {
    .nav-container {
      padding: 1rem 5%;
    }

    .nav-links {
      gap: 12px;
    }

    .nav-links a {
      padding: 0.65rem 1.1rem;
      font-size: 0.82rem;
    }
  }

  @media (max-width: 650px) {
    body {
      padding-top: 100px;
    }

    .nav-container {
      flex-direction: column;
      gap: 1.2rem;
      align-items: stretch;
    }

    .nav-links {
      flex-direction: column;
      align-items: stretch;
      gap: 8px;
    }

    .nav-links a {
      text-align: center;
      padding: 0.85rem;
      font-size: 0.9rem;
      width: 100%;
    }
  }
</style>

<script>
  // Navbar scrolled effect
  window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.liquid-navbar');
    if (window.scrollY > 50) {
      navbar.classList.add('scrolled');
    } else {
      navbar.classList.remove('scrolled');
    }
  });
</script>