<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'investor') {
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

$ts_pilih     = strtotime($tanggal_pilih);
$hari_ke_nol  = (int) date('N', $ts_pilih) - 1;
$senin_pekan  = date('Y-m-d', strtotime("-{$hari_ke_nol} days", $ts_pilih));
$minggu_pekan = date('Y-m-d', strtotime("+6 days", strtotime($senin_pekan)));

// 3. Rekapan Bulanan & Skema Bagi Hasil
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

$q_biaya_bulan = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS biaya_bulanan
    FROM biaya_operasional
    WHERE DATE_FORMAT(tanggal_biaya, '%Y-%m') = '$bulan_aman'
");
$biaya_bulanan = (float) mysqli_fetch_assoc($q_biaya_bulan)['biaya_bulanan'];

// Skema acuan: > Rp5.000.000 -> 60:40 (60% pengelola / 40% investor), <= Rp5.000.000 -> 50:50
if ($omzet_bulanan > 5000000) {
    $skema_label    = '60:40';
    $porsi_investor = 0.40;
} else {
    $skema_label    = '50:50';
    $porsi_investor = 0.50;
}

$bersih_harian   = (float) $harian['total_omzet'] - $biaya_harian;
$bersih_mingguan = (float) $mingguan['total_omzet'] - $biaya_mingguan;
$bersih_bulanan  = $omzet_bulanan - $biaya_bulanan;

$est_investor_harian   = max(0, $bersih_harian) * $porsi_investor;
$est_investor_mingguan = max(0, $bersih_mingguan) * $porsi_investor;
$est_investor_bulanan  = max(0, $bersih_bulanan) * $porsi_investor;

// Riwayat perhitungan bagi hasil jika tabel bagi_hasil tersedia
$riwayat_bagi_hasil = null;
$cek_tabel_bh = mysqli_query($conn, "SHOW TABLES LIKE 'bagi_hasil'");
if ($cek_tabel_bh && mysqli_num_rows($cek_tabel_bh) > 0) {
    $riwayat_bagi_hasil = mysqli_query($conn, "
        SELECT * FROM bagi_hasil
        ORDER BY id DESC
        LIMIT 5
    ");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ringkasan Investor - BarraCut</title>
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
            <label class="form-label mb-0 small text-muted">Tanggal Acuan:</label>
            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= htmlspecialchars($tanggal_pilih) ?>">
            <button type="submit" class="btn btn-sm btn-bc-primary">Terapkan</button>
        </form>
    </div>

    <!-- Ringkasan Bulanan Utama -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="bc-stat-card bc-stat-accent h-100">
                <div class="bc-stat-label">Omzet Bulan <?= htmlspecialchars($bulan_pilih) ?></div>
                <div class="bc-stat-value"><?= rupiah($omzet_bulanan) ?></div>
                <div class="mt-2">
                    <span class="badge bg-dark">Skema Aktif: <?= $skema_label ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Biaya Operasional Bulan Ini</div>
                <div class="bc-stat-value text-danger"><?= rupiah($biaya_bulanan) ?></div>
                <div class="small text-muted mt-2">Total pengeluaran operasional tercatat</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Estimasi Porsi Investor (Bulanan)</div>
                <div class="bc-stat-value text-success"><?= rupiah($est_investor_bulanan) ?></div>
                <div class="small text-muted mt-2">
                    Dari laba bersih (omzet &minus; biaya): <?= rupiah($bersih_bulanan) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Rekapan Harian, Mingguan & Bulanan -->
    <div class="bc-card mb-4">
        <div class="bc-card-header">
            <span>Rekapan Harian, Mingguan &amp; Bulanan</span>
            <span class="small text-muted">Porsi Investor: <?= (int) ($porsi_investor * 100) ?>% (Skema <?= $skema_label ?>)</span>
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
                        <th>Omzet</th>
                        <th>Est. Investor</th>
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
                        <td class="fw-bold text-success tabular-nums"><?= rupiah($est_investor_harian) ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Mingguan</td>
                        <td class="small text-muted"><?= htmlspecialchars($senin_pekan) ?> s/d <?= htmlspecialchars($minggu_pekan) ?></td>
                        <td class="text-center"><?= (int) $mingguan['jumlah_trx'] ?></td>
                        <td class="text-success tabular-nums"><?= rupiah($mingguan['tunai']) ?></td>
                        <td class="text-primary tabular-nums"><?= rupiah($mingguan['non_tunai']) ?></td>
                        <td class="text-danger tabular-nums"><?= rupiah($biaya_mingguan) ?></td>
                        <td class="fw-bold tabular-nums"><?= rupiah($mingguan['total_omzet']) ?></td>
                        <td class="fw-bold text-success tabular-nums"><?= rupiah($est_investor_mingguan) ?></td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Bulanan</td>
                        <td class="small text-muted">Bulan <?= htmlspecialchars($bulan_pilih) ?></td>
                        <td class="text-center"><?= (int) $bulanan['jumlah_trx'] ?></td>
                        <td class="text-success tabular-nums"><?= rupiah($bulanan['tunai']) ?></td>
                        <td class="text-primary tabular-nums"><?= rupiah($bulanan['non_tunai']) ?></td>
                        <td class="text-danger tabular-nums"><?= rupiah($biaya_bulanan) ?></td>
                        <td class="fw-bold tabular-nums"><?= rupiah($omzet_bulanan) ?></td>
                        <td class="fw-bold text-success tabular-nums"><?= rupiah($est_investor_bulanan) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent small text-muted">
            Omzet bulanan &gt; Rp5.000.000 berlaku skema 60:40; &le; Rp5.000.000 berlaku 50:50. Estimasi dihitung dari (Omzet &minus; Biaya Operasional) sesuai porsi investor.
        </div>
    </div>

    <!-- Riwayat Bagi Hasil (Jika Tabel bagi_hasil Ada) -->
    <?php if ($riwayat_bagi_hasil !== null): ?>
    <div class="bc-card">
        <div class="bc-card-header">
            <span>Riwayat Bagi Hasil Tercatat</span>
            <span class="small text-muted">5 data terakhir</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table bc-table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Periode</th>
                        <th>Skema</th>
                        <th>Bagian Investor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($riwayat_bagi_hasil) === 0): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Belum ada catatan bagi hasil tersimpan.</td>
                        </tr>
                    <?php else: ?>
                        <?php while ($bh = mysqli_fetch_assoc($riwayat_bagi_hasil)): ?>
                            <tr>
                                <td>#<?= (int) $bh['id'] ?></td>
                                <td><?= htmlspecialchars($bh['periode'] ?? $bh['tanggal_mulai'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($bh['skema'] ?? '-') ?></td>
                                <td class="fw-bold text-success tabular-nums">
                                    <?= rupiah($bh['bagian_investor'] ?? $bh['nominal_investor'] ?? 0) ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>