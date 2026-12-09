<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<!-- KPI Summary Strip (PRD Section 9.4) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-medium"><?= $isOrganizer ? 'Acara Dikelola' : 'Total Acara' ?></div>
                    <div class="fs-3 fw-bold text-dark mt-1"><?= (int) $stats['total_events'] ?></div>
                    <div class="small text-muted mt-1">
                        <?php if (! $isOrganizer): ?>
                            <i class="bi bi-people me-1 text-primary"></i><?= (int) $stats['total_users'] ?> pengguna terdaftar
                        <?php else: ?>
                            <i class="bi bi-ticket me-1 text-primary"></i>Kuota: <?= (int) $stats['total_quota'] ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-calendar-event-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-medium">Tiket Terjual</div>
                    <div class="fs-3 fw-bold text-primary mt-1"><?= number_format($stats['total_sold']) ?></div>
                    <div class="small text-muted mt-1">
                        Tersedia: <strong><?= number_format($stats['total_available']) ?></strong> &middot; Reserved: <?= (int) $stats['total_reserved'] ?>
                    </div>
                </div>
                <div class="kpi-icon bg-info-subtle text-info-emphasis"><i class="bi bi-ticket-perforated-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-medium">Total Pendapatan</div>
                    <div class="fs-4 fw-bold text-success mt-1"><?= rupiah($stats['total_revenue']) ?></div>
                    <div class="small text-muted mt-1">
                        <?= (int) $stats['paid_bookings'] ?> lunas &middot; <?= (int) $stats['pending_bookings'] ?> pending
                    </div>
                </div>
                <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-muted fw-medium">Rekap Check-in</div>
                    <div class="fs-3 fw-bold text-warning-emphasis mt-1"><?= (int) $stats['total_checked_in'] ?> <span class="fs-6 text-muted fw-normal">/ <?= (int) $stats['total_issued'] ?></span></div>
                    <div class="small text-muted mt-1">
                        Tingkat kehadiran: <strong><?= $stats['attendance_rate'] ?>%</strong>
                    </div>
                </div>
                <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-qr-code-scan"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="tkt-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Grafik Penjualan & Pendapatan (7 Hari Terakhir)</h6>
                    <div class="small text-muted">Transaksi terverifikasi (Paid)</div>
                </div>
                <a href="<?= site_url('admin/reports?type=sales') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Laporan Lengkap</a>
            </div>
            <div style="height:280px;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="tkt-card p-4 h-100">
            <h6 class="fw-bold mb-1">Pendapatan per Kategori</h6>
            <div class="small text-muted mb-3">Distribusi omzet berdasarkan jenis acara</div>
            <div style="height:260px;">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tables Row: Recent Bookings & Popular Events -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="tkt-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Transaksi Terbaru</h6>
                <a href="<?= site_url('admin/bookings') ?>" class="small text-decoration-none fw-semibold">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Pemesan / Acara</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['recent_bookings'] as $rb): ?>
                            <tr>
                                <td class="fw-semibold text-primary"><?= esc($rb['booking_code']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($rb['customer_name']) ?></div>
                                    <div class="text-muted" style="font-size:.75rem;"><?= esc($rb['event_name']) ?></div>
                                </td>
                                <td class="fw-semibold"><?= rupiah($rb['total_amount']) ?></td>
                                <td><?= status_badge($rb['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($stats['recent_bookings'])): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada transaksi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="tkt-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Acara Populer</h6>
                <a href="<?= site_url('admin/events') ?>" class="small text-decoration-none fw-semibold">Kelola Acara</a>
            </div>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($stats['popular_events'] as $pe): ?>
                    <?php
                    $quota = max(1, (int) $pe['total_quota']);
                    $pct   = min(100, round(((int) $pe['total_sold'] / $quota) * 100));
                    ?>
                    <div class="border rounded-3 p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="fw-semibold small"><?= esc($pe['event_name']) ?></div>
                            <span class="small fw-bold text-success"><?= rupiah($pe['revenue']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mt-1 mb-1">
                            <span><?= indo_date($pe['event_date']) ?></span>
                            <span><?= (int) $pe['total_sold'] ?> / <?= (int) $pe['total_quota'] ?> terjual</span>
                        </div>
                        <div class="progress" style="height:6px;">
                            <div class="progress-bar bg-primary" style="width:<?= $pct ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const labels = <?= json_encode($stats['trend_labels']) ?>;
const revenues = <?= json_encode($stats['trend_revenue']) ?>;
const tickets = <?= json_encode($stats['trend_tickets']) ?>;

new Chart(document.getElementById('salesChart'), {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [
            {
                label: 'Pendapatan (Rp)',
                data: revenues,
                backgroundColor: 'rgba(37, 99, 235, 0.8)',
                borderRadius: 8,
                yAxisID: 'y',
            },
            {
                label: 'Tiket Terjual',
                data: tickets,
                type: 'line',
                borderColor: '#F59E0B',
                backgroundColor: '#F59E0B',
                tension: 0.35,
                yAxisID: 'y1',
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, position: 'left' },
            y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
        }
    }
});

const catLabels = <?= json_encode(array_column($stats['category_chart'], 'category_name')) ?>;
const catValues = <?= json_encode(array_map('floatval', array_column($stats['category_chart'], 'revenue'))) ?>;

new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    data: {
        labels: catLabels,
        datasets: [{
            data: catValues,
            backgroundColor: ['#123B72', '#2563EB', '#F59E0B', '#10B981', '#8B5CF6', '#EC4899'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
    }
});
</script>
<?= $this->endSection() ?>
