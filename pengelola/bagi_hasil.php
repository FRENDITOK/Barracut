<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengelola') {
    header("Location: ../auth/login.php");
    exit;
}

$periode_mulai   = isset($_GET['mulai']) && $_GET['mulai'] !== '' ? $_GET['mulai'] : date('Y-m-01');
$periode_selesai = isset($_GET['selesai']) && $_GET['selesai'] !== '' ? $_GET['selesai'] : date('Y-m-15');

$pesan = '';
$error = '';

function rupiah($angka) {
    return "Rp" . number_format((float) $angka, 0, ',', '.');
}

function hitungBagiHasil($conn, $mulai, $selesai) {
    $mulai_sql   = mysqli_real_escape_string($conn, $mulai);
    $selesai_sql = mysqli_real_escape_string($conn, $selesai);
    $bulan_acuan = mysqli_real_escape_string($conn, substr($selesai, 0, 7));

    $q_omzet_periode = mysqli_query($conn, "
        SELECT COALESCE(SUM(harga), 0) AS omzet_periode
        FROM transaksi
        WHERE tanggal_transaksi BETWEEN '$mulai_sql' AND '$selesai_sql'
    ");
    $omzet_periode = (float) mysqli_fetch_assoc($q_omzet_periode)['omzet_periode'];

    $q_omzet_bulanan = mysqli_query($conn, "
        SELECT COALESCE(SUM(harga), 0) AS omzet_bulanan
        FROM transaksi
        WHERE DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$bulan_acuan'
    ");
    $omzet_bulanan = (float) mysqli_fetch_assoc($q_omzet_bulanan)['omzet_bulanan'];

    $q_biaya = mysqli_query($conn, "
        SELECT COALESCE(SUM(jumlah), 0) AS total_biaya
        FROM biaya_operasional
        WHERE tanggal_biaya BETWEEN '$mulai_sql' AND '$selesai_sql'
    ");
    $total_biaya = (float) mysqli_fetch_assoc($q_biaya)['total_biaya'];

    $laba_bersih = $omzet_periode - $total_biaya;

    if ($omzet_bulanan > 5000000) {
        $skema = '60:40';
        $persen_pengelola = 0.60;
        $persen_investor  = 0.40;
    } else {
        $skema = '50:50';
        $persen_pengelola = 0.50;
        $persen_investor  = 0.50;
    }

    if ($laba_bersih > 0) {
        $bagian_pengelola = $laba_bersih * $persen_pengelola;
        $bagian_investor  = $laba_bersih * $persen_investor;
    } else {
        $bagian_pengelola = 0;
        $bagian_investor  = 0;
    }

    return [
        'bulan_acuan'      => $bulan_acuan,
        'omzet_periode'    => $omzet_periode,
        'omzet_bulanan'    => $omzet_bulanan,
        'total_biaya'      => $total_biaya,
        'laba_bersih'      => $laba_bersih,
        'skema'            => $skema,
        'bagian_pengelola' => $bagian_pengelola,
        'bagian_investor'  => $bagian_investor,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_bagi_hasil'])) {
    $p_mulai   = $_POST['periode_mulai'];
    $p_selesai = $_POST['periode_selesai'];

    if ($p_mulai === '' || $p_selesai === '' || $p_mulai > $p_selesai) {
        $error = "Rentang tanggal periode tidak valid.";
    } else {
        $hasil_simpan = hitungBagiHasil($conn, $p_mulai, $p_selesai);

        $m_sql  = mysqli_real_escape_string($conn, $p_mulai);
        $s_sql  = mysqli_real_escape_string($conn, $p_selesai);
        $op_sql = $hasil_simpan['omzet_periode'];
        $ob_sql = $hasil_simpan['omzet_bulanan'];
        $bi_sql = $hasil_simpan['total_biaya'];
        $lb_sql = $hasil_simpan['laba_bersih'];
        $sk_sql = mysqli_real_escape_string($conn, $hasil_simpan['skema']);
        $bp_sql = $hasil_simpan['bagian_pengelola'];
        $bi_inv = $hasil_simpan['bagian_investor'];

        $sql_insert = "INSERT INTO bagi_hasil (
            periode_mulai, periode_selesai, omzet_periode, omzet_bulanan,
            total_biaya_operasional, laba_bersih, skema_bagi_hasil,
            bagian_pengelola, bagian_investor
        ) VALUES (
            '$m_sql', '$s_sql', '$op_sql', '$ob_sql',
            '$bi_sql', '$lb_sql', '$sk_sql',
            '$bp_sql', '$bi_inv'
        )";

        if (mysqli_query($conn, $sql_insert)) {
            header("Location: bagi_hasil.php?mulai=" . urlencode($p_mulai) . "&selesai=" . urlencode($p_selesai) . "&status=tersimpan");
            exit;
        } else {
            $error = "Gagal menyimpan perhitungan bagi hasil: " . mysqli_error($conn);
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM bagi_hasil WHERE id = $id_hapus");
    header("Location: bagi_hasil.php?mulai=" . urlencode($periode_mulai) . "&selesai=" . urlencode($periode_selesai) . "&status=dihapus");
    exit;
}

if (isset($_GET['status'])) {
    if ($_GET['status'] === 'tersimpan') {
        $pesan = "Perhitungan bagi hasil berhasil disimpan ke riwayat.";
    } elseif ($_GET['status'] === 'dihapus') {
        $pesan = "Riwayat bagi hasil berhasil dihapus.";
    }
}

$valid_range = ($periode_mulai !== '' && $periode_selesai !== '' && $periode_mulai <= $periode_selesai);
if (!$valid_range) {
    $error = "Tanggal mulai tidak boleh melebihi tanggal selesai.";
    $periode_mulai   = date('Y-m-01');
    $periode_selesai = date('Y-m-15');
}

$preview   = hitungBagiHasil($conn, $periode_mulai, $periode_selesai);
$q_riwayat = mysqli_query($conn, "SELECT * FROM bagi_hasil ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bagi Hasil 2 Mingguan - BarraCut</title>
    <?php include '../includes/theme.php'; ?>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="bc-page-head">
        <div class="small text-uppercase fw-bold text-warning mb-1">Pembagian Profit</div>
        <h2 class="fw-bold mb-0">Perhitungan Bagi Hasil (2 Mingguan)</h2>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-success mb-4"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger mb-4"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bc-card mb-4">
        <div class="bc-card-body-lg">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Periode Mulai</label>
                    <input type="date" name="mulai" class="form-control" value="<?= htmlspecialchars($periode_mulai) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Periode Selesai</label>
                    <input type="date" name="selesai" class="form-control" value="<?= htmlspecialchars($periode_selesai) ?>" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-bc-primary w-100">Hitung Ulang Periode</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Omzet Periode</div>
                <div class="bc-stat-value tabular-nums"><?= rupiah($preview['omzet_periode']) ?></div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Biaya Operasional</div>
                <div class="bc-stat-value text-danger tabular-nums"><?= rupiah($preview['total_biaya']) ?></div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Laba Bersih</div>
                <div class="bc-stat-value tabular-nums <?= $preview['laba_bersih'] >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= rupiah($preview['laba_bersih']) ?>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="bc-stat-card bc-stat-accent h-100">
                <div class="bc-stat-label">Omzet Bulan <?= htmlspecialchars($preview['bulan_acuan']) ?></div>
                <div class="bc-stat-value tabular-nums"><?= rupiah($preview['omzet_bulanan']) ?></div>
                <span class="badge bg-dark text-warning mt-2">Skema: <?= htmlspecialchars($preview['skema']) ?></span>
            </div>
        </div>
    </div>

    <div class="bc-card mb-4">
        <div class="bc-card-header flex-wrap">
            <span>Hasil Pembagian Laba Bersih (Skema <?= htmlspecialchars($preview['skema']) ?>)</span>
            <span class="badge bg-warning text-dark px-3 py-2">
                Periode <?= htmlspecialchars($periode_mulai) ?> s/d <?= htmlspecialchars($periode_selesai) ?>
            </span>
        </div>
        <div class="bc-card-body-lg">
            <div class="row g-4 mb-3">
                <div class="col-md-6">
                    <div class="p-4 rounded-3 border" style="background-color: #FCFBF9;">
                        <div class="small text-muted fw-semibold">Bagian Pengelola (<?= $preview['skema'] === '60:40' ? '60%' : '50%' ?>)</div>
                        <div class="h3 fw-bold mt-2 mb-0 text-primary tabular-nums"><?= rupiah($preview['bagian_pengelola']) ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-4 rounded-3 border" style="background-color: #FCFBF9;">
                        <div class="small text-muted fw-semibold">Bagian Investor (<?= $preview['skema'] === '60:40' ? '40%' : '50%' ?>)</div>
                        <div class="h3 fw-bold mt-2 mb-0 text-success tabular-nums"><?= rupiah($preview['bagian_investor']) ?></div>
                    </div>
                </div>
            </div>
            <p class="small text-muted mb-4">
                Aturan laporan: Laba bersih = Omzet periode &minus; Biaya operasional. Jika omzet bulanan &gt; Rp5.000.000, pembagian 60% pengelola dan 40% investor; jika &le; Rp5.000.000, pembagian 50:50.
            </p>
            <form method="POST">
                <input type="hidden" name="periode_mulai" value="<?= htmlspecialchars($periode_mulai) ?>">
                <input type="hidden" name="periode_selesai" value="<?= htmlspecialchars($periode_selesai) ?>">
                <button type="submit" name="simpan_bagi_hasil" class="btn btn-bc-brass">
                    <i class="bi bi-bookmark-check me-2"></i>Simpan Rekap Bagi Hasil Ini
                </button>
            </form>
        </div>
    </div>

    <div class="bc-card">
        <div class="bc-card-header">
            <span>Riwayat Perhitungan Bagi Hasil</span>
        </div>
        <div class="table-responsive">
            <table class="table bc-table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Periode</th>
                        <th>Omzet Periode</th>
                        <th>Biaya Op.</th>
                        <th>Laba Bersih</th>
                        <th>Omzet Bulanan</th>
                        <th>Skema</th>
                        <th>Pengelola</th>
                        <th>Investor</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($q_riwayat) === 0): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">Belum ada riwayat bagi hasil tersimpan.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($q_riwayat)): ?>
                            <tr>
                                <td class="tabular-nums text-muted"><?= $no++ ?></td>
                                <td class="tabular-nums text-nowrap"><?= htmlspecialchars($row['periode_mulai']) ?> s/d <?= htmlspecialchars($row['periode_selesai']) ?></td>
                                <td class="tabular-nums"><?= rupiah($row['omzet_periode']) ?></td>
                                <td class="tabular-nums text-danger"><?= rupiah($row['total_biaya_operasional']) ?></td>
                                <td class="tabular-nums fw-semibold"><?= rupiah($row['laba_bersih']) ?></td>
                                <td class="tabular-nums"><?= rupiah($row['omzet_bulanan']) ?></td>
                                <td><span class="badge bg-dark text-warning"><?= htmlspecialchars($row['skema_bagi_hasil']) ?></span></td>
                                <td class="tabular-nums text-primary fw-semibold"><?= rupiah($row['bagian_pengelola']) ?></td>
                                <td class="tabular-nums text-success fw-semibold"><?= rupiah($row['bagian_investor']) ?></td>
                                <td class="text-end">
                                    <a href="bagi_hasil.php?hapus=<?= (int) $row['id'] ?>&mulai=<?= urlencode($periode_mulai) ?>&selesai=<?= urlencode($periode_selesai) ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('Hapus riwayat ini?')">Hapus</a>
                                </td>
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