<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-4 py-md-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1">Halo, <?= esc(session()->get('user_name')) ?> 👋</h3>
            <p class="text-muted small mb-0">Kelola pemesanan tiket, pembayaran, dan e-ticket QR Anda di sini.</p>
        </div>
        <a href="<?= site_url('events') ?>" class="btn btn-tkt-primary">
            <i class="bi bi-search me-1"></i>Cari Acara Baru
        </a>
    </div>

    <!-- Summary KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Total Pemesanan</div>
                        <div class="fs-3 fw-bold text-dark mt-1"><?= $totalOrders ?></div>
                    </div>
                    <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-receipt"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Transaksi Lunas</div>
                        <div class="fs-3 fw-bold text-success mt-1"><?= $paidCount ?></div>
                    </div>
                    <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-check-circle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">Menunggu Bayar</div>
                        <div class="fs-3 fw-bold text-warning-emphasis mt-1"><?= $pendingCount ?></div>
                    </div>
                    <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted">E-Ticket Aktif</div>
                        <div class="fs-3 fw-bold text-primary mt-1"><?= $validTickets ?></div>
                    </div>
                    <div class="kpi-icon bg-info-subtle text-info-emphasis"><i class="bi bi-qr-code"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="tkt-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Pemesanan Terbaru</h5>
                    <a href="<?= site_url('customer/bookings') ?>" class="small text-decoration-none fw-semibold">Lihat Semua</a>
                </div>
                <?php if (empty($bookings)): ?>
                    <p class="text-muted small mb-0">Belum ada riwayat pemesanan.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode Booking</th>
                                    <th>Acara</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $b): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= esc($b['booking_code']) ?></td>
                                        <td>
                                            <div class="fw-medium"><?= esc($b['event_name']) ?></div>
                                            <div class="text-muted" style="font-size:.75rem;"><?= indo_date($b['event_date']) ?></div>
                                        </td>
                                        <td class="fw-semibold"><?= rupiah($b['total_amount']) ?></td>
                                        <td><?= status_badge($b['status']) ?></td>
                                        <td class="text-end">
                                            <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Detail</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="tkt-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">E-Ticket Terbaru</h5>
                    <a href="<?= site_url('customer/tickets') ?>" class="small text-decoration-none fw-semibold">Lihat Semua</a>
                </div>
                <?php if (empty($tickets)): ?>
                    <p class="text-muted small mb-0">Belum ada e-ticket yang diterbitkan.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($tickets as $t): ?>
                            <div class="border rounded-4 p-3 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-bold small"><?= esc($t['event_name']) ?></div>
                                    <div class="text-muted" style="font-size:.78rem;">
                                        <?= esc($t['ticket_name_snap']) ?> &middot; <code><?= esc($t['ticket_code']) ?></code>
                                    </div>
                                    <div class="mt-1"><?= status_badge($t['status']) ?></div>
                                </div>
                                <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-light border rounded-3" title="Unduh PDF">
                                    <i class="bi bi-file-earmark-pdf text-danger fs-5"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
