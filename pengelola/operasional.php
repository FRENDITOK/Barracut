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

$daftar_pengeluaran = [
    'Listrik',
    'Air',
    'Bedak & Tisu',
    'Perlengkapan Cukur',
    'Kebersihan & Sampah',
    'Lain-lain',
];

$pesan = '';
$error = '';

$upload_dir_fs  = __DIR__ . '/../uploads/operasional/';
$upload_dir_web = '../uploads/operasional/';

function uploadBuktiOperasional($file_input, $target_dir_fs, &$err_msg) {
    if (!isset($file_input) || ($file_input['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file_input['error'] !== UPLOAD_ERR_OK) {
        $err_msg = "Gagal mengunggah file bukti pengeluaran (kode error: " . (int) $file_input['error'] . ").";
        return false;
    }

    $max_size = 2 * 1024 * 1024; // Maksimal 2 MB
    if (($file_input['size'] ?? 0) > $max_size) {
        $err_msg = "Ukuran file bukti maksimal 2 MB.";
        return false;
    }

    $ext = strtolower(pathinfo($file_input['name'] ?? '', PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    if (!in_array($ext, $allowed_ext, true)) {
        $err_msg = "Format bukti harus JPG, JPEG, PNG, WEBP, atau PDF.";
        return false;
    }

    if (!is_dir($target_dir_fs) && !mkdir($target_dir_fs, 0775, true)) {
        $err_msg = "Folder penyimpanan bukti tidak dapat dibuat.";
        return false;
    }

    $nama_unik = 'bukti_ops_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $tujuan_fs = $target_dir_fs . $nama_unik;

    if (!move_uploaded_file($file_input['tmp_name'], $tujuan_fs)) {
        $err_msg = "Gagal memindahkan file bukti ke folder upload.";
        return false;
    }

    return $nama_unik;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_biaya'])) {
    $tgl             = mysqli_real_escape_string($conn, $_POST['tanggal_biaya'] ?? date('Y-m-d'));
    $kategori_biaya  = trim($_POST['kategori_biaya'] ?? '');
    $nama_lain_input = trim($_POST['nama_biaya_lain'] ?? '');
    $jumlah          = (float) ($_POST['jumlah'] ?? 0);
    $keterangan      = trim($_POST['keterangan'] ?? '');

    if (!in_array($kategori_biaya, $daftar_pengeluaran, true)) {
        $error = "Pilih jenis pengeluaran yang valid.";
    } elseif ($kategori_biaya === 'Lain-lain' && $nama_lain_input === '') {
        $error = "Jika memilih Lain-lain, silakan isi nama pengeluarannya.";
    } elseif ($jumlah <= 0) {
        $error = "Jumlah biaya harus lebih dari 0.";
    } else {
        $nama_biaya_final = ($kategori_biaya === 'Lain-lain') ? $nama_lain_input : $kategori_biaya;
        $nama_biaya_sql   = mysqli_real_escape_string($conn, $nama_biaya_final);

        $ket_gabungan = $keterangan;
        if ($kategori_biaya === 'Lain-lain' && $keterangan === '') {
            $ket_gabungan = 'Lain-lain: ' . $nama_lain_input;
        }
        $ket_sql = ($ket_gabungan !== '') ? "'" . mysqli_real_escape_string($conn, $ket_gabungan) . "'" : "NULL";

        $upload_err  = '';
        $nama_bukti  = uploadBuktiOperasional($_FILES['bukti_pengeluaran'] ?? null, $upload_dir_fs, $upload_err);

        if ($nama_bukti === false) {
            $error = $upload_err;
        } else {
            $bukti_sql = ($nama_bukti !== null) ? "'" . mysqli_real_escape_string($conn, $nama_bukti) . "'" : "NULL";
            $sql = "INSERT INTO biaya_operasional (tanggal_biaya, nama_biaya, jumlah, keterangan, bukti_pengeluaran)
                    VALUES ('$tgl', '$nama_biaya_sql', '$jumlah', $ket_sql, $bukti_sql)";

            if (mysqli_query($conn, $sql)) {
                $bulan_baru = substr($tgl, 0, 7);
                header("Location: operasional.php?bulan=" . urlencode($bulan_baru) . "&status=sukses");
                exit;
            } else {
                if ($nama_bukti !== null && file_exists($upload_dir_fs . $nama_bukti)) {
                    @unlink($upload_dir_fs . $nama_bukti);
                }
                $error = "Gagal menyimpan biaya operasional: " . mysqli_error($conn);
            }
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus      = (int) $_GET['hapus'];
    $bulan_kembali = isset($_GET['bulan']) && preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'])
        ? $_GET['bulan']
        : date('Y-m');

    $q_cek = mysqli_query($conn, "SELECT bukti_pengeluaran FROM biaya_operasional WHERE id = $id_hapus");
    if ($q_cek && $row_cek = mysqli_fetch_assoc($q_cek)) {
        $file_lama = $row_cek['bukti_pengeluaran'] ?? '';
        if ($file_lama !== '' && file_exists($upload_dir_fs . $file_lama)) {
            @unlink($upload_dir_fs . $file_lama);
        }
    }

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
    <div class="bc-page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="small text-uppercase fw-bold text-warning mb-1">Pengeluaran Rutin</div>
            <h2 class="fw-bold mb-0">Biaya Operasional</h2>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2">
            <label class="form-label mb-0 small text-muted">Bulan:</label>
            <input type="month" name="bulan" class="form-control" value="<?= htmlspecialchars($bulan_filter) ?>">
            <button type="submit" class="btn btn-bc-primary">Filter</button>
        </form>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-success mb-4"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger mb-4"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="bc-stat-card bc-stat-accent h-100">
                <div class="bc-stat-label">Total Biaya Operasional (<?= htmlspecialchars($bulan_filter) ?>)</div>
                <div class="bc-stat-value text-danger tabular-nums"><?= rupiah($data_total['total_biaya']) ?></div>
                <div class="small text-muted mt-2">Mengurangi omzet periode sebelum dihitung bagi hasil</div>
            </div>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-lg-4">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Tambah Biaya</span>
                    <i class="bi bi-wallet2 text-warning"></i>
                </div>
                <div class="bc-card-body-lg">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="tanggal_biaya" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Jenis Pengeluaran</label>
                            <select name="kategori_biaya" id="kategoriBiaya" class="form-select" required>
                                <option value="">-- Pilih Pengeluaran --</option>
                                <?php foreach ($daftar_pengeluaran as $item_biaya): ?>
                                    <option value="<?= htmlspecialchars($item_biaya) ?>">
                                        <?= htmlspecialchars($item_biaya) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3 d-none" id="wrapBiayaLain">
                            <label class="form-label">Nama Pengeluaran (Lain-lain)</label>
                            <input type="text" name="nama_biaya_lain" id="namaBiayaLain" class="form-control" placeholder="Contoh: Perbaikan Kursi / WiFi">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Jumlah Biaya (Rp)</label>
                            <input type="number" name="jumlah" class="form-control" min="100" step="100" placeholder="Contoh: 50000" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Bukti Pengeluaran (Opsional)</label>
                            <input type="file" name="bukti_pengeluaran" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            <div class="form-text small">Format: JPG, PNG, WEBP, atau PDF (maks. 2 MB).</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Keterangan (Opsional)</label>
                            <input type="text" name="keterangan" class="form-control" placeholder="Catatan tambahan">
                        </div>

                        <button type="submit" name="simpan_biaya" class="btn btn-bc-primary w-100">Simpan Biaya</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Riwayat Biaya Operasional (<?= htmlspecialchars($bulan_filter) ?>)</span>
                    <span class="badge bg-light text-dark border px-3 py-2"><?= mysqli_num_rows($q_list) ?> item</span>
                </div>
                <div class="table-responsive">
                    <table class="table bc-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tanggal</th>
                                <th>Nama Biaya</th>
                                <th>Jumlah</th>
                                <th>Bukti</th>
                                <th>Keterangan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_list) === 0): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">Belum ada data biaya operasional pada bulan ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($q_list)): ?>
                                    <?php $bukti_nama = trim($row['bukti_pengeluaran'] ?? ''); ?>
                                    <tr>
                                        <td class="tabular-nums text-muted"><?= $no++ ?></td>
                                        <td class="tabular-nums text-nowrap"><?= htmlspecialchars($row['tanggal_biaya']) ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_biaya']) ?></td>
                                        <td class="tabular-nums text-danger fw-semibold"><?= rupiah($row['jumlah']) ?></td>
                                        <td>
                                            <?php if ($bukti_nama !== '' && file_exists($upload_dir_fs . $bukti_nama)): ?>
                                                <a href="<?= htmlspecialchars($upload_dir_web . rawurlencode($bukti_nama)) ?>"
                                                   target="_blank"
                                                   class="btn btn-sm btn-outline-dark">
                                                    <i class="bi bi-file-earmark-check me-1"></i>Lihat Bukti
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted"><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                                        <td class="text-end">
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectKategori = document.getElementById('kategoriBiaya');
    const wrapLain       = document.getElementById('wrapBiayaLain');
    const inputLain      = document.getElementById('namaBiayaLain');

    function toggleLainLain() {
        const isLain = selectKategori.value === 'Lain-lain';
        wrapLain.classList.toggle('d-none', !isLain);
        inputLain.required = isLain;
        if (!isLain) {
            inputLain.value = '';
        }
    }

    selectKategori.addEventListener('change', toggleLainLain);
    toggleLainLain();
});
</script>
</body>
</html>