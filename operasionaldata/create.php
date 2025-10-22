<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

$periode = isset($_POST['periode']) && isset($_POST['tahun']) ? $_POST['periode'] . ' ' . $_POST['tahun'] : null;

$menuTersedia = [
  'Makanan' => [],
  'Minuman' => []
];

if ($periode) {
  $result = mysqli_query($connection, "SELECT nama_menu FROM menu WHERE kategori='Makanan' AND nama_menu NOT IN (SELECT nama_menu FROM produksi WHERE periode='$periode')");
  while ($row = mysqli_fetch_assoc($result)) {
    $menuTersedia['Makanan'][] = '"' . addslashes($row['nama_menu']) . '"';
  }

  $result = mysqli_query($connection, "SELECT nama_menu FROM menu WHERE kategori='Minuman' AND nama_menu NOT IN (SELECT nama_menu FROM produksi WHERE periode='$periode')");
  while ($row = mysqli_fetch_assoc($result)) {
    $menuTersedia['Minuman'][] = '"' . addslashes($row['nama_menu']) . '"';
  }
}
?>

<section class="section">
  <div class="section-header d-flex justify-content-between">
    <h1>Tambah Data Produksi</h1>
    <a href="./index.php" class="btn btn-light">Kembali</a>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      <form method="POST" action="">
        <div class="form-row d-flex gap-3">
          <select class="form-control" name="periode" required>
            <option value="">--Pilih Bulan--</option>
            <?php
            $bulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            foreach ($bulanList as $bulan) {
              $selected = (isset($_POST['periode']) && $_POST['periode'] == $bulan) ? 'selected' : '';
              echo "<option value=\"$bulan\" $selected>$bulan</option>";
            }
            ?>
          </select>

          <input class="form-control" type="number" name="tahun" placeholder="Masukkan Tahun" min="2020" max="<?= date('Y') + 1 ?>" required value="<?= isset($_POST['tahun']) ? $_POST['tahun'] : '' ?>">

          <button type="submit" class="btn btn-primary">Tampilkan Menu</button>
        </div>
      </form>
    </div>
  </div>

  <?php if ($periode): ?>
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-body">
            <form action="./store.php" method="POST">
              <input type="hidden" name="periode" value="<?= $_POST['periode'] ?>">
              <input type="hidden" name="tahun" value="<?= $_POST['tahun'] ?>">

              <table cellpadding="8" class="w-100">
                <tr>
                  <td>Kategori</td>
                  <td>
                    <select class="form-control" name="kategori" id="kategori" required>
                      <option value="">--Pilih Kategori--</option>
                      <option value="Makanan">Makanan</option>
                      <option value="Minuman">Minuman</option>
                    </select>
                  </td>
                </tr>

                <tr>
                  <td>Nama Menu</td>
                  <td>
                    <select class="form-control" name="nama_menu" id="nama_menu" required>
                      <option value="">--Pilih Menu--</option>
                    </select>
                  </td>
                </tr>

                <tr>
                  <td>Jumlah Produksi</td>
                  <td><input class="form-control" type="number" name="produksi" required></td>
                </tr>

                <tr>
                  <td>
                    <input class="btn btn-primary" type="submit" name="proses" value="Simpan">
                    <input class="btn btn-danger" type="reset" name="batal" value="Bersihkan">
                  </td>
                </tr>
              </table>
            </form>
          </div>
        </div>
      </div>
    </div>

    <script>
      const menuData = {
        Makanan: [<?= implode(',', $menuTersedia['Makanan']) ?>],
        Minuman: [<?= implode(',', $menuTersedia['Minuman']) ?>]
      };

      document.getElementById('kategori').addEventListener('change', function() {
        const kategori = this.value;
        const namaMenuSelect = document.getElementById('nama_menu');
        namaMenuSelect.innerHTML = '<option value="">--Pilih Menu--</option>';

        if (menuData[kategori]) {
          menuData[kategori].forEach(menu => {
            const option = document.createElement('option');
            option.value = menu;
            option.textContent = menu;
            namaMenuSelect.appendChild(option);
          });
        }
      });
    </script>
  <?php else: ?>
    <div class="alert alert-info">Silakan pilih periode terlebih dahulu untuk menampilkan menu yang tersedia.</div>
  <?php endif; ?>
</section>

<?php require_once '../layout/_bottom.php'; ?>