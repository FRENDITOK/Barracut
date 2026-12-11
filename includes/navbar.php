<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';
?>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top py-2" style="border-color: #E7E2D8 !important;">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="<?= $role === 'investor' ? '../investor/dashboard.php' : '../pengelola/dashboard.php' ?>">
            <i class="bi bi-scissors text-warning"></i>
            <span>BARRACUT</span>
            <span class="badge bg-dark text-warning fw-semibold" style="font-size: 0.7rem;">
                <?= strtoupper(htmlspecialchars($role ?: 'APP')) ?>
            </span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#bcNavbar" aria-controls="bcNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="bcNavbar">
            <ul class="navbar-nav mx-auto gap-1 gap-lg-2 my-2 my-lg-0">
                <?php if ($role === 'pengelola'): ?>
                    <li class="nav-item">
                        <a class="nav-link px-3 py-2 rounded-3 fw-medium <?= $current_page === 'dashboard.php' ? 'bg-warning text-dark fw-semibold' : 'text-dark' ?>" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i> Ringkasan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 py-2 rounded-3 fw-medium <?= $current_page === 'transaksi.php' ? 'bg-warning text-dark fw-semibold' : 'text-dark' ?>" href="transaksi.php">
                            <i class="bi bi-receipt me-1"></i> Transaksi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 py-2 rounded-3 fw-medium <?= $current_page === 'operasional.php' ? 'bg-warning text-dark fw-semibold' : 'text-dark' ?>" href="operasional.php">
                            <i class="bi bi-wallet2 me-1"></i> Operasional
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 py-2 rounded-3 fw-medium <?= $current_page === 'bagi_hasil.php' ? 'bg-warning text-dark fw-semibold' : 'text-dark' ?>" href="bagi_hasil.php">
                            <i class="bi bi-pie-chart me-1"></i> Bagi Hasil
                        </a>
                    </li>
                <?php elseif ($role === 'investor'): ?>
                    <li class="nav-item">
                        <a class="nav-link px-3 py-2 rounded-3 fw-medium <?= $current_page === 'dashboard.php' ? 'bg-warning text-dark fw-semibold' : 'text-dark' ?>" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i> Ringkasan
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-3 pt-2 pt-lg-0 border-top border-lg-0">
                <span class="small text-muted d-none d-md-inline">
                    <i class="bi bi-person-circle me-1"></i>
                    <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? ucfirst($role)) ?>
                </span>
                <a href="../auth/logout.php" class="btn btn-sm btn-outline-dark rounded-3 px-3">
                    Keluar
                </a>
            </div>
        </div>
    </div>
</nav>