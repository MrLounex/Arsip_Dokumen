
<?php
$host = "127.0.0.1";
$port = 3307;
$username = "root";
$password = "";
$database = "db_arsip_dokumen";

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database,
    $port
);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
