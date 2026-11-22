<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengelola') {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_alat'])) {
    $tgl_pengajuan = mysqli_real_escape_string($conn, $_POST['tanggal_pengajuan']);
    $nama_alat       = mysqli_real_escape_string($conn, trim($_POST['nama_alat']));
    $jenis_pengajuan = mysqli_real_escape_string($conn, $_POST['jenis_pengajuan']);
    $estimasi_biaya  = (float) $_POST['estimasi_biaya'];
    $alasan          = mysqli_real_escape_string($conn, trim($_POST['alasan']));

    $jenis_valid = ['Penambahan', 'Penggantian'];
    if ($nama_alat === '' || $estimasi_biaya <= 0 || !in_array($jenis_pengajuan, $jenis_valid, true)) {
        $error = "Nama alat wajib diisi, jenis pengajuan valid, dan estimasi biaya lebih dari 0.";
    } else {
        $alasan_sql = ($alasan !== '') ? "'$alasan'" : "NULL";
        $sql = "INSERT INTO pengajuan_alat (
                    tanggal_pengajuan, nama_alat, jenis_pengajuan, estimasi_biaya, alasan, status_persetujuan
                ) VALUES (
                    '$tgl_pengajuan', '$nama_alat', '$jenis_pengajuan', '$estimasi_biaya', $alasan_sql, 'Menunggu'
                )";
        if (mysqli_query($conn, $sql)) {
            header("Location: pengajuan_alat.php?status=sukses");
            exit;
        } else {
            $error = "Gagal mengirim pengajuan alat: " . mysqli_error($conn);
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    $cek      = mysqli_query($conn, "SELECT status_persetujuan FROM pengajuan_alat WHERE id = $id_hapus");
    $data_cek = mysqli_fetch_assoc($cek);
    if ($data_cek && $data_cek['status_persetujuan'] === 'Menunggu') {
        mysqli_query($conn, "DELETE FROM pengajuan_alat WHERE id = $id_hapus");
        header("Location: pengajuan_alat.php?status=dihapus");
        exit;
    } else {
        $error = "Pengajuan yang sudah diproses investor tidak dapat dihapus.";
    }
}

if (isset($_GET['status'])) {
    if ($_GET['status'] === 'sukses') {
        $pesan = "Pengajuan alat berhasil dikirim ke investor.";
    } elseif ($_GET['status'] === 'dihapus') {
        $pesan = "Pengajuan alat berhasil dibatalkan/dihapus.";
    }
}

$q_list = mysqli_query($conn, "SELECT * FROM pengajuan_alat ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Alat - BarraCut</title>
    <?php include '../includes/theme.php'; ?>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="mb-4 pb-2 border-bottom">
        <div class="small text-uppercase fw-bold text-warning">Perlengkapan Barbershop</div>
        <h2 class="fw-bold mb-0">Pengajuan Penggantian / Penambahan Alat</h2>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Form Pengajuan Alat</span>
                    <i class="bi bi-tools text-warning"></i>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tanggal Pengajuan</label>
                            <input type="date" name="tanggal_pengajuan" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Alat</label>
                            <input type="text" name="nama_alat" class="form-control" placeholder="Contoh: Clipper Cordless / Razor" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jenis Pengajuan</label>
                            <select name="jenis_pengajuan" class="form-select" required>
                                <option value="Penggantian">Penggantian Alat</option>
                                <option value="Penambahan">Penambahan Alat</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Estimasi Biaya (Rp)</label>
                            <input type="number" name="estimasi_biaya" class="form-control" min="100" step="100" placeholder="Contoh: 250000" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alasan Pengajuan</label>
                            <textarea name="alasan" rows="3" class="form-control" placeholder="Contoh: Mata pisau tumpul / antrean ramai"></textarea>
                        </div>
                        <button type="submit" name="ajukan_alat" class="btn btn-bc-primary w-100">Kirim ke Investor</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Riwayat Pengajuan Alat</span>
                    <span class="badge bg-light text-dark border"><?= mysqli_num_rows($q_list) ?> data</span>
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
                                <th>Status</th>
                                <th>Catatan Investor</th>
                                <th width="10%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_list) === 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Belum ada pengajuan alat.</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($q_list)): ?>
                                    <tr>
                                        <td class="tabular-nums"><?= $no++ ?></td>
                                        <td class="tabular-nums"><?= htmlspecialchars($row['tanggal_pengajuan']) ?></td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($row['nama_alat']) ?></div>
                                            <?php if (!empty($row['alasan'])): ?>
                                                <div class="small text-muted"><?= htmlspecialchars($row['alasan']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($row['jenis_pengajuan']) ?></td>
                                        <td class="tabular-nums fw-semibold"><?= rupiah($row['estimasi_biaya']) ?></td>
                                        <td><?= badgeStatus($row['status_persetujuan']) ?></td>
                                        <td><?= htmlspecialchars($row['catatan_investor'] ?? '-') ?></td>
                                        <td>
                                            <?php if ($row['status_persetujuan'] === 'Menunggu'): ?>
                                                <a href="pengajuan_alat.php?hapus=<?= (int) $row['id'] ?>"
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Batalkan pengajuan alat ini?')">Hapus</a>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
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