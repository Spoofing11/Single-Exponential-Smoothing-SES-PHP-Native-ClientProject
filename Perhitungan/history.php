<?php
require_once '../layout/_top.php';
require_once '../helper/connection.php';

// Ambil daftar kategori dan menu
$kategoriList = [];
$menuList = [];
$q = mysqli_query($connection, "SELECT DISTINCT kategori, nama_menu FROM tb_ses");
while ($r = mysqli_fetch_assoc($q)) {
    $kategoriList[$r['kategori']] = $r['kategori'];
    $menuList[$r['kategori']][] = $r['nama_menu'];
}

// Ambil filter dari GET
$filter_kategori = isset($_GET['filter_kategori']) ? $_GET['filter_kategori'] : '';
$filter_menu = isset($_GET['filter_menu']) ? $_GET['filter_menu'] : '';

$where = [];
if ($filter_kategori) $where[] = "kategori = '" . mysqli_real_escape_string($connection, $filter_kategori) . "'";
if ($filter_menu) $where[] = "nama_menu = '" . mysqli_real_escape_string($connection, $filter_menu) . "'";
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$query = "SELECT * FROM tb_ses $where_sql ORDER BY id DESC";
$result = mysqli_query($connection, $query);
?>

<section class="section">
    <div class="section-header d-flex justify-content-between">
        <h1>History Perhitungan</h1>
    </div>
    <div class="row mb-3">
        <div class="col-12">
            <form method="GET" class="form-inline" id="filterForm" autocomplete="off">
                <label class="mr-2">Kategori:</label>
                <select name="filter_kategori" id="filter_kategori" class="form-control mr-2">
                    <option value="">-- Semua Kategori --</option>
                    <?php foreach ($kategoriList as $kat): ?>
                        <option value="<?= htmlspecialchars($kat) ?>" <?= $filter_kategori == $kat ? 'selected' : '' ?>><?= htmlspecialchars($kat) ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="mr-2">Menu:</label>
                <select name="filter_menu" id="filter_menu" class="form-control mr-2">
                    <option value="">-- Semua Menu --</option>
                    <?php
                    if ($filter_kategori && isset($menuList[$filter_kategori])) {
                        foreach ($menuList[$filter_kategori] as $mn) {
                            echo '<option value="' . htmlspecialchars($mn) . '" ' . ($filter_menu == $mn ? 'selected' : '') . '>' . htmlspecialchars($mn) . '</option>';
                        }
                    }
                    ?>
                </select>
                <button type="submit" class="btn btn-primary">Tampilkan</button>
            </form>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                <?php if (!$filter_kategori && !$filter_menu): ?>
                    <div class="alert alert-info text-center" role="alert" style="font-size:1.2em;">
                        <strong>Info:</strong> Silakan pilih <b>Kategori</b> dan <b>Menu</b> terlebih dahulu untuk melihat history perhitungan.
                    </div>
                <?php endif; ?>
                <?php if ($filter_kategori || $filter_menu): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped w-100" id="table-1">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Menu</th>
                                    <th>Kategori</th>
                                    <th>Periode</th>
                                    <th>Ramalan</th>
                                    <th>Alpha</th>
                                    <th>Error</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($result && mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        echo "<tr>
                                            <td>" . htmlspecialchars($row['id']) . "</td>
                                            <td>" . htmlspecialchars($row['nama_menu']) . "</td>
                                            <td>" . htmlspecialchars($row['kategori']) . "</td>
                                            <td>" . htmlspecialchars($row['periode']) . "</td>
                                            <td>" . number_format($row['ramalan'], 2) . "</td>
                                            <td>" . htmlspecialchars($row['alpha']) . "</td>
                                            <td>" . number_format($row['error'], 2) . "</td>
                                        </tr>";
                                    }
                                } else {
                                    echo '<tr><td colspan="7" align="center">Belum ada data history.</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
const menuData = <?= json_encode($menuList) ?>;
const filterKategori = document.getElementById('filter_kategori');
const filterMenu = document.getElementById('filter_menu');

// Saat kategori berubah, update menu tanpa submit
filterKategori.addEventListener('change', function() {
    filterMenu.innerHTML = '<option value="">-- Semua Menu --</option>';
    const kat = this.value;
    if(menuData[kat]) {
        menuData[kat].forEach(function(mn) {
            const opt = document.createElement('option');
            opt.value = mn;
            opt.textContent = mn;
            filterMenu.appendChild(opt);
        });
    }
});
</script>