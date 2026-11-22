<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'investor') {
    header("Location: ../auth/login.php");
    exit;
}

$bulan_pilih = isset($_GET['bulan']) && preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'])
    ? $_GET['bulan']
    : date('Y-m');

$bulan_aman = mysqli_real_escape_string($conn, $bulan_pilih);

function rupiah($angka) {
    return "Rp" . number_format((float) $angka, 0, ',', '.');
}

$q_omzet = mysqli_query($conn, "
    SELECT
        COALESCE(SUM(harga), 0) AS total_omzet,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN harga ELSE 0 END), 0) AS total_tunai,
        COALESCE(SUM(CASE WHEN metode_pembayaran IN ('QRIS', 'Transfer') THEN harga ELSE 0 END), 0) AS total_non_tunai
    FROM transaksi
    WHERE DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$bulan_aman'
");
$omzet = mysqli_fetch_assoc($q_omzet);

$q_biaya = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS total_biaya
    FROM biaya_operasional
    WHERE DATE_FORMAT(tanggal_biaya, '%Y-%m') = '$bulan_aman'
");
$biaya = mysqli_fetch_assoc($q_biaya);

$laba_bersih_bulan = (float) $omzet['total_omzet'] - (float) $biaya['total_biaya'];
$skema_bulan_ini   = ((float) $omzet['total_omzet'] > 5000000) ? '60:40' : '50:50';

$q_alat = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_pengajuan,
        COALESCE(SUM(CASE WHEN status_persetujuan = 'Menunggu' THEN 1 ELSE 0 END), 0) AS menunggu_jumlah
    FROM pengajuan_alat
");
$alat = mysqli_fetch_assoc($q_alat);

$q_bagi_hasil = mysqli_query($conn, "SELECT * FROM bagi_hasil ORDER BY id DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Investor - BarraCut</title>
    <?php include '../includes/theme.php'; ?>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 pb-2 border-bottom">
        <div>
            <div class="small text-uppercase fw-bold text-warning">Portal Investor</div>
            <h2 class="fw-bold mb-0">Monitoring Omzet &amp; Bagi Hasil</h2>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <label class="form-label mb-0 small text-muted">Bulan:</label>
            <input type="month" name="bulan" class="form-control form-control-sm" value="<?= htmlspecialchars($bulan_pilih) ?>">
            <button type="submit" class="btn btn-sm btn-bc-primary">Tampilkan</button>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="bc-stat-card bc-stat-accent h-100">
                <div class="bc-stat-label">Omzet Bulan <?= htmlspecialchars($bulan_pilih) ?></div>
                <div class="bc-stat-value"><?= rupiah($omzet['total_omzet']) ?></div>
                <div class="small text-muted mt-2 tabular-nums">
                    Tunai: <?= rupiah($omzet['total_tunai']) ?><br>
                    Non-Tunai: <?= rupiah($omzet['total_non_tunai']) ?>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Biaya Operasional</div>
                <div class="bc-stat-value text-danger"><?= rupiah($biaya['total_biaya']) ?></div>
                <div class="small text-muted mt-2">Pengurang sebelum bagi hasil</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Laba Bersih Bulanan</div>
                <div class="bc-stat-value <?= $laba_bersih_bulan >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= rupiah($laba_bersih_bulan) ?>
                </div>
                <span class="badge bg-dark mt-2">Skema: <?= $skema_bulan_ini ?></span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Pengajuan Alat</div>
                <div class="bc-stat-value">
                    <?= (int) $alat['menunggu_jumlah'] ?> <span class="fs-6 fw-normal text-muted">Menunggu</span>
                </div>
                <div class="small text-muted mt-1">Total: <?= (int) $alat['total_pengajuan'] ?> pengajuan</div>
                <a href="persetujuan_alat.php" class="btn btn-sm btn-outline-dark mt-2">Tinjau Persetujuan</a>
            </div>
        </div>
    </div>

    <div class="bc-card">
        <div class="bc-card-header">
            <span>Riwayat Perhitungan Bagi Hasil (2 Mingguan)</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table bc-table table-hover mb-0">
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th>Periode</th>
                        <th>Omzet Periode</th>
                        <th>Biaya Op.</th>
                        <th>Laba Bersih</th>
                        <th>Omzet Bulanan</th>
                        <th>Skema</th>
                        <th>Bagian Pengelola</th>
                        <th>Bagian Investor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($q_bagi_hasil) === 0): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Belum ada data bagi hasil yang dicatat.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($q_bagi_hasil)): ?>
                            <tr>
                                <td class="tabular-nums"><?= $no++ ?></td>
                                <td class="tabular-nums"><?= htmlspecialchars($row['periode_mulai']) ?> s/d <?= htmlspecialchars($row['periode_selesai']) ?></td>
                                <td class="tabular-nums"><?= rupiah($row['omzet_periode']) ?></td>
                                <td class="tabular-nums text-danger"><?= rupiah($row['total_biaya_operasional']) ?></td>
                                <td class="tabular-nums fw-semibold"><?= rupiah($row['laba_bersih']) ?></td>
                                <td class="tabular-nums"><?= rupiah($row['omzet_bulanan']) ?></td>
                                <td><span class="badge bg-dark"><?= htmlspecialchars($row['skema_bagi_hasil']) ?></span></td>
                                <td class="tabular-nums text-primary fw-semibold"><?= rupiah($row['bagian_pengelola']) ?></td>
                                <td class="tabular-nums text-success fw-bold"><?= rupiah($row['bagian_investor']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>