<?php
session_start();
require_once "../koneksi.php";

// Cek apakah pengguna adalah admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

// Pastikan permintaan menggunakan POST
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: produk.php");
    exit;
}

// Ambil ID produk
$id_produk = isset($_POST['id_produk']) ? (int) $_POST['id_produk'] : 0;

if ($id_produk <= 0) {
    header("Location: produk.php?pesan=id_tidak_valid");
    exit;
}

// Ambil nama foto produk sebelum dihapus
$stmt = $koneksi->prepare(
    "SELECT foto FROM produk WHERE id_produk = ?"
);
$stmt->bind_param("i", $id_produk);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: produk.php?pesan=produk_tidak_ditemukan");
    exit;
}

$data = $result->fetch_assoc();
$namaFoto = $data['foto'];

$stmt->close();

// Produk yang sudah pernah dipesan tidak boleh dihapus (riwayat pesanan)
$stmtPesanan = $koneksi->prepare(
    "SELECT COUNT(*) AS jumlah FROM detail_pesanan WHERE id_produk = ?"
);
$stmtPesanan->bind_param("i", $id_produk);
$stmtPesanan->execute();

if ($stmtPesanan->get_result()->fetch_assoc()['jumlah'] > 0) {
    header("Location: produk.php?pesan=gagal_hapus");
    exit;
}

// Keluarkan produk dari keranjang pembeli sebelum dihapus
$stmtKeranjang = $koneksi->prepare(
    "DELETE FROM keranjang WHERE id_produk = ?"
);
$stmtKeranjang->bind_param("i", $id_produk);
$stmtKeranjang->execute();

// Hapus data produk dari database
$stmtHapus = $koneksi->prepare(
    "DELETE FROM produk WHERE id_produk = ?"
);
$stmtHapus->bind_param("i", $id_produk);

if ($stmtHapus->execute()) {

    // Hapus foto jika tidak digunakan produk lain
    if (!empty($namaFoto)) {

        $stmtCek = $koneksi->prepare(
            "SELECT COUNT(*) AS jumlah FROM produk WHERE foto = ?"
        );
        $stmtCek->bind_param("s", $namaFoto);
        $stmtCek->execute();

        $hasilCek = $stmtCek->get_result();
        $dataCek = $hasilCek->fetch_assoc();

        $stmtCek->close();

        if ($dataCek['jumlah'] == 0) {

            // Jangan menghapus URL gambar eksternal
            if (
                strpos($namaFoto, 'http://') !== 0 &&
                strpos($namaFoto, 'https://') !== 0
            ) {
                $lokasiFoto = "../uploads/" . basename($namaFoto);

                if (file_exists($lokasiFoto)) {
                    unlink($lokasiFoto);
                }
            }
        }
    }

    header("Location: produk.php?pesan=hapus_berhasil");
    exit;

} else {
    header("Location: produk.php?pesan=gagal_hapus");
    exit;
}

$stmtHapus->close();
?