<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'TIKETIN — Online Ticket Booking') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php
$uri      = uri_string();
$loggedIn = (bool) session()->get('isLoggedIn');
$role     = session()->get('role_name');
$userName = session()->get('user_name');
?>

<nav class="navbar navbar-expand-lg tkt-navbar sticky-top">
    <div class="container">
        <a class="tkt-brand" href="<?= site_url('/') ?>">
            <span class="tkt-brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>
            TIKETIN<span class="dot">.</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item">
                    <a class="nav-link tkt-nav-link <?= $uri === '' ? 'active' : '' ?>" href="<?= site_url('/') ?>">Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link tkt-nav-link <?= str_starts_with($uri, 'events') ? 'active' : '' ?>" href="<?= site_url('events') ?>">Jelajah Acara</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link tkt-nav-link" href="<?= site_url('/') ?>#cara-kerja">Cara Pesan</a>
                </li>
                <?php if ($loggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link tkt-nav-link <?= str_starts_with($uri, 'customer/tickets') ? 'active' : '' ?>" href="<?= site_url('customer/tickets') ?>">Tiket Saya</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link tkt-nav-link <?= str_starts_with($uri, 'customer/bookings') ? 'active' : '' ?>" href="<?= site_url('customer/bookings') ?>">Riwayat</a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($loggedIn): ?>
                    <?php if (in_array($role, ['super_admin', 'event_organizer'], true)): ?>
                        <a href="<?= site_url('admin/dashboard') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard Pengelola
                        </a>
                    <?php elseif ($role === 'ticket_officer'): ?>
                        <a href="<?= site_url('admin/checkin') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                            <i class="bi bi-qr-code-scan me-1"></i>Scanner Check-in
                        </a>
                    <?php endif; ?>
                    <div class="dropdown">
                        <button class="btn btn-light border rounded-pill px-3 py-1 dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                            <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width:28px;height:28px;font-size:.8rem;font-weight:700;">
                                <?= esc(strtoupper(substr((string) $userName, 0, 1))) ?>
                            </span>
                            <span class="small fw-semibold d-none d-sm-inline"><?= esc(explode(' ', (string) $userName)[0]) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-4 p-2 mt-2" style="min-width:210px;">
                            <li class="px-3 py-2 border-bottom mb-1">
                                <div class="fw-semibold small"><?= esc($userName) ?></div>
                                <div class="text-muted" style="font-size:.75rem;"><?= esc(role_label($role)) ?></div>
                            </li>
                            <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('customer/dashboard') ?>"><i class="bi bi-grid me-2 text-primary"></i>Dashboard Saya</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('customer/tickets') ?>"><i class="bi bi-ticket-perforated me-2 text-primary"></i>E-Ticket Saya</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('customer/bookings') ?>"><i class="bi bi-receipt me-2 text-primary"></i>Riwayat Booking</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('customer/profile') ?>"><i class="bi bi-person-gear me-2 text-primary"></i>Profil & Keamanan</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="<?= site_url('logout') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item rounded-3 py-2 text-danger fw-medium">
                                        <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= site_url('login') ?>" class="btn btn-link text-decoration-none fw-semibold text-dark px-3">Masuk</a>
                    <a href="<?= site_url('register') ?>" class="btn btn-tkt-primary btn-sm px-4 py-2">Daftar Gratis</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php if (session()->getFlashdata('success') || session()->getFlashdata('error') || session()->getFlashdata('errors')): ?>
<div class="container mt-3">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm d-flex align-items-center" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div><?= esc(session()->getFlashdata('success')) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm d-flex align-items-center" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
            <div><?= esc(session()->getFlashdata('error')) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-2"></i>Mohon periksa kembali isian Anda:</div>
            <ul class="mb-0 small">
                <?php foreach ((array) session()->getFlashdata('errors') as $err): ?>
                    <li><?= esc($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<main class="flex-grow-1">
    <?= $this->renderSection('content') ?>
</main>

<footer class="tkt-footer mt-5">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
            <div class="col-lg-5">
                <a class="tkt-brand text-white mb-3" href="<?= site_url('/') ?>">
                    <span class="tkt-brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>
                    TIKETIN<span class="dot">.</span>
                </a>
                <p class="small text-secondary mb-3" style="max-width:360px; color:#94A3B8 !important;">
                    Platform pemesanan dan manajemen tiket acara digital yang aman, cepat, transparan, dan dilengkapi validasi QR Code anti-duplikat.
                </p>
                <div class="d-flex gap-3 small">
                    <span><i class="bi bi-envelope text-warning me-1"></i><?= esc(app_setting('support_email', 'support@tiketin.id')) ?></span>
                    <span><i class="bi bi-telephone text-warning me-1"></i><?= esc(app_setting('support_phone', '+62 31 5994 251')) ?></span>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-semibold mb-3">Jelajah</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2">
                    <li><a href="<?= site_url('/') ?>">Beranda</a></li>
                    <li><a href="<?= site_url('events') ?>">Semua Acara</a></li>
                    <li><a href="<?= site_url('events?sort=popular') ?>">Event Populer</a></li>
                    <li><a href="<?= site_url('events?sort=latest') ?>">Event Terbaru</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-semibold mb-3">Pengguna</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2">
                    <li><a href="<?= site_url('login') ?>">Masuk Akun</a></li>
                    <li><a href="<?= site_url('register') ?>">Daftar Pelanggan</a></li>
                    <li><a href="<?= site_url('customer/tickets') ?>">E-Ticket Saya</a></li>
                    <li><a href="<?= site_url('customer/bookings') ?>">Riwayat Transaksi</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6 class="text-white fw-semibold mb-3">Keamanan Transaksi</h6>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-white bg-opacity-10 text-light fw-normal px-3 py-2">QRIS</span>
                    <span class="badge bg-white bg-opacity-10 text-light fw-normal px-3 py-2">Virtual Account</span>
                    <span class="badge bg-white bg-opacity-10 text-light fw-normal px-3 py-2">E-Wallet</span>
                    <span class="badge bg-white bg-opacity-10 text-light fw-normal px-3 py-2">QR Anti-Fraud</span>
                </div>
            </div>
        </div>
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center pt-3 small" style="color:#94A3B8;">
            <div>&copy; <?= date('Y') ?> <strong>TIKETIN</strong> — Online Ticket Booking & Management System.</div>
            <div>Built with CodeIgniter 4, <?= env('TIKETIN_SQLITE_PATH') ? 'SQLite' : 'MySQL' ?> & Bootstrap 5</div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
