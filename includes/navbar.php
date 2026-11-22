<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$role_aktif    = $_SESSION['role'] ?? '';
?>
<div class="barber-ribbon"></div>
<nav class="navbar navbar-expand-lg bc-navbar mb-4 py-2.5">
    <div class="container">
        <a class="navbar-brand bc-brand d-flex align-items-center gap-2" href="dashboard.php">
            <i class="bi bi-scissors text-warning"></i>
            <span>BARRA<span>CUT</span></span>
            <span class="badge bg-secondary bg-opacity-25 text-light fw-normal" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 0.7rem;">
                <?= strtoupper(htmlspecialchars($role_aktif)) ?>
            </span>
        </a>

        <div class="navbar-nav me-auto ms-lg-3 gap-1">
            <?php if ($role_aktif === 'pengelola'): ?>
                <a class="nav-link <?= $halaman_aktif === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                    <i class="bi bi-grid-1x2 me-1"></i> Ringkasan
                </a>
                <a class="nav-link <?= $halaman_aktif === 'transaksi.php' ? 'active' : '' ?>" href="transaksi.php">
                    <i class="bi bi-receipt me-1"></i> Transaksi
                </a>
                <a class="nav-link <?= $halaman_aktif === 'operasional.php' ? 'active' : '' ?>" href="operasional.php">
                    <i class="bi bi-wallet2 me-1"></i> Operasional
                </a>
                <a class="nav-link <?= $halaman_aktif === 'pengajuan_alat.php' ? 'active' : '' ?>" href="pengajuan_alat.php">
                    <i class="bi bi-tools me-1"></i> Pengajuan Alat
                </a>
                <a class="nav-link <?= $halaman_aktif === 'bagi_hasil.php' ? 'active' : '' ?>" href="bagi_hasil.php">
                    <i class="bi bi-pie-chart me-1"></i> Bagi Hasil
                </a>
            <?php elseif ($role_aktif === 'investor'): ?>
                <a class="nav-link <?= $halaman_aktif === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                    <i class="bi bi-graph-up-arrow me-1"></i> Laporan & Bagi Hasil
                </a>
                <a class="nav-link <?= $halaman_aktif === 'persetujuan_alat.php' ? 'active' : '' ?>" href="persetujuan_alat.php">
                    <i class="bi bi-check2-square me-1"></i> Persetujuan Alat
                </a>
            <?php endif; ?>
        </div>

        <div class="d-flex align-items-center gap-3">
            <span class="text-light small d-none d-md-inline opacity-75">
                <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['nama'] ?? '') ?>
            </span>
            <a href="../auth/logout.php" class="btn btn-sm btn-outline-warning px-3">Keluar</a>
        </div>
    </div>
</nav>