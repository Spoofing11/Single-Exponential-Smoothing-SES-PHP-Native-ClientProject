<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

$id = $_GET['id'];
$query = mysqli_query($connection, "SELECT * FROM produksi WHERE id='$id'");
$row = mysqli_fetch_assoc($query);

// Ambil semua menu selain yang sedang diedit
$menuList = mysqli_query($connection, "SELECT nama_menu FROM menu WHERE nama_menu != '{$row['nama_menu']}'");

// Siapkan daftar periode
$bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$tahun = [2024, 2025];
$periodeList = [];
foreach ($tahun as $y) {
  foreach ($bulan as $b) {
    $periodeList[] = "$b $y";
  }
}
?>

<section class="section">
  <div class="section-header d-flex justify-content-between">
    <h1>Ubah Data Produksi</h1>
    <a href="./index.php" class="btn btn-light">Kembali</a>
  </div>
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form action="./update.php" method="post">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="nama_menu" value="<?= $row['nama_menu'] ?>">
            <input type="hidden" name="kategori" value="<?= $row['kategori'] ?>">
            <input type="hidden" name="periode" value="<?= $row['periode'] ?>">

            <table cellpadding="8" class="w-100">
              <tr>
                <td>Nama Menu</td>
                <td><span class="form-control-plaintext"><?= $row['nama_menu'] ?></span></td>
              </tr>

              <tr>
                <td>Kategori</td>
                <td><span class="form-control-plaintext"><?= $row['kategori'] ?></span></td>
              </tr>

              <tr>
                <td>Periode</td>
                <td><span class="form-control-plaintext"><?= $row['periode'] ?></span></td>
              </tr>

              <tr>
                <td>Jumlah Produksi</td>
                <td><input class="form-control" type="number" name="produksi" required value="<?= $row['produksi'] ?>"></td>
              </tr>

              <tr>
                <td>
                  <input class="btn btn-primary d-inline" type="submit" name="proses" value="Ubah">
                  <a href="./index.php" class="btn btn-danger ml-1">Batal</a>
                </td>
              </tr>
            </table>
          </form>
        </div>
      </div>
    </div>
</section>

<?php require_once '../layout/_bottom.php'; ?>
