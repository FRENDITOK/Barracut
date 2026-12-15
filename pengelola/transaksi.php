<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pengelola') {
    header("Location: ../auth/login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

// Tanggal real-time server saat ini (tidak dapat diubah pengguna)
$tanggal_realtime = date('Y-m-d');
// '2' pada format 'N' (ISO-8601) berarti hari Selasa
$is_hari_selasa   = (date('N') === '2');

$daftar_layanan = [
    'Reguler & Mahasiswa'               => 35000,
    'Pelajar'                           => 30000,
    'Anak'                              => 25000,
    'Shaving'                           => 15000,
    'Cuci Rambut'                       => 15000,
    'Full Service (Cuci,Haircut,Massage)' => 45000,
];

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_transaksi'])) {
    if (date('N') === '2') {
        $error = "Input transaksi tidak dapat dilakukan pada hari Selasa.";
    } else {
        $tgl_real   = date('Y-m-d');
        $tgl        = mysqli_real_escape_string($conn, $tgl_real);
        $layanan    = trim($_POST['nama_layanan'] ?? '');
        $metode     = trim($_POST['metode_pembayaran'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');

        $metode_valid = ['Tunai', 'QRIS', 'Transfer'];

        if (!array_key_exists($layanan, $daftar_layanan)) {
            $error = "Pilihan layanan tidak valid.";
        } elseif (!in_array($metode, $metode_valid, true)) {
            $error = "Metode pembayaran tidak valid.";
        } else {
            $harga       = (int) $daftar_layanan[$layanan];
            $layanan_sql = mysqli_real_escape_string($conn, $layanan);
            $metode_sql  = mysqli_real_escape_string($conn, $metode);
            $ket_sql     = ($keterangan !== '') ? "'" . mysqli_real_escape_string($conn, $keterangan) . "'" : "NULL";

            $sql = "INSERT INTO transaksi (tanggal_transaksi, nama_layanan, harga, metode_pembayaran, keterangan)
                    VALUES ('$tgl', '$layanan_sql', $harga, '$metode_sql', $ket_sql)";

            if (mysqli_query($conn, $sql)) {
                header("Location: transaksi.php?status=sukses");
                exit;
            } else {
                $error = "Gagal menyimpan transaksi: " . mysqli_error($conn);
            }
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM transaksi WHERE id = $id_hapus");
    header("Location: transaksi.php?status=dihapus");
    exit;
}

if (isset($_GET['status'])) {
    if ($_GET['status'] === 'sukses') {
        $pesan = "Transaksi berhasil dicatat.";
    } elseif ($_GET['status'] === 'dihapus') {
        $pesan = "Data transaksi berhasil dihapus.";
    }
}

$tgl_aman = mysqli_real_escape_string($conn, $tanggal_realtime);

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
    <div class="bc-page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="small text-uppercase fw-bold text-warning mb-1">Kas Harian</div>
            <h2 class="fw-bold mb-0">Transaksi &amp; Rekap Harian</h2>
        </div>
        <div class="px-3 py-2 rounded-3 border bg-white small">
            <i class="bi bi-calendar-check me-1 text-warning"></i>
            Tanggal Hari Ini: <strong class="tabular-nums"><?= htmlspecialchars($tanggal_realtime) ?></strong>
            <?php if ($is_hari_selasa): ?>
                <span class="badge bg-danger ms-2">Selasa (Input Ditutup)</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($is_hari_selasa && $error === ''): ?>
        <div class="alert alert-warning mb-4">
            <i class="bi bi-info-circle me-2"></i>Hari ini adalah hari Selasa. Pencatatan transaksi baru dinonaktifkan.
        </div>
    <?php endif; ?>

    <?php if ($pesan): ?>
        <div class="alert alert-success mb-4"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger mb-4"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="bc-stat-card bc-stat-accent h-100">
                <div class="bc-stat-label">Total Omzet (<?= htmlspecialchars($tanggal_realtime) ?>)</div>
                <div class="bc-stat-value tabular-nums"><?= rupiah($rekap['total_omzet']) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Rekap Tunai</div>
                <div class="bc-stat-value text-success tabular-nums"><?= rupiah($rekap['total_tunai']) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bc-stat-card h-100">
                <div class="bc-stat-label">Rekap Non-Tunai (QRIS + Transfer)</div>
                <div class="bc-stat-value text-primary tabular-nums"><?= rupiah($rekap['total_non_tunai']) ?></div>
                <div class="small text-muted mt-2 tabular-nums">
                    QRIS: <?= rupiah($rekap['total_qris']) ?> &bull; Transfer: <?= rupiah($rekap['total_transfer']) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-lg-4">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Catat Transaksi</span>
                    <i class="bi bi-pencil-square text-warning"></i>
                </div>
                <div class="bc-card-body-lg">
                    <?php if ($is_hari_selasa): ?>
                        <div class="p-4 rounded-3 border bg-light text-center">
                            <i class="bi bi-lock-fill fs-3 text-danger d-block mb-2"></i>
                            <div class="fw-semibold mb-1">Input Transaksi Ditutup</div>
                            <div class="small text-muted">
                                Pencatatan transaksi tidak tersedia pada hari Selasa.
                            </div>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Tanggal (Otomatis Real-Time)</label>
                                <input type="date"
                                       class="form-control bg-light"
                                       value="<?= htmlspecialchars($tanggal_realtime) ?>"
                                       readonly
                                       disabled>
                                <div class="form-text small">Tanggal otomatis mengikuti hari ini dan tidak dapat diubah.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Pilih Layanan</label>
                                <select name="nama_layanan" id="pilihLayanan" class="form-select" required>
                                    <option value="" data-harga="0">-- Pilih Layanan --</option>
                                    <?php foreach ($daftar_layanan as $nama_srv => $tarif_srv): ?>
                                        <option value="<?= htmlspecialchars($nama_srv) ?>" data-harga="<?= (int) $tarif_srv ?>">
                                            <?= htmlspecialchars($nama_srv) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Harga Otomatis (Rp)</label>
                                <input type="text"
                                       id="tampilHarga"
                                       class="form-control bg-light fw-bold tabular-nums"
                                       value="Rp0"
                                       readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Metode Pembayaran</label>
                                <select name="metode_pembayaran" class="form-select" required>
                                    <option value="Tunai">Tunai</option>
                                    <option value="QRIS">QRIS</option>
                                    <option value="Transfer">Transfer</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Catatan (Opsional)</label>
                                <input type="text" name="keterangan" class="form-control" placeholder="Misal: Kapster merangkap pengelola">
                            </div>

                            <button type="submit" name="simpan_transaksi" class="btn btn-bc-primary w-100">Simpan Transaksi</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="bc-card">
                <div class="bc-card-header">
                    <span>Daftar Transaksi Hari Ini (<?= htmlspecialchars($tanggal_realtime) ?>)</span>
                    <span class="badge bg-light text-dark border px-3 py-2"><?= mysqli_num_rows($q_list) ?> data</span>
                </div>
                <div class="table-responsive">
                    <table class="table bc-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Layanan</th>
                                <th>Metode</th>
                                <th>Harga</th>
                                <th>Catatan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_list) === 0): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">Belum ada transaksi pada tanggal ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($q_list)): ?>
                                    <tr>
                                        <td class="tabular-nums text-muted"><?= $no++ ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_layanan']) ?></td>
                                        <td><?= badgeMetode($row['metode_pembayaran']) ?></td>
                                        <td class="tabular-nums fw-semibold"><?= rupiah($row['harga']) ?></td>
                                        <td class="text-muted"><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                                        <td class="text-end">
                                            <a href="transaksi.php?hapus=<?= (int) $row['id'] ?>"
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectLayanan = document.getElementById('pilihLayanan');
    const tampilHarga   = document.getElementById('tampilHarga');

    if (selectLayanan && tampilHarga) {
        function updateHarga() {
            const selectedOption = selectLayanan.options[selectLayanan.selectedIndex];
            const harga = Number(selectedOption?.getAttribute('data-harga') || 0);
            tampilHarga.value = 'Rp' + harga.toLocaleString('id-ID');
        }

        selectLayanan.addEventListener('change', updateHarga);
        updateHarga();
    }
});
</script>
</body>
</html>