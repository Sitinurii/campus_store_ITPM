<?php

$host     = "localhost";
$user     = "root";
$password = "";
$database = "campus_store";
$port     = 3306;

$koneksi = new mysqli(
    $host,
    $user,
    $password,
    $database,
    $port
);

if ($koneksi->connect_error) {
    die("Koneksi MAMP Gagal: " . $koneksi->connect_error);
}

?>