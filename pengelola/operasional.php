<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengelola') {
    header("Location: ../auth/login.php");
    exit;
}

$bulan_filter = isset($_GET['bulan']) && preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'])
    ? $_GET['bulan']
    : date('Y-m');

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_biaya'])) {
    $tgl        = mysqli_real_escape_string($conn, $_POST['tanggal_biaya']);
    $nama_biaya = mysqli_real_escape_string($conn, trim($_POST['nama_biaya']));
    $jumlah     = (float) $_POST['jumlah'];
    $keterangan = mysqli_real_escape_string($conn, trim($_POST['keterangan']));

    if ($nama_biaya === '' || $jumlah <= 0) {
        $error = "Nama biaya wajib diisi dan jumlah harus lebih dari 0.";
    } else {
        $ket_sql = ($keterangan !== '') ? "'$keterangan'" : "NULL";
        $sql = "INSERT INTO biaya_operasional (tanggal_biaya, nama_biaya, jumlah, keterangan)
                VALUES ('$tgl', '$nama_biaya', '$jumlah', $ket_sql)";
        if (mysqli_query($conn, $sql)) {
            $bulan_baru = substr($tgl, 0, 7);
            header("Location: operasional.php?bulan=" . urlencode($bulan_baru) . "&status=sukses");
            exit;
        } else {
            $error = "Gagal menyimpan biaya operasional: " . mysqli_error($conn);
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus      = (int) $_GET['hapus'];
    $bulan_kembali = isset($_GET['bulan']) && preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'])
        ? $_GET['bulan']
        : date('Y-m');
    mysqli_query($conn, "DELETE FROM biaya_operasional WHERE id = $id_hapus");
    header("Location: operasional.php?bulan=" . urlencode($bulan_kembali) . "&status=dihapus");
    exit;
}

if (isset($_GET['status'])) {
    if ($_GET['status'] === 'sukses') {
        $pesan = "Biaya operasional berhasil dicatat.";
    } elseif ($_GET['status'] === 'dihapus') {
        $pesan = "Data biaya operasional berhasil dihapus.";
    }
}

$bulan_aman = mysqli_real_escape_string($conn, $bulan_filter);

$q_total = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS total_biaya
    FROM biaya_operasional
    WHERE DATE_FORMAT(tanggal_biaya, '%Y-%m') = '$bulan_aman'
");
$data_total = mysqli_fetch_assoc($q_total);

$q_list = mysqli_query($conn, "
    SELECT * FROM biaya_operasional
    WHERE DATE_FORMAT(tanggal_biaya, '%Y-%m') = '$bulan_aman'
    ORDER BY tanggal_biaya DESC, id DESC
");

function rupiah($angka) {
    return "Rp" . number_format((float) $angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biaya Operasional - BarraCut</title>
    <?php include '../includes/theme.php'; ?>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 pb-2 border-bottom">
        <div>
            <div class="small text-uppercase fw-bold text-warning">Pengeluaran Rutin</div>
            <h2 class="fw-bold mb-0">Biaya Operasional</h2>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <label class="form-label mb-0 small text-muted">Bulan:</label>
            <input type="month" name="bulan" class="form-control form-control-sm" value="<?= htmlspecialchars($bulan_filter) ?>">
            <button type="submit" class="btn btn-sm btn-bc-primary">Filter</button>
        </form>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="bc-stat-card bc-stat-accent">
                <div class="bc-stat-label">Total Biaya Operasional (<?= htmlspecialchars($bulan_filter) ?>)</div>
                <div class="bc-stat-value text-danger"><?= rupiah($data_total['total_biaya']) ?></div>
                <div class="small text-muted mt-1">Mengurangi omzet periode sebelum dihitung bagi hasil</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Tambah Biaya</span>
                    <i class="bi bi-wallet2 text-warning"></i>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tanggal</label>
                            <input type="date" name="tanggal_biaya" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Pengeluaran</label>
                            <input type="text" name="nama_biaya" class="form-control" placeholder="Contoh: Listrik, Air, Bedak, Tisu" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jumlah Biaya (Rp)</label>
                            <input type="number" name="jumlah" class="form-control" min="100" step="100" placeholder="Contoh: 50000" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Keterangan (Opsional)</label>
                            <input type="text" name="keterangan" class="form-control" placeholder="Catatan tambahan">
                        </div>
                        <button type="submit" name="simpan_biaya" class="btn btn-bc-primary w-100">Simpan Biaya</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Riwayat Biaya Operasional (<?= htmlspecialchars($bulan_filter) ?>)</span>
                    <span class="badge bg-light text-dark border"><?= mysqli_num_rows($q_list) ?> item</span>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table bc-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Tanggal</th>
                                <th>Nama Biaya</th>
                                <th>Jumlah</th>
                                <th>Keterangan</th>
                                <th width="12%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_list) === 0): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada data biaya operasional pada bulan ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($q_list)): ?>
                                    <tr>
                                        <td class="tabular-nums"><?= $no++ ?></td>
                                        <td class="tabular-nums"><?= htmlspecialchars($row['tanggal_biaya']) ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_biaya']) ?></td>
                                        <td class="tabular-nums text-danger fw-semibold"><?= rupiah($row['jumlah']) ?></td>
                                        <td><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                                        <td>
                                            <a href="operasional.php?hapus=<?= (int) $row['id'] ?>&bulan=<?= urlencode($bulan_filter) ?>"
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Hapus data biaya ini?')">Hapus</a>
                                        </td>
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