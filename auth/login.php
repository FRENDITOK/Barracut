<?php
session_start();
require_once '../config/koneksi.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    $user  = mysqli_fetch_assoc($query);

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];

        if ($user['role'] === 'pengelola') {
            header("Location: ../pengelola/dashboard.php");
        } else {
            header("Location: ../investor/dashboard.php");
        }
        exit;
    } else {
        $error = "Username atau password tidak sesuai.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - BarraCut Barbershop</title>
    <?php include '../includes/theme.php'; ?>
    <style>
        .login-wrapper {
            min-height: calc(100vh - 4px);
            display: grid;
            grid-template-columns: 1.1fr 1fr;
        }
        .login-brand-panel {
            background: linear-gradient(155deg, #18181B 0%, #27221E 100%);
            color: #FAF8F5;
            padding: 4rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }
        .login-brand-panel::after {
            content: "";
            position: absolute;
            inset: 1.5rem;
            border: 1px solid rgba(245, 158, 11, 0.2);
            border-radius: 12px;
            pointer-events: none;
        }
        .login-form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem;
        }
        @media (max-width: 991px) {
            .login-wrapper { grid-template-columns: 1fr; }
            .login-brand-panel { display: none; }
        }
    </style>
</head>
<body>
<div class="barber-ribbon"></div>
<div class="login-wrapper">
    <!-- Panel Kiri: Identitas BarraCut -->
    <div class="login-brand-panel">
        <div>
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill border border-warning border-opacity-50 text-warning small mb-4">
                <i class="bi bi-scissors"></i> EST. BARRACUT STUDIO
            </div>
            <h1 class="display-5 fw-bold mb-3">Buku Kas &amp; Bagi Hasil<br><span class="text-warning">BarraCut Barbershop</span></h1>
            <p class="text-light opacity-75" style="max-width: 440px; line-height: 1.7;">
                Pencatatan transaksi harian tunai maupun non-tunai, kontrol biaya operasional, pengajuan perlengkapan, serta transparansi bagi hasil dua mingguan antara pengelola dan investor.
            </p>
        </div>

        <div class="row g-3 pt-4 border-top border-secondary border-opacity-25" style="max-width: 460px;">
            <div class="col-6">
                <div class="small text-warning fw-semibold">Rekap Harian</div>
                <div class="small text-light opacity-75">Tunai, QRIS &amp; Transfer terpisah rapi</div>
            </div>
            <div class="col-6">
                <div class="small text-warning fw-semibold">Skema Bagi Hasil</div>
                <div class="small text-light opacity-75">50:50 atau 60:40 otomatis per 2 minggu</div>
            </div>
        </div>
    </div>

    <!-- Panel Kanan: Form Login -->
    <div class="login-form-panel">
        <div style="width: 100%; max-width: 400px;">
            <div class="mb-4">
                <div class="text-uppercase small fw-bold text-warning mb-1">Portal Internal</div>
                <h2 class="fw-bold mb-1">Selamat Datang Kembali</h2>
                <p class="text-muted small">Silakan masuk sesuai peran pengelola atau investor.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="bc-card p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" id="inpUser" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold">Password</label>
                    <input type="password" id="inpPass" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-bc-primary w-100 py-2">
                    Masuk ke Sistem <i class="bi bi-arrow-right ms-1"></i>
                </button>

                <div class="mt-4 pt-3 border-top text-center">
                    <div class="small text-muted mb-2">Isi cepat akun pengujian:</div>
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="isiAkun('pengelola')">Pengelola</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="isiAkun('investor')">Investor</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
function isiAkun(role) {
    document.getElementById('inpUser').value = role;
    document.getElementById('inpPass').value = '123456';
}
</script>
</body>
</html>