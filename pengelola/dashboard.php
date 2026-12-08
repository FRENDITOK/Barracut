<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengelola') {
    header("Location: ../auth/login.php");
    exit;
}

$tanggal_pilih = isset($_GET['tanggal']) && $_GET['tanggal'] !== ''
    ? $_GET['tanggal']
    : date('Y-m-d');

$bulan_pilih = substr($tanggal_pilih, 0, 7);

$tgl_aman   = mysqli_real_escape_string($conn, $tanggal_pilih);
$bulan_aman = mysqli_real_escape_string($conn, $bulan_pilih);

function rupiah($angka) {
    return "Rp" . number_format((float) $angka, 0, ',', '.');
}

// 1. Rekapan Harian
$q_harian = mysqli_query($conn, "
    SELECT
        COUNT(*) AS jumlah_trx,
        COALESCE(SUM(harga), 0) AS total_omzet,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN harga ELSE 0 END), 0) AS tunai,
        COALESCE(SUM(CASE WHEN metode_pembayaran IN ('QRIS', 'Transfer') THEN harga ELSE 0 END), 0) AS non_tunai
    FROM transaksi
    WHERE tanggal_transaksi = '$tgl_aman'
");
$harian = mysqli_fetch_assoc($q_harian);

$q_biaya_harian = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS total_biaya
    FROM biaya_operasional
    WHERE tanggal_biaya = '$tgl_aman'
");
$biaya_harian = (float) mysqli_fetch_assoc($q_biaya_harian)['total_biaya'];

// 2. Rekapan Mingguan (Senin - Minggu sesuai tanggal terpilih)
$q_mingguan = mysqli_query($conn, "
    SELECT
        MIN(tanggal_transaksi) AS tgl_awal_data,
        MAX(tanggal_transaksi) AS tgl_akhir_data,
        COUNT(*) AS jumlah_trx,
        COALESCE(SUM(harga), 0) AS total_omzet,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN harga ELSE 0 END), 0) AS tunai,
        COALESCE(SUM(CASE WHEN metode_pembayaran IN ('QRIS', 'Transfer') THEN harga ELSE 0 END), 0) AS non_tunai
    FROM transaksi
    WHERE YEARWEEK(tanggal_transaksi, 1) = YEARWEEK('$tgl_aman', 1)
");
$mingguan = mysqli_fetch_assoc($q_mingguan);

$q_biaya_mingguan = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS total_biaya
    FROM biaya_operasional
    WHERE YEARWEEK(tanggal_biaya, 1) = YEARWEEK('$tgl_aman', 1)
");
$biaya_mingguan = (float) mysqli_fetch_assoc($q_biaya_mingguan)['total_biaya'];

// Hitung label rentang Senin - Minggu dari $tanggal_pilih
$ts_pilih     = strtotime($tanggal_pilih);
$hari_ke_nol  = (int) date('N', $ts_pilih) - 1; // 0 = Senin, 6 = Minggu
$senin_pekan  = date('Y-m-d', strtotime("-{$hari_ke_nol} days", $ts_pilih));
$minggu_pekan = date('Y-m-d', strtotime("+6 days", strtotime($senin_pekan)));

// 3. Rekapan Bulanan
$q_bulanan = mysqli_query($conn, "
    SELECT
        COUNT(*) AS jumlah_trx,
        COALESCE(SUM(harga), 0) AS omzet_bulanan,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN harga ELSE 0 END), 0) AS tunai,
        COALESCE(SUM(CASE WHEN metode_pembayaran IN ('QRIS', 'Transfer') THEN harga ELSE 0 END), 0) AS non_tunai
    FROM transaksi
    WHERE DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$bulan_aman'
");
$bulanan       = mysqli_fetch_assoc($q_bulanan);
$omzet_bulanan = (float) $bulanan['omzet_bulanan'];
$skema_acuan   = ($omzet_bulanan > 5000000) ? '60:40' : '50:50';

$q_biaya_bulan = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS biaya_bulanan
    FROM biaya_operasional
    WHERE DATE_FORMAT(tanggal_biaya, '%Y-%m') = '$bulan_aman'
");
$biaya_bulanan = (float) mysqli_fetch_assoc($q_biaya_bulan)['biaya_bulanan'];

