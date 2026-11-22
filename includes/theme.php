<?php
// Tema Visual Khas BarraCut Barbershop (Editorial Classic-Modern)
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
    :root {
        --bc-bg: #F6F3EE;
        --bc-surface: #FFFFFF;
        --bc-ink: #18181B;
        --bc-muted: #6B665F;
        --bc-border: #E5DFD5;
        --bc-brass: #B45309;
        --bc-brass-soft: #FEF3C7;
        --bc-forest: #1E463A;
        --bc-crimson: #991B1B;
    }

    body {
        background-color: var(--bc-bg);
        color: var(--bc-ink);
        font-family: 'Plus Jakarta Sans', sans-serif;
        letter-spacing: -0.01em;
    }

    h1, h2, h3, h4, .font-serif {
        font-family: 'Playfair Display', serif;
        letter-spacing: -0.02em;
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }

    /* Aksen Garis Tipis Ala Barber Pole */
    .barber-ribbon {
        height: 4px;
        background: repeating-linear-gradient(
            -45deg,
            #991B1B,
            #991B1B 12px,
            #F6F3EE 12px,
            #F6F3EE 24px,
            #1E3A5F 24px,
            #1E3A5F 36px,
            #F6F3EE 36px,
            #F6F3EE 48px
        );
    }

    /* Navbar Khas Editorial */
    .bc-navbar {
        background-color: var(--bc-ink);
        border-bottom: 1px solid #27272A;
    }

    .bc-brand {
        font-family: 'Playfair Display', serif;
        font-size: 1.3rem;
        font-weight: 700;
        color: #FAF8F5 !important;
        letter-spacing: 0.02em;
    }

    .bc-brand span {
        color: #F59E0B;
    }

    .bc-navbar .nav-link {
        color: #A1A1AA;
        font-weight: 500;
        font-size: 0.9rem;
        padding: 0.5rem 0.9rem;
        border-radius: 6px;
        transition: all 0.15s ease;
    }

    .bc-navbar .nav-link:hover {
        color: #FFFFFF;
        background-color: rgba(255, 255, 255, 0.06);
    }

    .bc-navbar .nav-link.active {
        color: #18181B;
        background-color: #F59E0B;
        font-weight: 600;
    }

    /* Kartu & Panel */
    .bc-card {
        background: var(--bc-surface);
        border: 1px solid var(--bc-border);
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(24, 24, 27, 0.03);
    }

    .bc-card-header {
        background: transparent;
        border-bottom: 1px solid var(--bc-border);
        padding: 1rem 1.25rem;
        font-weight: 700;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .bc-stat-card {
        background: var(--bc-surface);
        border: 1px solid var(--bc-border);
        border-radius: 12px;
        padding: 1.25rem;
        position: relative;
        overflow: hidden;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .bc-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(24, 24, 27, 0.06);
    }

    .bc-stat-accent {
        border-left: 4px solid var(--bc-brass);
    }

    .bc-stat-label {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-weight: 600;
        color: var(--bc-muted);
    }

    .bc-stat-value {
        font-family: 'Playfair Display', serif;
        font-size: 1.65rem;
        font-weight: 700;
        color: var(--bc-ink);
        margin-top: 0.35rem;
        font-variant-numeric: tabular-nums;
    }

    /* Tombol & Form */
    .btn-bc-primary {
        background-color: var(--bc-ink);
        color: #FAF8F5;
        border: 1px solid var(--bc-ink);
        font-weight: 600;
        border-radius: 8px;
        padding: 0.55rem 1.1rem;
    }

    .btn-bc-primary:hover {
        background-color: #27272A;
        color: #F59E0B;
        border-color: #27272A;
    }

    .btn-bc-brass {
        background-color: var(--bc-brass);
        color: #FFFFFF;
        border: none;
        font-weight: 600;
        border-radius: 8px;
    }

    .btn-bc-brass:hover {
        background-color: #92400E;
        color: #FFFFFF;
    }

    .form-control, .form-select {
        border-color: var(--bc-border);
        border-radius: 8px;
        background-color: #FCFBF9;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--bc-brass);
        box-shadow: 0 0 0 3px rgba(180, 83, 9, 0.14);
        background-color: #FFFFFF;
    }

    /* Tabel */
    .bc-table thead th {
        background-color: #F3EFE8;
        color: var(--bc-muted);
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        border-bottom: 1px solid var(--bc-border);
        padding: 0.8rem 0.9rem;
    }

    .bc-table tbody td {
        padding: 0.85rem 0.9rem;
        border-color: #EFEAE1;
        vertical-align: middle;
        font-size: 0.92rem;
    }

    /* Badge Custom */
    .badge-tunai {
        background-color: #DCFCE7;
        color: #166534;
        font-weight: 600;
    }

    .badge-qris {
        background-color: #FEF3C7;
        color: #92400E;
        font-weight: 600;
    }

    .badge-transfer {
        background-color: #E0E7FF;
        color: #1E40AF;
        font-weight: 600;
    }
</style>