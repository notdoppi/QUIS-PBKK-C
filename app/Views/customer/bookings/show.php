<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-4 py-md-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="<?= site_url('customer/bookings') ?>" class="small text-decoration-none text-muted">&larr; Kembali ke Riwayat Pemesanan</a>
            <h3 class="fw-bold mt-1 mb-0">Booking <span class="text-primary"><?= esc($booking['booking_code']) ?></span></h3>
        </div>
        <div><?= status_badge($booking['status']) ?></div>
    </div>

    <div class="row g-4">
        <!-- Left: Order Summary & Tickets -->
        <div class="col-lg-7">
            <div class="tkt-card p-4 mb-4">
                <div class="d-flex gap-3 align-items-center pb-3 border-bottom mb-3">
                    <img src="<?= base_url($booking['poster'] ?: 'uploads/posters/concert-night.jpg') ?>"
                         class="rounded-3 object-fit-cover" style="width:92px;height:64px;" alt="">
                    <div>
                        <h5 class="fw-bold mb-1"><?= esc($booking['event_name']) ?></h5>
                        <div class="small text-muted">
                            <i class="bi bi-calendar3 me-1 text-primary"></i><?= indo_date($booking['event_date']) ?>
                            &middot; <?= esc(substr($booking['start_time'], 0, 5)) ?> WIB
                        </div>
                        <div class="small text-muted"><i class="bi bi-geo-alt me-1 text-danger"></i><?= esc($booking['venue']) ?></div>
                    </div>
                </div>

                <h6 class="fw-bold small text-uppercase text-muted mb-3">Rincian Tiket</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Kategori Tiket</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td class="fw-semibold"><?= esc($it['ticket_name_snap'] ?: $it['ticket_name']) ?></td>
                                    <td class="text-end"><?= rupiah($it['unit_price']) ?></td>
                                    <td class="text-center"><?= (int) $it['quantity'] ?></td>
                                    <td class="text-end fw-semibold"><?= rupiah($it['subtotal']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="border-top">
                            <tr>
                                <td colspan="3" class="text-end text-muted">Subtotal</td>
                                <td class="text-end fw-semibold"><?= rupiah($booking['subtotal']) ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end text-muted">Biaya Admin</td>
                                <td class="text-end fw-semibold"><?= rupiah($booking['admin_fee']) ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end fw-bold fs-6 text-primary">Total Pembayaran</td>
                                <td class="text-end fw-bold fs-6 text-primary"><?= rupiah($booking['total_amount']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="row g-2 bg-light rounded-4 p-3 small mt-3">
                    <div class="col-sm-4"><span class="text-muted d-block">Pemesan</span><strong><?= esc($booking['customer_name']) ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Email</span><strong><?= esc($booking['customer_email']) ?></strong></div>
                    <div class="col-sm-4"><span class="text-muted d-block">Telepon</span><strong><?= esc($booking['customer_phone'] ?: '-') ?></strong></div>
                </div>
            </div>

            <?php if (! empty($tickets)): ?>
                <div class="tkt-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-success"><i class="bi bi-check-circle-fill me-2"></i>E-Ticket Diterbitkan (<?= count($tickets) ?>)</h5>
                        <a href="<?= site_url('customer/tickets') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Lihat QR Code</a>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($tickets as $t): ?>
                            <div class="border rounded-3 p-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold small"><?= esc($t['ticket_code']) ?></div>
                                    <div class="text-muted" style="font-size:.78rem;">Peserta: <?= esc($t['attendee_name']) ?></div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <?= status_badge($t['status']) ?>
                                    <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-danger rounded-pill px-3">
                                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right: Payment Panel -->
        <div class="col-lg-5">
            <div class="tkt-card p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-credit-card-2-front text-primary me-2"></i>Status & Pembayaran</h5>

                <?php if ($booking['status'] === 'Pending'): ?>
                    <div class="alert alert-warning rounded-4 d-flex align-items-center justify-content-between small mb-3">
                        <div>
                            <div class="fw-bold">Batas Waktu Pembayaran</div>
                            <div><?= indo_date($booking['expired_at'], true) ?></div>
                        </div>
                        <div class="fs-5 fw-bold text-danger" id="countdownTimer" data-expired="<?= esc($booking['expired_at']) ?>">--:--</div>
                    </div>

                    <?php if (! $payment || $payment['payment_status'] === 'Failed'): ?>
                        <form action="<?= site_url('customer/payments') ?>" method="post" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">

                            <label class="form-label small fw-semibold mb-2">Pilih Metode Pembayaran</label>
                            <div class="d-flex flex-column gap-2 mb-3">
                                <?php
                                $methods = [
                                    'QRIS'              => ['bi-qr-code', 'QRIS Instant (OVO, GoPay, Dana, BCA, Mandiri)'],
                                    'Virtual Account'   => ['bi-bank', 'Virtual Account (BCA, BRI, BNI, Mandiri)'],
                                    'E-Wallet'          => ['bi-wallet2', 'E-Wallet (GoPay / ShopeePay / OVO)'],
                                    'Transfer Bank'     => ['bi-arrow-left-right', 'Transfer Bank Manual'],
                                    'Konfirmasi Manual' => ['bi-upload', 'Konfirmasi Manual dengan Bukti Transfer'],
                                ];
                                ?>
                                <?php foreach ($methods as $val => [$icon, $desc]): ?>
                                    <label class="border rounded-3 p-2 px-3 d-flex align-items-center gap-3 cursor-pointer">
                                        <input type="radio" name="payment_method" value="<?= esc($val) ?>" class="form-check-input mt-0" <?= $val === 'QRIS' ? 'checked' : '' ?> required>
                                        <i class="bi <?= $icon ?> fs-5 text-primary"></i>
                                        <div>
                                            <div class="fw-semibold small"><?= esc($val) ?></div>
                                            <div class="text-muted" style="font-size:.73rem;"><?= esc($desc) ?></div>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Bukti Transfer (Opsional untuk Konfirmasi Manual)</label>
                                <input type="file" name="proof_file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            </div>

                            <button type="submit" class="btn btn-tkt-primary w-100 py-2">
                                Buat Transaksi Pembayaran <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="bg-light rounded-4 p-3 mb-3 small">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Referensi Pembayaran</span>
                                <strong class="text-primary"><?= esc($payment['payment_reference']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Metode</span>
                                <strong><?= esc($payment['payment_method']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Nominal Tagihan</span>
                                <strong class="fs-6 text-dark"><?= rupiah($payment['amount']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Status</span>
                                <span><?= status_badge($payment['payment_status']) ?></span>
                            </div>
                        </div>

                        <!-- Simulated Payment Gateway Sandbox (executes real HMAC-signed webhook callback!) -->
                        <div class="border border-primary border-opacity-25 rounded-4 p-3 bg-primary-subtle bg-opacity-10 mb-3">
                            <div class="fw-bold small text-primary mb-1"><i class="bi bi-cpu me-1"></i>Payment Gateway Sandbox Simulator</div>
                            <p class="small text-muted mb-3">
                                Klik tombol di bawah untuk mensimulasikan notifikasi webhook resmi ber-tanda tangan HMAC-SHA256 dari Payment Gateway ke endpoint <code>/webhooks/payment</code>.
                            </p>
                            <form action="<?= site_url('customer/payments/simulate') ?>" method="post" class="d-grid gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">
                                <input type="hidden" name="status" value="Paid">
                                <button type="submit" class="btn btn-tkt-accent py-2">
                                    <i class="bi bi-check-circle-fill me-1"></i>Simulasikan Pembayaran Sukses (Paid)
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <form action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" method="post" class="mt-3" onsubmit="return confirm('Batalkan booking ini dan kembalikan stok tiket?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-3">Batalkan Pemesanan</button>
                    </form>

                <?php elseif ($booking['status'] === 'Paid'): ?>
                    <div class="alert alert-success rounded-4 border-0 small">
                        <div class="fw-bold fs-6 mb-1"><i class="bi bi-patch-check-fill me-1"></i>Pembayaran Lunas!</div>
                        Transaksi telah terverifikasi. E-Ticket dan QR Code Anda siap digunakan untuk check-in di lokasi acara.
                    </div>
                    <?php if ($payment): ?>
                        <div class="bg-light rounded-4 p-3 small">
                            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Referensi</span><strong><?= esc($payment['payment_reference']) ?></strong></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Metode</span><strong><?= esc($payment['payment_method']) ?></strong></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Waktu Lunas</span><strong><?= indo_date($payment['paid_at'], true) ?></strong></div>
                            <div class="d-flex justify-content-between"><span class="text-muted">Nominal</span><strong class="text-success"><?= rupiah($payment['amount']) ?></strong></div>
                        </div>
                    <?php endif; ?>
                    <a href="<?= site_url('customer/tickets') ?>" class="btn btn-tkt-primary w-100 mt-3">
                        <i class="bi bi-qr-code me-1"></i>Buka E-Ticket & QR Code
                    </a>
                <?php else: ?>
                    <div class="alert alert-secondary rounded-4 small mb-0">
                        Transaksi ini berstatus <strong><?= esc($booking['status']) ?></strong>. Stok tiket yang sebelumnya direservasi telah dilepas kembali ke kuota acara.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const timerEl = document.getElementById('countdownTimer');
if (timerEl) {
    const expStr = timerEl.dataset.expired.replace(' ', 'T');
    const target = new Date(expStr).getTime();
    function tick() {
        const diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
        const m = String(Math.floor(diff / 60)).padStart(2, '0');
        const s = String(diff % 60).padStart(2, '0');
        timerEl.textContent = m + ':' + s;
        if (diff <= 0) {
            timerEl.textContent = '00:00';
        }
    }
    tick();
    setInterval(tick, 1000);
}
</script>
<?= $this->endSection() ?>
