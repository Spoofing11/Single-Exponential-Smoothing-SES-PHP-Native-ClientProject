<?php
session_start();
require_once '../helper/connection.php';

$nama_menu = $_POST['nama_menu'];
$kategori = $_POST['kategori'];
$produksi = $_POST['produksi'];
$periode = $_POST['periode'] . ' ' . $_POST['tahun'];

// Cek apakah menu sudah diinput untuk periode yang sama
$cek = mysqli_query($connection, "SELECT * FROM produksi WHERE nama_menu='$nama_menu' AND periode='$periode'");

if (mysqli_num_rows($cek) > 0) {
  $_SESSION['info'] = [
    'status' => 'failed',
    'message' => 'Menu sudah diinput untuk periode tersebut'
  ];
  header('Location: ./create.php');
  exit;
}

// Simpan data
$query = mysqli_query($connection, "INSERT INTO produksi(nama_menu, kategori, produksi, periode) 
                                    VALUES('$nama_menu', '$kategori', '$produksi', '$periode')");

if ($query) {
  $_SESSION['info'] = [
    'status' => 'success',
    'message' => 'Berhasil menambah data'
  ];
} else {
  $_SESSION['info'] = [
    'status' => 'failed',
    'message' => mysqli_error($connection)
  ];
}

header('Location: ./index.php');