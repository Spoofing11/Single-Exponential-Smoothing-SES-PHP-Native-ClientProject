<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

// --- inisialisasi ---
$alpha = isset($_GET['alpha']) ? floatval($_GET['alpha']) : 0.3;
$data = [];

// ---- Ambil data produksi (ambil produksi_id agar bisa dipakai menu_id) ----
$query = "
 SELECT 
    MIN(id) AS produksi_id,
    kategori, 
    nama_menu,
    periode, 
    SUM(produksi) as total_produksi,
    CASE
      WHEN periode LIKE 'Januari%' THEN 1
      WHEN periode LIKE 'Februari%' THEN 2
      WHEN periode LIKE 'Maret%' THEN 3
      WHEN periode LIKE 'April%' THEN 4
      WHEN periode LIKE 'Mei%' THEN 5
      WHEN periode LIKE 'Juni%' THEN 6
      WHEN periode LIKE 'Juli%' THEN 7
      WHEN periode LIKE 'Agustus%' THEN 8
      WHEN periode LIKE 'September%' THEN 9
      WHEN periode LIKE 'Oktober%' THEN 10
      WHEN periode LIKE 'November%' THEN 11
      WHEN periode LIKE 'Desember%' THEN 12
    END AS bulan_num,
    RIGHT(periode, 4) AS tahun_num
  FROM produksi
  GROUP BY kategori, nama_menu, periode
  ORDER BY kategori ASC, nama_menu ASC, tahun_num ASC, bulan_num ASC
";

$result = mysqli_query($connection, $query);
if (!$result) {
  echo "<div class='alert alert-danger'>Query error: " . mysqli_error($connection) . "</div>";
} else {
  while ($row = mysqli_fetch_assoc($result)) {
    $data[$row['kategori']][$row['nama_menu']][] = [
      'produksi_id' => $row['produksi_id'],
      'periode' => $row['periode'],
      'aktual' => (float)$row['total_produksi']
    ];
  }
}

// Ambil daftar kategori, menu, dan periode unik untuk filter
$kategoriList = [];
$menuList = [];
$periodeList = [];
foreach ($data as $kategori => $menus) {
  $kategoriList[] = $kategori;
  foreach ($menus as $nama_menu => $rows) {
    $menuList[$kategori][] = $nama_menu;
    foreach ($rows as $r) {
      $periodeList[] = $r['periode'];
    }
  }
}
$kategoriList = array_unique($kategoriList);
$periodeList = array_unique($periodeList);

// Ambil filter dari GET
$filter_kategori = isset($_GET['filter_kategori']) ? $_GET['filter_kategori'] : '';
$filter_menu = isset($_GET['filter_menu']) ? $_GET['filter_menu'] : '';
$filter_periode = isset($_GET['filter_periode']) ? $_GET['filter_periode'] : '';

