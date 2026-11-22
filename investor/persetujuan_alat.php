<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'investor') {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = '';
$error = '';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_persetujuan'])) {
    $id_pengajuan = (int) $_POST['id_pengajuan'];
    $keputusan    = mysqli_real_escape_string($conn, $_POST['keputusan']);
    $catatan      = mysqli_real_escape_string($conn, trim($_POST['catatan_investor']));

    if (!in_array($keputusan, ['Disetujui', 'Ditolak'], true) || $id_pengajuan <= 0) {
        $error = "Pilihan persetujuan tidak valid.";
    } else {
        $catatan_sql = ($catatan !== '') ? "'$catatan'" : "NULL";
        $sql = "UPDATE pengajuan_alat
                SET status_persetujuan = '$keputusan',
                    catatan_investor = $catatan_sql
                WHERE id = $id_pengajuan";

        if (mysqli_query($conn, $sql)) {
            header("Location: persetujuan_alat.php?status=diperbarui");
            exit;
        } else {
            $error = "Gagal memperbarui status pengajuan: " . mysqli_error($conn);
        }
    }
}

if (isset($_GET['status']) && $_GET['status'] === 'diperbarui') {
    $pesan = "Keputusan persetujuan alat berhasil disimpan.";
}

$filter_status = isset($_GET['filter']) && in_array($_GET['filter'], ['Semua', 'Menunggu', 'Disetujui', 'Ditolak'], true)
    ? $_GET['filter']
    : 'Semua';

$where_sql = "";
if ($filter_status !== 'Semua') {
    $f_aman    = mysqli_real_escape_string($conn, $filter_status);
    $where_sql = "WHERE status_persetujuan = '$f_aman'";
}

$q_pengajuan = mysqli_query($conn, "SELECT * FROM pengajuan_alat $where_sql ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Alat - Investor BarraCut</title>
    <?php include '../includes/theme.php'; ?>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 pb-2 border-bottom">
        <div>
            <div class="small text-uppercase fw-bold text-warning">Keputusan Investasi</div>
            <h2 class="fw-bold mb-0">Persetujuan Penggantian / Penambahan Alat</h2>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <label class="form-label mb-0 small text-muted">Status:</label>
            <select name="filter" class="form-select form-select-sm">
                <?php foreach (['Semua', 'Menunggu', 'Disetujui', 'Ditolak'] as $st): ?>
                    <option value="<?= $st ?>" <?= $filter_status === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-bc-primary">Filter</button>
        </form>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bc-card">
        <div class="bc-card-header">
            <span>Daftar Pengajuan Alat</span>
            <span class="badge bg-light text-dark border"><?= mysqli_num_rows($q_pengajuan) ?> pengajuan</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table bc-table table-hover mb-0">
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th>Tanggal</th>
                        <th>Nama Alat</th>
                        <th>Jenis</th>
                        <th>Estimasi</th>
                        <th>Alasan Pengelola</th>
                        <th>Status Saat Ini</th>
                        <th width="30%">Keputusan Investor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($q_pengajuan) === 0): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Tidak ada data pengajuan alat untuk filter ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($q_pengajuan)): ?>
                            <tr>
                                <td class="tabular-nums"><?= $no++ ?></td>
                                <td class="tabular-nums"><?= htmlspecialchars($row['tanggal_pengajuan']) ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($row['nama_alat']) ?></td>
                                <td><?= htmlspecialchars($row['jenis_pengajuan']) ?></td>
                                <td class="tabular-nums fw-semibold"><?= rupiah($row['estimasi_biaya']) ?></td>
                                <td><?= htmlspecialchars($row['alasan'] ?? '-') ?></td>
                                <td>
                                    <div><?= badgeStatus($row['status_persetujuan']) ?></div>
                                    <?php if (!empty($row['catatan_investor'])): ?>
                                        <div class="small text-muted mt-1">Catatan: <?= htmlspecialchars($row['catatan_investor']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" class="d-flex flex-column gap-2">
                                        <input type="hidden" name="id_pengajuan" value="<?= (int) $row['id'] ?>">
                                        <input type="text" name="catatan_investor" class="form-control form-control-sm"
                                               placeholder="Catatan investor (opsional)"
                                               value="<?= htmlspecialchars($row['catatan_investor'] ?? '') ?>">
                                        <div class="d-flex gap-2">
                                            <button type="submit" name="proses_persetujuan" value="1"
                                                    onclick="this.form.keputusan.value='Disetujui'"
                                                    class="btn btn-sm btn-success flex-fill">Setujui</button>
                                            <button type="submit" name="proses_persetujuan" value="1"
                                                    onclick="this.form.keputusan.value='Ditolak'"
                                                    class="btn btn-sm btn-danger flex-fill">Tolak</button>
                                        </div>
                                        <input type="hidden" name="keputusan" value="">
                                    </form>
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