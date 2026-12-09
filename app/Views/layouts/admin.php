<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Management Portal — TIKETIN') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body>

<?php
$uri      = uri_string();
$role     = session()->get('role_name');
$userName = session()->get('user_name');
$isAdmin  = $role === 'super_admin';
$isOrg    = $role === 'event_organizer';
$isOfficer = $role === 'ticket_officer';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="p-3 border-bottom border-white border-opacity-10 d-flex align-items-center justify-content-between">
            <a href="<?= site_url('/') ?>" class="tkt-brand text-white fs-5">
                <span class="tkt-brand-mark" style="width:34px;height:34px;font-size:1rem;"><i class="bi bi-ticket-perforated-fill"></i></span>
                TIKETIN<span class="dot">.</span>
            </a>
            <button class="btn btn-sm text-white d-lg-none" onclick="document.getElementById('adminSidebar').classList.remove('show')">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="px-3 py-3 border-bottom border-white border-opacity-10">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-warning text-dark fw-bold d-flex align-items-center justify-content-center" style="width:38px;height:38px;">
                    <?= esc(strtoupper(substr((string) $userName, 0, 1))) ?>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-semibold small text-white text-truncate"><?= esc($userName) ?></div>
                    <span class="badge bg-white bg-opacity-10 text-warning fw-medium" style="font-size:.68rem;"><?= esc(role_label($role)) ?></span>
                </div>
            </div>
        </div>

        <nav class="flex-grow-1 py-2">
            <?php if ($isAdmin || $isOrg): ?>
                <div class="nav-section-label">Utama</div>
                <a class="sidebar-link <?= $uri === 'admin/dashboard' ? 'active' : '' ?>" href="<?= site_url('admin/dashboard') ?>">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>

                <div class="nav-section-label">Manajemen Acara</div>
                <a class="sidebar-link <?= str_starts_with($uri, 'admin/events') ? 'active' : '' ?>" href="<?= site_url('admin/events') ?>">
                    <i class="bi bi-calendar-event"></i><span>Kelola Acara</span>
                </a>
                <a class="sidebar-link <?= str_starts_with($uri, 'admin/tickets') ? 'active' : '' ?>" href="<?= site_url('admin/tickets') ?>">
                    <i class="bi bi-tags"></i><span>Kategori Tiket</span>
                </a>
                <?php if ($isAdmin): ?>
                    <a class="sidebar-link <?= str_starts_with($uri, 'admin/categories') ? 'active' : '' ?>" href="<?= site_url('admin/categories') ?>">
                        <i class="bi bi-grid-1x2"></i><span>Kategori Acara</span>
                    </a>
                <?php endif; ?>

                <div class="nav-section-label">Transaksi & Peserta</div>
                <a class="sidebar-link <?= str_starts_with($uri, 'admin/bookings') ? 'active' : '' ?>" href="<?= site_url('admin/bookings') ?>">
                    <i class="bi bi-receipt-cutoff"></i><span>Transaksi Booking</span>
                </a>
                <a class="sidebar-link <?= str_starts_with($uri, 'admin/payments') ? 'active' : '' ?>" href="<?= site_url('admin/payments') ?>">
                    <i class="bi bi-credit-card-2-front"></i><span>Pembayaran</span>
                </a>
                <a class="sidebar-link <?= str_starts_with($uri, 'admin/etickets') ? 'active' : '' ?>" href="<?= site_url('admin/etickets') ?>">
                    <i class="bi bi-people"></i><span>Peserta & E-Ticket</span>
                </a>
            <?php endif; ?>

            <div class="nav-section-label">Operasional & Laporan</div>
            <a class="sidebar-link <?= str_starts_with($uri, 'admin/checkin') ? 'active' : '' ?>" href="<?= site_url('admin/checkin') ?>">
                <i class="bi bi-qr-code-scan"></i><span>Validasi QR Check-in</span>
            </a>

            <?php if ($isAdmin || $isOrg): ?>
                <a class="sidebar-link <?= str_starts_with($uri, 'admin/reports') ? 'active' : '' ?>" href="<?= site_url('admin/reports') ?>">
                    <i class="bi bi-file-earmark-bar-graph"></i><span>Laporan (PDF / Excel)</span>
                </a>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <div class="nav-section-label">Sistem</div>
                <a class="sidebar-link <?= str_starts_with($uri, 'admin/users') ? 'active' : '' ?>" href="<?= site_url('admin/users') ?>">
                    <i class="bi bi-person-badge"></i><span>Kelola Pengguna</span>
                </a>
                <a class="sidebar-link <?= str_starts_with($uri, 'admin/settings') ? 'active' : '' ?>" href="<?= site_url('admin/settings') ?>">
                    <i class="bi bi-sliders"></i><span>Pengaturan & Audit</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="p-3 border-top border-white border-opacity-10">
            <a href="<?= site_url('/') ?>" class="btn btn-sm btn-outline-light w-100 rounded-3 mb-2">
                <i class="bi bi-globe2 me-1"></i>Lihat Website
            </a>
            <form action="<?= site_url('logout') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-danger bg-opacity-75 w-100 rounded-3">
                    <i class="bi bi-box-arrow-right me-1"></i>Keluar
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light border d-lg-none" onclick="document.getElementById('adminSidebar').classList.toggle('show')">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-bold text-dark"><?= esc(explode('—', (string) ($title ?? 'Dashboard'))[0]) ?></h5>
                    <div class="text-muted" style="font-size:.78rem;">TIKETIN Management Portal &middot; <?= indo_date(date('Y-m-d')) ?></div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if ($isAdmin || $isOrg): ?>
                    <a href="<?= site_url('admin/events/create') ?>" class="btn btn-tkt-primary btn-sm d-none sm-d-inline-flex">
                        <i class="bi bi-plus-lg me-1"></i>Buat Acara
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('admin/checkin') ?>" class="btn btn-tkt-accent btn-sm">
                    <i class="bi bi-qr-code-scan me-1"></i>Scan QR
                </a>
            </div>
        </header>

        <div class="p-3 p-md-4 flex-grow-1">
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
                    <ul class="mb-0 small">
                        <?php foreach ((array) session()->getFlashdata('errors') as $err): ?>
                            <li><?= esc($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && $.fn.DataTable) {
        $('.datatable').DataTable({
            pageLength: 10,
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                paginate: { next: "Berikutnya", previous: "Sebelumnya" },
                emptyTable: "Belum ada data tersedia."
            }
        });
    }
});
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
