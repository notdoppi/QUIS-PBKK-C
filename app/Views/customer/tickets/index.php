<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-4 py-md-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-ticket-perforated-fill text-primary me-2"></i>E-Ticket Saya</h3>
            <p class="text-muted small mb-0">Tunjukkan QR Code di bawah ini kepada petugas gate untuk validasi check-in cepat.</p>
        </div>
        <a href="<?= site_url('events') ?>" class="btn btn-tkt-primary btn-sm">Jelajah Acara Lainnya</a>
    </div>

    <?php if (empty($tickets)): ?>
        <div class="tkt-card p-5 text-center">
            <i class="bi bi-qr-code fs-1 text-muted"></i>
            <h5 class="fw-bold mt-3">Belum ada E-Ticket aktif</h5>
            <p class="text-muted small">E-Ticket akan otomatis diterbitkan begitu pembayaran booking Anda terverifikasi.</p>
            <a href="<?= site_url('events') ?>" class="btn btn-tkt-primary">Cari Acara</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($tickets as $t): ?>
                <div class="col-lg-6">
                    <div class="eticket-pass">
                        <div class="eticket-pass-header d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-white-50 text-uppercase fw-semibold" style="font-size:.7rem; letter-spacing:.08em;">TIKETIN E-TICKET</div>
                                <div class="fw-bold fs-5"><?= esc($t['event_name']) ?></div>
                            </div>
                            <?= status_badge($t['status']) ?>
                        </div>
                        <div class="p-4">
                            <div class="row align-items-center g-3">
                                <div class="col-sm-7">
                                    <div class="mb-2">
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1 fw-semibold">
                                            <?= esc($t['ticket_name_snap']) ?>
                                        </span>
                                    </div>
                                    <div class="small mb-2">
                                        <div class="text-muted" style="font-size:.74rem;">NAMA PESERTA</div>
                                        <div class="fw-bold text-dark"><?= esc($t['attendee_name']) ?></div>
                                    </div>
                                    <div class="small mb-2">
                                        <div class="text-muted" style="font-size:.74rem;">JADWAL & LOKASI</div>
                                        <div class="fw-semibold"><?= indo_date($t['event_date']) ?> &middot; <?= esc(substr($t['start_time'], 0, 5)) ?> WIB</div>
                                        <div class="text-secondary"><?= esc($t['venue']) ?></div>
                                    </div>
                                    <div class="small">
                                        <div class="text-muted" style="font-size:.74rem;">KODE TIKET / BOOKING</div>
                                        <code class="fw-bold text-primary"><?= esc($t['ticket_code']) ?></code>
                                        <span class="text-muted"> / <?= esc($t['booking_code']) ?></span>
                                    </div>
                                </div>
                                <div class="col-sm-5 text-center border-sm-start">
                                    <div class="p-2 bg-white border rounded-4 d-inline-block shadow-sm">
                                        <img src="<?= $t['qr_data_uri'] ?>" alt="QR Code <?= esc($t['ticket_code']) ?>" style="width:142px;height:142px;">
                                    </div>
                                    <div class="text-muted mt-1" style="font-size:.68rem;">Token unik terenkripsi</div>
                                </div>
                            </div>
                        </div>
                        <div class="px-4 py-3 bg-light border-top d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Terbit: <?= indo_date($t['issued_at'], true) ?></span>
                            <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i>Unduh PDF
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
