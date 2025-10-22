<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

// ============ Ambil Data Produksi ============
$query = "
  SELECT kategori, periode, SUM(produksi) as total_produksi,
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
  GROUP BY kategori, periode
  ORDER BY tahun_num ASC, bulan_num ASC
";
$result = mysqli_query($connection, $query);

$data = [];
$total_produksi = 0;
while ($row = mysqli_fetch_assoc($result)) {
  $total_produksi += $row['total_produksi'];
  $data[$row['kategori']]['periode'][] = $row['periode'];
  $data[$row['kategori']]['aktual'][] = (float)$row['total_produksi'];
}

// Ambil bulan terakhir & produksinya
$last_period = end($data[array_key_first($data)]['periode']);
$last_total = array_sum(array_map(function ($cat) {
  return end($cat['aktual']);
}, $data));

// ============ Hitung SES ============
$alpha = 0.3;
$forecast = [];
$errors = [];

foreach ($data as $kategori => $val) {
  $forecast[$kategori] = [];
  $errors[$kategori] = [];

  foreach ($val['aktual'] as $i => $aktual) {
    if ($i == 0) {
      $ramalan = $aktual; // awal = aktual pertama
    } else {
      $ramalan = $alpha * $val['aktual'][$i - 1] + (1 - $alpha) * $forecast[$kategori][$i - 1];
    }
    $forecast[$kategori][$i] = $ramalan;
    $errors[$kategori][$i] = $aktual - $ramalan;
  }
}

// Prediksi bulan depan = ramalan terakhir
$prediksi_bulan_depan = array_sum(array_map(function ($cat) {
  return end($cat);
}, $forecast));

// ============ Hitung Akurasi ============
$total_mape = 0;
$count = 0;
foreach ($errors as $kategori => $err) {
  foreach ($err as $i => $e) {
    if ($i == 0) continue; // skip periode pertama
    $aktual = $data[$kategori]['aktual'][$i];
    if ($aktual != 0) {
      $total_mape += abs($e / $aktual) * 100;
      $count++;
    }
  }
}
$rata_mape = $count > 0 ? $total_mape / $count : 0;
?>

<section class="section">
 <div class="section-header row align-items-center">
  <div class="col">
    <h1 class="mb-0">Dashboard</h1>
  </div>
  <div class="col-auto">
  <a href="../perhitungan/report.php" target="_blank" class="btn btn-danger btn-sm shadow-sm">
    <i class="fas fa-file-pdf me-1"></i> Cetak Laporan
  </a>
</div>
</div>

  <div class="row">
    <!-- Total Produksi -->
    <div class="col-lg-3 col-md-6">
      <div class="card card-statistic-1">
        <div class="card-icon bg-primary"><i class="fas fa-box"></i></div>
        <div class="card-wrap">
          <div class="card-header">
            <h4>Total Produksi</h4>
          </div>
          <div class="card-body"><?= number_format($total_produksi) ?></div>
        </div>
      </div>
    </div>

    <!-- Bulan Terakhir -->
    <div class="col-lg-3 col-md-6">
      <div class="card card-statistic-1">
        <div class="card-icon bg-info"><i class="fas fa-calendar"></i></div>
        <div class="card-wrap">
          <div class="card-header">
            <h4>Produksi <?= $last_period ?></h4>
          </div>
          <div class="card-body"><?= number_format($last_total) ?></div>
        </div>
      </div>
    </div>

    <!-- Prediksi Bulan Depan -->
    <div class="col-lg-3 col-md-6">
      <div class="card card-statistic-1">
        <div class="card-icon bg-warning"><i class="fas fa-chart-line"></i></div>
        <div class="card-wrap">
          <div class="card-header">
            <h4>Prediksi Bulan Depan</h4>
          </div>
          <div class="card-body"><?= number_format($prediksi_bulan_depan, 2) ?></div>
        </div>
      </div>
    </div>

    <!-- Rata-rata MAPE -->
    <div class="col-lg-3 col-md-6">
      <div class="card card-statistic-1">
        <div class="card-icon bg-success"><i class="fas fa-percent"></i></div>
        <div class="card-wrap">
          <div class="card-header">
            <h4>Rata-rata MAPE</h4>
          </div>
          <div class="card-body"><?= number_format($rata_mape, 2) ?>%</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Chart Line -->
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h4>Produksi Aktual vs Prediksi</h4>
        </div>
        <div class="card-body">
          <canvas id="lineChart" height="100"></canvas>
        </div>
      </div>
    </div>
  </div>


</section>

<?php require_once '../layout/_bottom.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const data = <?= json_encode($data) ?>;
  const forecast = <?= json_encode($forecast) ?>;

  // Line Chart: aktual vs prediksi
  const ctxLine = document.getElementById('lineChart').getContext('2d');
  new Chart(ctxLine, {
    type: 'line',
    data: {
      labels: data[Object.keys(data)[0]].periode,
      datasets: [
        ...Object.keys(data).map((kategori, i) => ({
          label: kategori + ' (Aktual)',
          data: data[kategori].aktual,
          borderColor: i === 0 ? 'blue' : 'red',
          borderWidth: 2,
          fill: false,
          tension: 0.2
        })),
        ...Object.keys(forecast).map((kategori, i) => ({
          label: kategori + ' (Prediksi)',
          data: forecast[kategori],
          borderColor: i === 0 ? 'lightblue' : 'pink',
          borderDash: [5, 5],
          borderWidth: 2,
          fill: false,
          tension: 0.2
        }))
      ]
    }
  });
</script>