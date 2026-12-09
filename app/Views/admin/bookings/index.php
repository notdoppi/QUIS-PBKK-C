<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <form method="get" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm" style="width:170px;" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <?php foreach (['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'] as $st): ?>
                <option value="<?= $st ?>" <?= $selectedStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <form action="<?= site_url('admin/bookings/expire-overdue') ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-warning btn-sm rounded-3 fw-semibold">
            <i class="bi bi-clock-history me-1"></i>Lepas Booking Kedaluwarsa
        </button>
    </form>
</div>

<div class="tkt-card p-3 p-md-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle datatable small">
            <thead class="table-light">
                <tr>
                    <th>Kode Booking</th>
                    <th>Pemesan</th>
                    <th>Acara</th>
                    <th>Tanggal</th>
                    <th>Qty</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td class="fw-bold text-primary"><?= esc($b['booking_code']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= esc($b['customer_name']) ?></div>
                            <div class="text-muted" style="font-size:.74rem;"><?= esc($b['customer_email']) ?></div>
                        </td>
                        <td><?= esc($b['event_name']) ?></td>
                        <td><?= indo_date($b['booking_date'], true) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= (int) $b['total_tickets'] ?></span></td>
                        <td class="fw-bold"><?= rupiah($b['total_amount']) ?></td>
                        <td><?= status_badge($b['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-sm btn-outline-primary rounded-3" title="Detail">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if ($b['status'] === 'Pending'): ?>
                                <form action="<?= site_url('admin/bookings/' . $b['booking_code'] . '/cancel') ?>" method="post" class="d-inline" onsubmit="return confirm('Batalkan booking ini dan lepas stok?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Batalkan">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