// ---- Jika tombol simpan diklik: proses POST (pakai data yang dikirim form) ----
if (isset($_POST['simpan'])) {
  if (isset($_POST['truncate']) && $_POST['truncate'] == '1') {
    mysqli_query($connection, "TRUNCATE tb_ses");
    mysqli_query($connection, "TRUNCATE tb_akurasi");
  }

  $alpha_post = isset($_POST['alpha']) ? floatval($_POST['alpha']) : $alpha;
  $kategori_post = isset($_POST['kategori']) ? mysqli_real_escape_string($connection, $_POST['kategori']) : '';
  $nama_menu_post = isset($_POST['nama_menu']) ? mysqli_real_escape_string($connection, $_POST['nama_menu']) : '';
  $menu_id_post = $_POST['menu_id'] ?? [];
  $periode_post = $_POST['periode'] ?? [];
  $aktual_post = $_POST['aktual'] ?? [];
  $ramalan_post = $_POST['ramalan'] ?? [];
  $error_post = $_POST['error'] ?? [];
  $mad_post = isset($_POST['mad']) ? floatval($_POST['mad']) : 0;
  $mse_post = isset($_POST['mse']) ? floatval($_POST['mse']) : 0;
  $mape_post = isset($_POST['mape']) ? floatval($_POST['mape']) : 0;

  $failed = false;
  for ($i = 0; $i < count($periode_post); $i++) {
    $menu_id_i = isset($menu_id_post[$i]) ? intval($menu_id_post[$i]) : "NULL";
    $periode_i = mysqli_real_escape_string($connection, $periode_post[$i]);
    $ramalan_i = isset($ramalan_post[$i]) ? floatval($ramalan_post[$i]) : 0;
    $error_i = isset($error_post[$i]) ? floatval($error_post[$i]) : 0;

    $menu_id_val = ($menu_id_i === "NULL") ? "NULL" : $menu_id_i;

    $sqlSes = "INSERT INTO tb_ses (menu_id, kategori, nama_menu, periode, ramalan, alpha, error) 
               VALUES ($menu_id_val, '$kategori_post', '$nama_menu_post', '$periode_i', '$ramalan_i', '$alpha_post', '$error_i')";
    if (!mysqli_query($connection, $sqlSes)) {
      $failed = true;
      echo "<div class='alert alert-danger'>Gagal menyimpan tb_ses (baris {$i}): " . mysqli_error($connection) . "</div>";
    }
  }

  // simpan akurasi (satu baris per kategori & menu)
  $periode_akhir = count($periode_post) ? mysqli_real_escape_string($connection, end($periode_post)) : '';
  $sqlA = "INSERT INTO tb_akurasi (kategori, nama_menu, periode, MAD, MSE, MAPE)
           VALUES ('" . mysqli_real_escape_string($connection, $kategori_post) . "',
                   '" . mysqli_real_escape_string($connection, $nama_menu_post) . "',
                   '$periode_akhir',
                   '$mad_post',
                   '$mse_post',
                   '$mape_post')";
  if (!mysqli_query($connection, $sqlA)) {
    $failed = true;
    echo "<div class='alert alert-danger'>Gagal menyimpan tb_akurasi: " . mysqli_error($connection) . "</div>";
  }

  if (!$failed) {
    echo "<div class='alert alert-success'>Hasil perhitungan berhasil disimpan ke database.</div>";
  }
}
?>

