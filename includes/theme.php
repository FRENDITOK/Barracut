<?php
// Gaya utama BarraCut (Bootstrap 5 + Bootstrap Icons + warna asli hangat & aksen gelap/emas)
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>

<style>
:root {
    --bc-bg: #F7F5F0;
    --bc-surface: #FFFFFF;
    --bc-surface-soft: #FCFBF9;
    --bc-dark: #18181B;
    --bc-dark-hover: #27272A;
    --bc-accent: #D97706;
    --bc-border: #E7E2D8;
    --bc-text: #18181B;
    --bc-muted: #6B655E;
}

body {
    background-color: var(--bc-bg);
    color: var(--bc-text);
    line-height: 1.6;
}

.bc-page-head {
    padding-top: 1.5rem;
    padding-bottom: 1.25rem;
    margin-bottom: 1.75rem;
    border-bottom: 1px solid var(--bc-border);
}

.bc-card {
    background: var(--bc-surface);
    border: 1px solid var(--bc-border);
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(24, 24, 27, 0.04);
    overflow: hidden;
}

.bc-card-header {
    padding: 1rem 1.35rem;
    background-color: var(--bc-surface-soft);
    border-bottom: 1px solid var(--bc-border);
    font-weight: 600;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
}

.bc-card-body-lg {
    padding: 1.4rem;
}

.bc-stat-card {
    background: var(--bc-surface);
    border: 1px solid var(--bc-border);
    border-left: 4px solid var(--bc-border);
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
    box-shadow: 0 2px 10px rgba(24, 24, 27, 0.04);
}

.bc-stat-card.bc-stat-accent {
    border-left: 4px solid var(--bc-accent);
}

.bc-stat-label {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--bc-muted);
    margin-bottom: 0.45rem;
}

.bc-stat-value {
    font-size: 1.6rem;
    font-weight: 700;
    line-height: 1.25;
}

.form-label {
    font-weight: 600;
    font-size: 0.875rem;
    color: #27272A;
    margin-bottom: 0.45rem;
}

.form-control,
.form-select {
    padding: 0.62rem 0.85rem;
    border-radius: 10px;
    border-color: #DCD6CA;
    background-color: #FFFFFF;
}

.form-control:focus,
.form-select:focus {
    border-color: var(--bc-dark);
    box-shadow: 0 0 0 0.2rem rgba(24, 24, 27, 0.12);
}

.btn-bc-primary {
    background-color: var(--bc-dark);
    border-color: var(--bc-dark);
    color: #FFFFFF;
    font-weight: 600;
    padding: 0.62rem 1rem;
    border-radius: 10px;
}

.btn-bc-primary:hover {
    background-color: var(--bc-dark-hover);
    border-color: var(--bc-dark-hover);
    color: #FFFFFF;
}

.btn-bc-brass {
    background-color: #B45309;
    border-color: #B45309;
    color: #FFFFFF;
    font-weight: 600;
    padding: 0.62rem 1.15rem;
    border-radius: 10px;
}

.btn-bc-brass:hover {
    background-color: #92400E;
    border-color: #92400E;
    color: #FFFFFF;
}

.bc-table th {
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--bc-muted);
    background-color: var(--bc-surface-soft);
    padding: 0.9rem 1rem;
    white-space: nowrap;
}

.bc-table td {
    padding: 0.9rem 1rem;
    vertical-align: middle;
}

.badge-tunai {
    background-color: #DCFCE7;
    color: #166534;
    padding: 0.4rem 0.65rem;
    border-radius: 8px;
    font-weight: 600;
}

.badge-qris {
    background-color: #FEF3C7;
    color: #92400E;
    padding: 0.4rem 0.65rem;
    border-radius: 8px;
    font-weight: 600;
}

.badge-transfer {
    background-color: #E0E7FF;
    color: #3730A3;
    padding: 0.4rem 0.65rem;
    border-radius: 8px;
    font-weight: 600;
}

.tabular-nums {
    font-variant-numeric: tabular-nums;
}
</style>