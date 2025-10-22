<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';
$periode = ($bulan && $tahun) ? "$bulan $tahun" : '';

if ($periode) {
  // Jika bulan dipilih, tampilkan hanya bulan itu
  $result = mysqli_query($connection, "SELECT * FROM produksi WHERE periode='$periode' ORDER BY kategori ASC, nama_menu ASC");
} else {
  // Jika tidak ada filter, tampilkan semua bulan urut Januari → Agustus
  $result = mysqli_query($connection, "SELECT * FROM produksi ORDER BY STR_TO_DATE(CONCAT('01 ', periode), '%d %M %Y') ASC, kategori ASC, nama_menu ASC");
}
?>

<section class="section">
  <div class="section-header d-flex justify-content-between">
    <h1>List Data Produksi</h1>
    <a href="./create.php" class="btn btn-primary">Tambah Data</a>
  </div>
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body">

          <!-- Filter Form -->
          <form method="get" id="filterForm" class="mb-3 d-flex align-items-center">
            <label for="bulan" class="mr-2">Bulan:</label>
            <select name="bulan" id="bulan" class="form-control w-auto mr-2" onchange="document.getElementById('filterForm').submit()">
              <option value="">Pilih Bulan</option>
              <?php
              $bulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
              foreach ($bulanList as $b) {
                $selected = (isset($_GET['bulan']) && $_GET['bulan'] == $b) ? 'selected' : '';
                echo "<option value=\"$b\" $selected>$b</option>";
              }
              ?>
            </select>

            <label for="tahun" class="mr-2">Tahun:</label>
            <select name="tahun" id="tahun" class="form-control w-auto" onchange="document.getElementById('filterForm').submit()">
              <option value="">Pilih Tahun</option>
              <?php
              $tahunQuery = mysqli_query($connection, "SELECT DISTINCT RIGHT(periode, 4) AS tahun FROM produksi ORDER BY tahun DESC");
              while ($row = mysqli_fetch_assoc($tahunQuery)) {
                $y = $row['tahun'];
                $selected = (isset($_GET['tahun']) && $_GET['tahun'] == $y) ? 'selected' : '';
                echo "<option value=\"$y\" $selected>$y</option>";
              }
              ?>
            </select>
          </form>

          <!-- PHP Logic -->
          <?php
          $bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
          $tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';
          $periode = ($bulan && $tahun) ? "$bulan $tahun" : '';

          if ($periode) {
            $result = mysqli_query($connection, "SELECT * FROM produksi WHERE periode='$periode' ORDER BY kategori ASC, nama_menu ASC");
          } else {
            $result = mysqli_query($connection, "SELECT * FROM produksi ORDER BY STR_TO_DATE(CONCAT('01 ', periode), '%d %M %Y') ASC, kategori ASC, nama_menu ASC");
          }
          ?>

          <!-- Table -->
          <div class="table-responsive">
            <table class="table table-hover table-striped w-100" id="table-1">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Nama Menu</th>
                  <th>Kategori</th>
                  <th>Produksi</th>
                  <th>Periode</th>
                  <th style="width: 150px">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($data = mysqli_fetch_array($result)) : ?>
                  <tr>
                    <td><?= $data['id'] ?></td>
                    <td><?= $data['nama_menu'] ?></td>
                    <td><?= $data['kategori'] ?></td>
                    <td><?= $data['produksi'] ?></td>
                    <td><?= $data['periode'] ?></td>
                    <td>
                      <a class="btn btn-sm btn-danger mb-md-0 mb-1" href="delete.php?id=<?= $data['id'] ?>">
                        <i class="fas fa-trash fa-fw"></i>
                      </a>
                      <a class="btn btn-sm btn-info" href="edit.php?id=<?= $data['id'] ?>">
                        <i class="fas fa-edit fa-fw"></i>
                      </a>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

<?php
require_once '../layout/_bottom.php';
?>

<!-- Page Specific JS File -->
<?php
if (isset($_SESSION['info'])) :
  if ($_SESSION['info']['status'] == 'success') {
?>
    <script>
      iziToast.success({
        title: 'Sukses',
        message: `<?= $_SESSION['info']['message'] ?>`,
        position: 'topCenter',
        timeout: 5000
      });
    </script>
  <?php } else { ?>
    <script>
      iziToast.error({
        title: 'Gagal',
        message: `<?= $_SESSION['info']['message'] ?>`,
        timeout: 5000,
        position: 'topCenter'
      });
    </script>
<?php
  }

  unset($_SESSION['info']);
  $_SESSION['info'] = null;
endif;
?>
<script src="../assets/js/page/modules-datatables.js"></script>