<!-- ===== HTML & TAMPILAN ===== -->
<section class="section">
  <div class="section-header d-flex justify-content-between">
    <h1>PERHITUNGAN SINGLE EXPONENTIAL SMOOTHING</h1>
  </div>

  <!-- Form Filter Pilihan -->
  <div class="row mb-3">
    <div class="col-12">
      <form method="GET" class="form-inline">
        <label class="mr-2">Kategori:</label>
        <select name="filter_kategori" class="form-control mr-2" onchange="this.form.filter_menu.selectedIndex=0;this.form.submit()">
          <option value="">-- Pilih Kategori --</option>
          <?php foreach ($kategoriList as $kat): ?>
            <option value="<?= htmlspecialchars($kat) ?>" <?= $filter_kategori == $kat ? 'selected' : '' ?>><?= htmlspecialchars($kat) ?></option>
          <?php endforeach; ?>
        </select>
        <label class="mr-2">Menu:</label>
        <select name="filter_menu" class="form-control mr-2" onchange="this.form.submit()">
          <option value="">-- Pilih Menu --</option>
          <?php
          if ($filter_kategori && isset($menuList[$filter_kategori])) {
            foreach ($menuList[$filter_kategori] as $mn) {
              echo '<option value="' . htmlspecialchars($mn) . '" ' . ($filter_menu == $mn ? 'selected' : '') . '>' . htmlspecialchars($mn) . '</option>';
            }
          }
          ?>
        </select>
        <!-- <label class="mr-2">Periode:</label>
        <select name="filter_periode" class="form-control mr-2" onchange="this.form.submit()">
          <option value="">-- Pilih Bulan --</option>
          <?php foreach ($periodeList as $prd): ?>
            <option value="<?= htmlspecialchars($prd) ?>" <?= $filter_periode == $prd ? 'selected' : '' ?>><?= htmlspecialchars($prd) ?></option>
          <?php endforeach; ?>
        </select> -->
        <label class="mr-2">Alpha:</label>
        <input type="number" step="0.01" min="0" max="1" name="alpha" id="alpha"
          value="<?= htmlspecialchars($alpha) ?>" class="form-control mr-2" style="width:100px;">
        <button type="submit" class="btn btn-primary">Terapkan</button>
      </form>
    </div>
  </div>

  <!-- Tabel Hasil -->
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <!-- Tambahkan tombol Download Report di sini -->
          <?php if ($filter_kategori && $filter_menu): ?>
            <a href="report.php?filter_kategori=<?= urlencode($filter_kategori) ?>&filter_menu=<?= urlencode($filter_menu) ?>&alpha=<?= urlencode($alpha) ?>"
              target="_blank" class="btn btn-danger mb-3">
              Download Report PDF
            </a>
          <?php endif; ?>
          <div class="table-responsive">
            <table class="table table-hover table-striped w-100" id="table-1">
              <thead>
                <tr>
                  <th>Kategori</th>
                  <th>Menu</th>
                  <th>Periode</th>
                  <th>Aktual</th>
                  <th>Prediksi</th>
                  <th>Error</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if ($filter_kategori && $filter_menu && isset($data[$filter_kategori][$filter_menu])) {
                  $rows = $data[$filter_kategori][$filter_menu];
                  $forecast = null;
                  $ramalanList = [];
                  $errors = [];
                  $abs_errors = [];
                  $sq_errors = [];
                  $pct_errors = [];

                  foreach ($rows as $index => $r) {
                    $periode = $r['periode'];
                    $aktual = $r['aktual'];

                    if ($forecast === null) {
                      // Inisialisasi prediksi pertama
                      $forecast = $aktual;
                      $ramalan = $forecast;
                      $error = null;
                    } else {
                      $ramalan = $forecast;
                      $error = $aktual - $ramalan;
                      $forecast = $alpha * $aktual + (1 - $alpha) * $ramalan;

                      // Simpan error hanya jika bukan periode pertama
                      $errors[] = $error;
                      $abs_errors[] = abs($error);
                      $sq_errors[] = pow($error, 2); // gunakan nilai mentah
                      if ($aktual != 0) {
                        $pct_errors[] = abs($error / $aktual) * 100;
                      }
                    }

                    $ramalanList[] = $ramalan;

                    // Tampilkan baris tabel
                    if (!$filter_periode || $periode == $filter_periode) {
                      echo "<tr>
              <td>" . htmlspecialchars($filter_kategori) . "</td>
              <td>" . htmlspecialchars($filter_menu) . "</td>
              <td>" . htmlspecialchars($periode) . "</td>
              <td>" . number_format($aktual) . "</td>
              <td>" . number_format($ramalan, 2) . "</td>
              <td>" . ($error !== null ? number_format($error, 2) : '-') . "</td>
            </tr>";
                    }
                  }

                  // Prediksi bulan berikutnya
                  $nextRamalan = $forecast;
                  $nextPeriode = "Bulan Berikutnya";
                  echo "<tr style='background:#e0ffe0; font-weight:bold'>
          <td>" . htmlspecialchars($filter_kategori) . "</td>
          <td>" . htmlspecialchars($filter_menu) . "</td>
          <td>" . htmlspecialchars($nextPeriode) . "</td>
          <td>-</td>
          <td>" . number_format($nextRamalan, 2) . "</td>
          <td>-</td>
        </tr>";

                  // Akurasi
                  $mad = count($abs_errors) ? array_sum($abs_errors) / count($abs_errors) : 0;
                  $mse = count($sq_errors) ? array_sum($sq_errors) / count($sq_errors) : 0;
                  $mape = count($pct_errors) ? array_sum($pct_errors) / count($pct_errors) : 0;

                  echo "<tr style='background:#d1ecf1; font-weight:bold;'>
          <td colspan='2'>Akurasi</td>
          <td>MAD: " . number_format($mad, 2) . "</td>
          <td>MSE: " . number_format($mse, 2) . "</td>
          <td>MAPE: " . number_format($mape, 2) . "%</td>
          <td>
            <form method='POST' onsubmit=\"return confirm('Simpan hasil perhitungan ke database?');\" style='display:inline'>
              <input type='hidden' name='alpha' value='" . htmlspecialchars($alpha) . "'>
              <input type='hidden' name='kategori' value='" . htmlspecialchars($filter_kategori) . "'>
              <input type='hidden' name='nama_menu' value='" . htmlspecialchars($filter_menu) . "'>";

                  foreach ($rows as $i => $r) {
                    echo "<input type='hidden' name='menu_id[]' value='" . intval($r['produksi_id']) . "'>";
                    echo "<input type='hidden' name='periode[]' value='" . htmlspecialchars($r['periode']) . "'>";
                    echo "<input type='hidden' name='aktual[]' value='" . htmlspecialchars($r['aktual']) . "'>";
                    echo "<input type='hidden' name='ramalan[]' value='" . htmlspecialchars(round($ramalanList[$i], 2)) . "'>";
                    echo "<input type='hidden' name='error[]' value='" . htmlspecialchars(round($errors[$i - 1] ?? 0, 2)) . "'>"; // offset karena error dimulai dari index 1
                  }

                  echo "<input type='hidden' name='mad' value='" . htmlspecialchars($mad) . "'>";
                  echo "<input type='hidden' name='mse' value='" . htmlspecialchars($mse) . "'>";
                  echo "<input type='hidden' name='mape' value='" . htmlspecialchars($mape) . "'>";
                  echo "<div class='form-group form-check'>
          <input type='checkbox' class='form-check-input' id='truncate_" . md5($filter_kategori . $filter_menu) . "' name='truncate' value='1'>
          <label class='form-check-label' for='truncate_" . md5($filter_kategori . $filter_menu) . "'>Hapus data lama sebelum simpan</label>
        </div>";
                  echo "<button type='submit' name='simpan' class='btn btn-success btn-sm'>Simpan Hasil</button>
            </form>
          </td>
        </tr>";
                } else {
                  echo "<tr><td colspan='6'>Silakan pilih kategori, menu, dan periode.</td></tr>";
                }
                ?>
              </tbody>
            </table>
          </div>
          </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Chart SES (hanya tampil jika filter dipilih) -->
