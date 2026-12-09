<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <form method="get" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm" style="width:170px;" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <?php foreach (['Pending', 'Paid', 'Failed', 'Expired', 'Refunded'] as $st): ?>
                <option value="<?= $st ?>" <?= $selectedStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <div class="small text-muted">
        <i class="bi bi-shield-lock text-primary me-1"></i>Webhook Endpoint: <code>POST /webhooks/payment</code>
    </div>
</div>

<div class="tkt-card p-3 p-md-4 mb-4">
    <h6 class="fw-bold mb-3">Daftar Transaksi Pembayaran</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle datatable small">
            <thead class="table-light">
                <tr>
                    <th>Referensi</th>
                    <th>Booking & Pemesan</th>
                    <th>Acara</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Waktu Bayar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td class="fw-bold text-primary"><?= esc($p['payment_reference']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= esc($p['booking_code']) ?></div>
                            <div class="text-muted" style="font-size:.74rem;"><?= esc($p['customer_name']) ?></div>
                        </td>
                        <td><?= esc($p['event_name']) ?></td>
                        <td>
                            <span class="badge bg-light text-dark border"><?= esc($p['payment_method']) ?></span>
                            <?php if (! empty($p['proof_file'])): ?>
                                <a href="<?= base_url($p['proof_file']) ?>" target="_blank" class="d-block small text-primary mt-1">Lihat Bukti</a>
                            <?php endif; ?>
                        </td>
                        <td class="fw-bold"><?= rupiah($p['amount']) ?></td>
                        <td><?= status_badge($p['payment_status']) ?></td>
                        <td><?= $p['paid_at'] ? indo_date($p['paid_at'], true) : '-' ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ($p['payment_status'] === 'Pending'): ?>
                                <form action="<?= site_url('admin/payments/' . $p['id'] . '/verify') ?>" method="post" class="d-inline" onsubmit="return confirm('Konfirmasi pembayaran ini lunas dan terbitkan e-ticket?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-success rounded-3">
                                        <i class="bi bi-check2-circle me-1"></i>Verifikasi
                                    </button>
                                </form>
                            <?php elseif ($p['payment_status'] === 'Paid'): ?>
                                <form action="<?= site_url('admin/payments/' . $p['id'] . '/refund') ?>" method="post" class="d-inline" onsubmit="return confirm('Proses refund pembayaran ini? E-ticket akan dibatalkan dan stok dikembalikan.')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Refund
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

<!-- Payment Gateway Callback Audit Logs (PRD 11.5) -->
<div class="tkt-card p-3 p-md-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-terminal me-2 text-primary"></i>Riwayat Notifikasi Webhook (Payment Logs)</h6>
    <div class="table-responsive">
        <table class="table table-sm align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Waktu Proses</th>
                    <th>Gateway Event ID</th>
                    <th>Signature</th>
                    <th>Payload</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="text-nowrap"><?= indo_date($l['processed_at'], true) ?></td>
                        <td><code><?= esc($l['gateway_event_id'] ?: '-') ?></code></td>
                        <td>
                            <?php if ((int) $l['signature_valid'] === 1): ?>
                                <span class="badge bg-success-subtle text-success">Valid HMAC</span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger">Invalid</span>
                            <?php endif; ?>
                        </td>
                        <td><code class="small text-muted"><?= esc(mb_strimwidth((string) $l['payload'], 0, 110, '...')) ?></code></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
