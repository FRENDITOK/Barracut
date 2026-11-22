<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengelola') {
    header("Location: ../auth/login.php");
    exit;
}

$tanggal_rekap = isset($_GET['tanggal']) && $_GET['tanggal'] !== ''
    ? $_GET['tanggal']
    : date('Y-m-d');

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_transaksi'])) {
    $tgl        = mysqli_real_escape_string($conn, $_POST['tanggal_transaksi']);
    $layanan    = mysqli_real_escape_string($conn, trim($_POST['nama_layanan']));
    $harga      = (float) $_POST['harga'];
    $metode     = mysqli_real_escape_string($conn, $_POST['metode_pembayaran']);
    $keterangan = mysqli_real_escape_string($conn, trim($_POST['keterangan']));

    $metode_valid = ['Tunai', 'QRIS', 'Transfer'];
    if ($layanan === '' || $harga <= 0 || !in_array($metode, $metode_valid, true)) {
        $error = "Pastikan nama layanan diisi, harga lebih dari 0, dan metode pembayaran valid.";
    } else {
        $ket_sql = ($keterangan !== '') ? "'$keterangan'" : "NULL";
        $sql = "INSERT INTO transaksi (tanggal_transaksi, nama_layanan, harga, metode_pembayaran, keterangan)
                VALUES ('$tgl', '$layanan', '$harga', '$metode', $ket_sql)";
        if (mysqli_query($conn, $sql)) {
            header("Location: transaksi.php?tanggal=" . urlencode($tgl) . "&status=sukses");
            exit;
        } else {
            $error = "Gagal menyimpan transaksi: " . mysqli_error($conn);
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus    = (int) $_GET['hapus'];
    $tgl_kembali = isset($_GET['tanggal']) && $_GET['tanggal'] !== '' ? $_GET['tanggal'] : date('Y-m-d');
    mysqli_query($conn, "DELETE FROM transaksi WHERE id = $id_hapus");
    header("Location: transaksi.php?tanggal=" . urlencode($tgl_kembali) . "&status=dihapus");
    exit;
}

if (isset($_GET['status'])) {
    if ($_GET['status'] === 'sukses') {
        $pesan = "Transaksi berhasil dicatat.";
    } elseif ($_GET['status'] === 'dihapus') {
        $pesan = "Data transaksi berhasil dihapus.";
    }
}

$tgl_aman = mysqli_real_escape_string($conn, $tanggal_rekap);

$q_rekap = mysqli_query($conn, "
    SELECT
        COALESCE(SUM(harga), 0) AS total_omzet,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN harga ELSE 0 END), 0) AS total_tunai,
        COALESCE(SUM(CASE WHEN metode_pembayaran IN ('QRIS', 'Transfer') THEN harga ELSE 0 END), 0) AS total_non_tunai,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'QRIS' THEN harga ELSE 0 END), 0) AS total_qris,
        COALESCE(SUM(CASE WHEN metode_pembayaran = 'Transfer' THEN harga ELSE 0 END), 0) AS total_transfer
    FROM transaksi
    WHERE tanggal_transaksi = '$tgl_aman'
");
$rekap = mysqli_fetch_assoc($q_rekap);

$q_list = mysqli_query($conn, "
    SELECT * FROM transaksi
    WHERE tanggal_transaksi = '$tgl_aman'
    ORDER BY id DESC
");

function rupiah($angka) {
    return "Rp" . number_format((float) $angka, 0, ',', '.');
}

function badgeMetode($metode) {
    if ($metode === 'Tunai') {
        return '<span class="badge badge-tunai">Tunai</span>';
    } elseif ($metode === 'QRIS') {
        return '<span class="badge badge-qris">QRIS</span>';
    }
    return '<span class="badge badge-transfer">Transfer</span>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi &amp; Rekap Harian - BarraCut</title>
    <?php include '../includes/theme.php'; ?>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 pb-2 border-bottom">
        <div>
            <div class="small text-uppercase fw-bold text-warning">Kas Harian</div>
            <h2 class="fw-bold mb-0">Transaksi &amp; Rekap Harian</h2>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <label class="form-label mb-0 small text-muted">Tanggal:</label>
            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= htmlspecialchars($tanggal_rekap) ?>">
            <button type="submit" class="btn btn-sm btn-bc-primary">Tampilkan</button>
        </form>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Ringkasan Rekap Harian -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="bc-stat-card bc-stat-accent">
                <div class="bc-stat-label">Total Omzet (<?= htmlspecialchars($tanggal_rekap) ?>)</div>
                <div class="bc-stat-value"><?= rupiah($rekap['total_omzet']) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card">
                <div class="bc-stat-label">Rekap Tunai</div>
                <div class="bc-stat-value text-success"><?= rupiah($rekap['total_tunai']) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card">
                <div class="bc-stat-label">Rekap Non-Tunai (QRIS + Transfer)</div>
                <div class="bc-stat-value text-primary"><?= rupiah($rekap['total_non_tunai']) ?></div>
                <div class="small text-muted mt-1 tabular-nums">
                    QRIS: <?= rupiah($rekap['total_qris']) ?> &bull; Transfer: <?= rupiah($rekap['total_transfer']) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Form Input Transaksi -->
        <div class="col-md-4">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Catat Transaksi</span>
                    <i class="bi bi-pencil-square text-warning"></i>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tanggal</label>
                            <input type="date" name="tanggal_transaksi" class="form-control" value="<?= htmlspecialchars($tanggal_rekap) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Layanan / Keterangan Item</label>
                            <input type="text" name="nama_layanan" class="form-control" placeholder="Contoh: Potong Rambut Dewasa" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Harga (Rp)</label>
                            <input type="number" name="harga" class="form-control" min="100" step="100" placeholder="Contoh: 35000" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Metode Pembayaran</label>
                            <select name="metode_pembayaran" class="form-select" required>
                                <option value="Tunai">Tunai</option>
                                <option value="QRIS">QRIS</option>
                                <option value="Transfer">Transfer</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Catatan (Opsional)</label>
                            <input type="text" name="keterangan" class="form-control" placeholder="Misal: Kapster merangkap pengelola">
                        </div>
                        <button type="submit" name="simpan_transaksi" class="btn btn-bc-primary w-100">Simpan Transaksi</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabel Daftar Transaksi Harian -->
        <div class="col-md-8">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Daftar Transaksi (<?= htmlspecialchars($tanggal_rekap) ?>)</span>
                    <span class="badge bg-light text-dark border"><?= mysqli_num_rows($q_list) ?> data</span>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table bc-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Layanan</th>
                                <th>Metode</th>
                                <th>Harga</th>
                                <th>Catatan</th>
                                <th width="12%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_list) === 0): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada transaksi pada tanggal ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($q_list)): ?>
                                    <tr>
                                        <td class="tabular-nums"><?= $no++ ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_layanan']) ?></td>
                                        <td><?= badgeMetode($row['metode_pembayaran']) ?></td>
                                        <td class="tabular-nums fw-semibold"><?= rupiah($row['harga']) ?></td>
                                        <td><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                                        <td>
                                            <a href="transaksi.php?hapus=<?= (int) $row['id'] ?>&tanggal=<?= urlencode($tanggal_rekap) ?>"
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Hapus transaksi ini?')">Hapus</a>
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