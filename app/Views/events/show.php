<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-4 py-md-5">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= site_url('/') ?>" class="text-decoration-none">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= site_url('events') ?>" class="text-decoration-none">Acara</a></li>
            <li class="breadcrumb-item active"><?= esc($event['event_name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Left: Poster & Event Info -->
        <div class="col-lg-7">
            <div class="tkt-card overflow-hidden mb-4">
                <div style="aspect-ratio: 16/9; overflow:hidden; background:#123B72;">
                    <img src="<?= base_url($event['poster'] ?: 'uploads/posters/concert-night.jpg') ?>"
                         alt="<?= esc($event['event_name']) ?>"
                         class="w-100 h-100 object-fit-cover">
                </div>
                <div class="p-4">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-semibold">
                            <i class="bi <?= esc($event['category_icon']) ?> me-1"></i><?= esc($event['category_name']) ?>
                        </span>
                        <span class="badge bg-light text-dark border rounded-pill px-3 py-2">
                            <i class="bi bi-building me-1 text-secondary"></i><?= esc($event['organizer_name']) ?>
                        </span>
                    </div>

                    <h2 class="fw-bold mt-2 mb-3"><?= esc($event['event_name']) ?></h2>

                    <div class="row g-3 p-3 rounded-4 bg-light mb-4">
                        <div class="col-sm-6">
                            <div class="small text-muted">Tanggal & Waktu</div>
                            <div class="fw-semibold mt-1">
                                <i class="bi bi-calendar3 text-primary me-1"></i><?= indo_date($event['event_date']) ?>
                            </div>
                            <div class="small text-secondary">
                                <?= esc(substr($event['start_time'], 0, 5)) ?> - <?= esc(substr($event['end_time'], 0, 5)) ?> WIB
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="small text-muted">Lokasi Acara</div>
                            <div class="fw-semibold mt-1">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i><?= esc($event['venue']) ?>
                            </div>
                            <div class="small text-secondary"><?= esc($event['address']) ?></div>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-2">Deskripsi Acara</h5>
                    <p class="text-secondary lh-lg mb-0"><?= nl2br(esc($event['description'])) ?></p>
                </div>
            </div>
        </div>

        <!-- Right: Ticket Selection & Checkout Form (PRD FR-027..FR-030) -->
        <div class="col-lg-5">
            <div class="tkt-card p-4 sticky-top" style="top:90px;">
                <h5 class="fw-bold mb-1"><i class="bi bi-ticket-perforated-fill text-primary me-2"></i>Pilih Kategori Tiket</h5>
                <p class="small text-muted mb-3">Stok dihitung real-time dan direservasi selama <?= (int) app_setting('booking_expiry_minutes', 15) ?> menit saat checkout.</p>

                <?php if (empty($tickets)): ?>
                    <div class="alert alert-warning rounded-4 small mb-0">Belum ada kategori tiket aktif untuk acara ini.</div>
                <?php else: ?>
                    <form action="<?= site_url('customer/bookings') ?>" method="post" id="bookingForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="event_id" value="<?= $event['id'] ?>">

                        <div class="d-flex flex-column gap-3 mb-4">
                            <?php foreach ($tickets as $t): ?>
                                <?php $avail = (int) $t['available_qty']; ?>
                                <div class="border rounded-4 p-3 <?= $avail <= 0 ? 'bg-light opacity-75' : 'bg-white' ?>">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-bold"><?= esc($t['ticket_name']) ?></div>
                                            <?php if (! empty($t['description'])): ?>
                                                <div class="small text-muted mt-1"><?= esc($t['description']) ?></div>
                                            <?php endif; ?>
                                            <div class="mt-2 d-flex flex-wrap gap-2 align-items-center">
                                                <span class="fw-bold text-primary fs-6"><?= rupiah($t['price']) ?></span>
                                                <?php if ($avail > 0): ?>
                                                    <span class="badge bg-success-subtle text-success rounded-pill">Sisa <?= $avail ?></span>
                                                    <span class="text-muted" style="font-size:.75rem;">Maks. <?= (int) $t['max_per_order'] ?>/order</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-subtle text-danger rounded-pill">Habis</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div style="width:92px;">
                                            <input type="number"
                                                   name="qty[<?= $t['id'] ?>]"
                                                   class="form-control form-control-sm text-center fw-bold ticket-qty"
                                                   data-price="<?= (float) $t['price'] ?>"
                                                   value="0"
                                                   min="0"
                                                   max="<?= min($avail, (int) $t['max_per_order']) ?>"
                                                   <?= $avail <= 0 ? 'disabled' : '' ?>>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Pemesan Info -->
                        <div class="border-top pt-3 mb-3">
                            <h6 class="fw-bold small text-uppercase text-muted mb-3">Data Pemesan / Peserta</h6>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Nama Lengkap</label>
                                <input type="text" name="customer_name" class="form-control form-control-sm"
                                       value="<?= esc(old('customer_name', session()->get('user_name') ?? '')) ?>" required>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">Email E-Ticket</label>
                                    <input type="email" name="customer_email" class="form-control form-control-sm"
                                           value="<?= esc(old('customer_email', session()->get('user_email') ?? '')) ?>" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold mb-1">No. HP / WhatsApp</label>
                                    <input type="text" name="customer_phone" class="form-control form-control-sm"
                                           value="<?= esc(old('customer_phone')) ?>" placeholder="08xxxxxxxx">
                                </div>
                            </div>
                        </div>

                        <!-- Live Price Summary (PRD Section 11.1) -->
                        <div class="bg-light rounded-4 p-3 mb-3 small">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Subtotal (<span id="sumQty">0</span> tiket)</span>
                                <span class="fw-semibold" id="sumSubtotal">Rp 0</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Biaya Admin</span>
                                <span class="fw-semibold" id="sumAdmin">Rp 0</span>
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2 fs-6 fw-bold text-primary">
                                <span>Total Pembayaran</span>
                                <span id="sumTotal">Rp 0</span>
                            </div>
                        </div>

                        <?php if (session()->get('isLoggedIn')): ?>
                            <button type="submit" class="btn btn-tkt-accent w-100 py-2" id="submitBookingBtn" disabled>
                                Lanjutkan ke Pembayaran <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        <?php else: ?>
                            <a href="<?= site_url('login') ?>" class="btn btn-tkt-primary w-100 py-2">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Login untuk Memesan Tiket
                            </a>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const adminFee = <?= (float) $adminFee ?>;
const qtyInputs = document.querySelectorAll('.ticket-qty');
const submitBtn = document.getElementById('submitBookingBtn');

function formatRp(val) {
    return 'Rp ' + Number(val).toLocaleString('id-ID');
}

function recalcTotal() {
    let totalQty = 0;
    let subtotal = 0;
    qtyInputs.forEach(inp => {
        const q = Math.max(0, parseInt(inp.value || '0', 10));
        const p = parseFloat(inp.dataset.price || '0');
        totalQty += q;
        subtotal += q * p;
    });
    const fee = totalQty > 0 ? adminFee : 0;
    document.getElementById('sumQty').textContent = totalQty;
    document.getElementById('sumSubtotal').textContent = formatRp(subtotal);
    document.getElementById('sumAdmin').textContent = formatRp(fee);
    document.getElementById('sumTotal').textContent = formatRp(subtotal + fee);
    if (submitBtn) submitBtn.disabled = (totalQty <= 0);
}

qtyInputs.forEach(inp => inp.addEventListener('input', recalcTotal));
recalcTotal();
</script>
<?= $this->endSection() ?>