<?php if ($filter_kategori && $filter_menu && isset($data[$filter_kategori][$filter_menu])): ?>
  <?php
  $chartRows = $data[$filter_kategori][$filter_menu];
  $forecast = null;
  $chartPeriode = [];
  $chartAktual = [];
  $chartRamalan = [];
  foreach ($chartRows as $index => $r) {
    $periode = $r['periode'];
    $aktual = $r['aktual'];
    if ($forecast === null) {
      $forecast = $aktual;
      $ramalan = $forecast;
    } else {
      $ramalan = $forecast;
      $forecast = $alpha * $aktual + (1 - $alpha) * $ramalan;
    }
    $chartPeriode[] = $periode;
    $chartAktual[] = $aktual;
    $chartRamalan[] = round($ramalan, 2);
  }
  // Tambahkan prediksi bulan berikutnya
  $chartPeriode[] = "Bulan Berikutnya";
  $chartRamalan[] = round($forecast, 2);
  ?>
  <div class="row mt-5">
    <div class="col-12">
      <h4>Grafik Prediksi SES</h4>
      <div class="mb-3">
        <strong><?= htmlspecialchars($filter_kategori) ?> - <?= htmlspecialchars($filter_menu) ?></strong>
        <canvas id="chart_ses" height="100"></canvas>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    (function() {
      const ctx = document.getElementById('chart_ses').getContext('2d');
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: <?= json_encode($chartPeriode) ?>,
          datasets: [{
              label: 'Aktual',
              data: <?= json_encode($chartAktual) ?>,
              borderColor: 'blue',
              fill: false,
              tension: 0.3
            },
            {
              label: 'Prediksi',
              data: <?= json_encode($chartRamalan) ?>,
              borderColor: 'red',
              fill: false,
              tension: 0.3
            }
          ]
        },
        options: {
          responsive: true
        }
      });
    })();
  </script>
<?php endif; ?>

<?php require_once '../layout/_bottom.php'; ?>
<script src="../assets/js/page/modules-datatables.js"></script>