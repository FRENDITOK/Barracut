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

function badgeStatus($status) {
    switch ($status) {
        case 'Disetujui':
            return '<span class="badge bg-success">Disetujui</span>';
        case 'Ditolak':
            return '<span class="badge bg-danger">Ditolak</span>';
        default:
            return '<span class="badge bg-warning text-dark">Menunggu</span>';
    }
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

$q_alat_stat = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_pengajuan,
        COALESCE(SUM(CASE WHEN status_persetujuan = 'Menunggu' THEN 1 ELSE 0 END), 0) AS menunggu
    FROM pengajuan_alat
");
$alat_stat = mysqli_fetch_assoc($q_alat_stat);

$q_alat_terbaru = mysqli_query($conn, "SELECT * FROM pengajuan_alat ORDER BY id DESC LIMIT 5");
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

    <!-- Baris 1: Rekap Transaksi Harian -->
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

    <!-- Baris 2: Ringkasan Bulanan, Operasional & Alat -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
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
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Biaya Operasional (<?= htmlspecialchars($bulan_pilih) ?>)</div>
                <div class="bc-stat-value text-danger"><?= rupiah($biaya_bulanan) ?></div>
                <a href="operasional.php?bulan=<?= urlencode($bulan_pilih) ?>" class="btn btn-sm btn-outline-dark mt-3">
                    <i class="bi bi-wallet2 me-1"></i> Kelola Operasional
                </a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Pengajuan Alat ke Investor</div>
                <div class="bc-stat-value">
                    <?= (int) $alat_stat['menunggu'] ?> <span class="fs-6 fw-normal text-muted">Menunggu</span>
                </div>
                <div class="small text-muted mt-1">Total pengajuan: <?= (int) $alat_stat['total_pengajuan'] ?> item</div>
                <a href="pengajuan_alat.php" class="btn btn-sm btn-outline-dark mt-2">
                    <i class="bi bi-tools me-1"></i> Ajukan / Pantau Alat
                </a>
            </div>
        </div>
    </div>

    <!-- Akses Cepat & Status Pengajuan Alat Terbaru -->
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
                    <a href="pengajuan_alat.php" class="btn btn-outline-dark text-start">
                        <i class="bi bi-tools me-2"></i> Ajukan Penggantian / Penambahan Alat
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Pengajuan Alat Terbaru</span>
                    <a href="pengajuan_alat.php" class="small text-decoration-none">Lihat semua &rarr;</a>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table bc-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Nama Alat</th>
                                <th>Jenis</th>
                                <th>Estimasi</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_alat_terbaru) === 0): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada pengajuan alat.</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($row = mysqli_fetch_assoc($q_alat_terbaru)): ?>
                                    <tr>
                                        <td class="tabular-nums"><?= htmlspecialchars($row['tanggal_pengajuan']) ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_alat']) ?></td>
                                        <td><?= htmlspecialchars($row['jenis_pengajuan']) ?></td>
                                        <td class="tabular-nums"><?= rupiah($row['estimasi_biaya']) ?></td>
                                        <td><?= badgeStatus($row['status_persetujuan']) ?></td>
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