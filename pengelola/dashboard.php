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

$q_harian = mysqli_query($conn, "
    SELECT
        COALESCE(SUM(harga), 0) AS total_harian,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN harga ELSE 0 END), 0) AS tunai_harian,
        COALESCE(SUM(CASE WHEN metode_pembayaran IN ('QRIS', 'Transfer') THEN harga ELSE 0 END), 0) AS non_tunai_harian
    FROM transaksi
    WHERE tanggal_transaksi = '$tgl_aman'
");
$harian = mysqli_fetch_assoc($q_harian);

$q_bulanan = mysqli_query($conn, "
    SELECT COALESCE(SUM(harga), 0) AS omzet_bulanan
    FROM transaksi
    WHERE DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$bulan_aman'
");
$omzet_bulanan = (float) mysqli_fetch_assoc($q_bulanan)['omzet_bulanan'];
$skema_acuan   = ($omzet_bulanan > 5000000) ? '60:40' : '50:50';

$q_biaya_bulan = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS biaya_bulanan
    FROM biaya_operasional
    WHERE DATE_FORMAT(tanggal_biaya, '%Y-%m') = '$bulan_aman'
");
$biaya_bulanan = (float) mysqli_fetch_assoc($q_biaya_bulan)['biaya_bulanan'];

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
            <label class="form-label mb-0 small text-muted">Tanggal:</label>
            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= htmlspecialchars($tanggal_pilih) ?>">
            <button type="submit" class="btn btn-sm btn-bc-primary">Terapkan</button>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="bc-stat-card bc-stat-accent h-100">
                <div class="bc-stat-label">Omzet Harian (<?= htmlspecialchars($tanggal_pilih) ?>)</div>
                <div class="bc-stat-value"><?= rupiah($harian['total_harian']) ?></div>
                <a href="transaksi.php?tanggal=<?= urlencode($tanggal_pilih) ?>" class="btn btn-sm btn-outline-dark mt-3">
                    <i class="bi bi-plus-circle me-1"></i> Catat / Lihat Transaksi
                </a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Rekap Tunai Harian</div>
                <div class="bc-stat-value text-success"><?= rupiah($harian['tunai_harian']) ?></div>
                <div class="small text-muted mt-2"><i class="bi bi-cash-stack me-1"></i> Uang kas di laci</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Rekap Non-Tunai Harian</div>
                <div class="bc-stat-value text-primary"><?= rupiah($harian['non_tunai_harian']) ?></div>
                <div class="small text-muted mt-2"><i class="bi bi-qr-code me-1"></i> QRIS &amp; Transfer (input manual)</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Omzet Bulan <?= htmlspecialchars($bulan_pilih) ?></div>
                <div class="bc-stat-value"><?= rupiah($omzet_bulanan) ?></div>
                <div class="mt-2">
                    <span class="badge bg-dark">Skema Aktif: <?= $skema_acuan ?></span>
                </div>
                <div class="small text-muted mt-2">
                    Omzet bulanan &gt; Rp5.000.000 berlaku 60:40; &le; Rp5.000.000 berlaku 50:50.
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Biaya Operasional (<?= htmlspecialchars($bulan_pilih) ?>)</div>
                <div class="bc-stat-value text-danger"><?= rupiah($biaya_bulanan) ?></div>
                <a href="operasional.php?bulan=<?= urlencode($bulan_pilih) ?>" class="btn btn-sm btn-outline-dark mt-3">
                    <i class="bi bi-wallet2 me-1"></i> Kelola Operasional
                </a>
            </div>
        </div>
    </div>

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