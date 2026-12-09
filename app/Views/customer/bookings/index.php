<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-4 py-md-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Riwayat Pemesanan</h3>
            <p class="text-muted small mb-0">Pantau status pembayaran dan detail transaksi tiket Anda.</p>
        </div>
        <a href="<?= site_url('events') ?>" class="btn btn-tkt-primary btn-sm">Pesan Tiket Lagi</a>
    </div>

    <div class="tkt-card p-3 p-md-4">
        <?php if (empty($bookings)): ?>
            <div class="text-center py-5">
                <i class="bi bi-receipt fs-1 text-muted"></i>
                <h5 class="fw-bold mt-3">Belum ada transaksi pemesanan</h5>
                <p class="text-muted small">Yuk jelajahi berbagai acara seru dan pesan tiket pertamamu!</p>
                <a href="<?= site_url('events') ?>" class="btn btn-tkt-primary">Jelajah Acara</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Kode Booking</th>
                            <th>Acara</th>
                            <th>Tanggal Pesan</th>
                            <th>Qty</th>
                            <th>Total Tagihan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= esc($b['booking_code']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($b['event_name']) ?></div>
                                    <div class="text-muted" style="font-size:.76rem;"><i class="bi bi-calendar3 me-1"></i><?= indo_date($b['event_date']) ?> &middot; <?= esc($b['venue']) ?></div>
                                </td>
                                <td><?= indo_date($b['booking_date'], true) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= (int) $b['total_tickets'] ?> tiket</span></td>
                                <td class="fw-bold"><?= rupiah($b['total_amount']) ?></td>
                                <td><?= status_badge($b['status']) ?></td>
                                <td class="text-end">
                                    <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <?= $b['status'] === 'Pending' ? 'Bayar Sekarang' : 'Detail' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