// Transaksi terbaru pada tanggal terpilih
$q_transaksi_terbaru = mysqli_query($conn, "
    SELECT * FROM transaksi
    WHERE tanggal_transaksi = '$tgl_aman'
    ORDER BY id DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ringkasan Pengelola - BarraCut</title>
    <?php include '../includes/theme.php'; ?>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 pb-2 border-bottom">
        <div>
            <div class="small text-uppercase fw-bold text-warning">Meja Pengelola</div>
            <h2 class="fw-bold mb-0">Ringkasan Kas &amp; Operasional</h2>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <label class="form-label mb-0 small text-muted">Tanggal Acuan:</label>
            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= htmlspecialchars($tanggal_pilih) ?>">
            <button type="submit" class="btn btn-sm btn-bc-primary">Terapkan</button>
        </form>
    </div>

    <!-- Baris 1: Sorotan Harian -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="bc-stat-card bc-stat-accent h-100">
                <div class="bc-stat-label">Omzet Harian (<?= htmlspecialchars($tanggal_pilih) ?>)</div>
                <div class="bc-stat-value"><?= rupiah($harian['total_omzet']) ?></div>
                <div class="small text-muted mt-1"><?= (int) $harian['jumlah_trx'] ?> transaksi</div>
                <a href="transaksi.php?tanggal=<?= urlencode($tanggal_pilih) ?>" class="btn btn-sm btn-outline-dark mt-3">
                    <i class="bi bi-plus-circle me-1"></i> Catat / Lihat Transaksi
                </a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Rekap Tunai Harian</div>
                <div class="bc-stat-value text-success"><?= rupiah($harian['tunai']) ?></div>
                <div class="small text-muted mt-2"><i class="bi bi-cash-stack me-1"></i> Uang kas di laci</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Rekap Non-Tunai Harian</div>
                <div class="bc-stat-value text-primary"><?= rupiah($harian['non_tunai']) ?></div>
                <div class="small text-muted mt-2"><i class="bi bi-qr-code me-1"></i> QRIS &amp; Transfer (input manual)</div>
            </div>
        </div>
    </div>

    <!-- Baris 2: Tabel Perbandingan Rekapan Harian, Mingguan & Bulanan -->
    <div class="bc-card mb-4">
        <div class="bc-card-header">
            <span>Rekapan Harian, Mingguan &amp; Bulanan</span>
            <span class="badge bg-dark">Skema Bulanan: <?= $skema_acuan ?></span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table bc-table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Rentang Waktu</th>
                        <th class="text-center">Trx</th>
                        <th>Tunai</th>
                        <th>Non-Tunai</th>
                        <th>Biaya</th>
                        <th>Total Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-bold">Harian</td>
                        <td class="small text-muted"><?= htmlspecialchars($tanggal_pilih) ?></td>
                        <td class="text-center"><?= (int) $harian['jumlah_trx'] ?></td>
                        <td class="text-success tabular-nums"><?= rupiah($harian['tunai']) ?></td>
                        <td class="text-primary tabular-nums"><?= rupiah($harian['non_tunai']) ?></td>
                        <td class="text-danger tabular-nums"><?= rupiah($biaya_harian) ?></td>
                        <td class="fw-bold tabular-nums"><?= rupiah($harian['total_omzet']) ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Mingguan</td>
                        <td class="small text-muted"><?= htmlspecialchars($senin_pekan) ?> s/d <?= htmlspecialchars($minggu_pekan) ?></td>
                        <td class="text-center"><?= (int) $mingguan['jumlah_trx'] ?></td>
                        <td class="text-success tabular-nums"><?= rupiah($mingguan['tunai']) ?></td>
                        <td class="text-primary tabular-nums"><?= rupiah($mingguan['non_tunai']) ?></td>
                        <td class="text-danger tabular-nums"><?= rupiah($biaya_mingguan) ?></td>
                        <td class="fw-bold tabular-nums"><?= rupiah($mingguan['total_omzet']) ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Bulanan</td>
                        <td class="small text-muted">Bulan <?= htmlspecialchars($bulan_pilih) ?></td>
                        <td class="text-center"><?= (int) $bulanan['jumlah_trx'] ?></td>
                        <td class="text-success tabular-nums"><?= rupiah($bulanan['tunai']) ?></td>
                        <td class="text-primary tabular-nums"><?= rupiah($bulanan['non_tunai']) ?></td>
                        <td class="text-danger tabular-nums"><?= rupiah($biaya_bulanan) ?></td>
                        <td class="fw-bold tabular-nums"><?= rupiah($omzet_bulanan) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent small text-muted">
            Omzet bulanan &gt; Rp5.000.000 berlaku skema 60:40; &le; Rp5.000.000 berlaku 50:50.
        </div>
    </div>

    <!-- Baris 3: Akses Cepat & Transaksi Terbaru -->
    <div class="row g-4">
        <div class="col-md-4">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Akses Cepat</span>
                    <i class="bi bi-lightning-charge text-warning"></i>
                </div>
                <div class="card-body d-grid gap-2">
                    <a href="transaksi.php" class="btn btn-bc-primary text-start">
                        <i class="bi bi-receipt me-2"></i> Input Transaksi Harian
                    </a>
                    <a href="operasional.php" class="btn btn-outline-dark text-start">
                        <i class="bi bi-wallet2 me-2"></i> Input Biaya Operasional
                    </a>
                    <a href="bagi_hasil.php" class="btn btn-outline-dark text-start">
                        <i class="bi bi-pie-chart me-2"></i> Hitung Bagi Hasil 2 Mingguan
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Transaksi Terbaru (<?= htmlspecialchars($tanggal_pilih) ?>)</span>
                    <a href="transaksi.php?tanggal=<?= urlencode($tanggal_pilih) ?>" class="small text-decoration-none">Lihat semua &rarr;</a>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table bc-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Layanan</th>
                                <th>Metode</th>
                                <th>Harga</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_transaksi_terbaru) === 0): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada transaksi pada tanggal ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($row = mysqli_fetch_assoc($q_transaksi_terbaru)): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_layanan']) ?></td>
                                        <td><?= htmlspecialchars($row['metode_pembayaran']) ?></td>
                                        <td class="tabular-nums fw-semibold"><?= rupiah($row['harga']) ?></td>
                                        <td><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>