<?php
session_start();
require_once '../helper/connection.php';

$id = $_POST['id'];
$nama_menu = $_POST['nama_menu'];
$kategori = $_POST['kategori'];
$produksi = $_POST['produksi'];
$periode = $_POST['periode'];

// Cek duplikasi menu di periode lain (kecuali data yang sedang diedit)
$cek = mysqli_query($connection, "SELECT * FROM produksi WHERE nama_menu='$nama_menu' AND periode='$periode' AND id != '$id'");
if (mysqli_num_rows($cek) > 0) {
  $_SESSION['info'] = [
    'status' => 'failed',
    'message' => 'Menu sudah diinput untuk periode tersebut'
  ];
  header('Location: ./edit.php?id=' . $id);
  exit;
}

// Update data
$query = mysqli_query($connection, "UPDATE produksi 
                                    SET nama_menu = '$nama_menu', 
                                        kategori = '$kategori', 
                                        produksi = '$produksi', 
                                        periode = '$periode' 
                                    WHERE id = '$id'");

if ($query) {
  $_SESSION['info'] = [
    'status' => 'success',
    'message' => 'Berhasil mengubah data'
  ];
} else {
  $_SESSION['info'] = [
    'status' => 'failed',
    'message' => mysqli_error($connection)
  ];
}

header('Location: ./index.php');
