<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="tkt-card p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-sliders text-primary me-2"></i>Konfigurasi Aplikasi</h5>
            <form action="<?= site_url('admin/settings') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Platform</label>
                    <input type="text" name="app_name" class="form-control" value="<?= esc($settings['app_name'] ?? 'TIKETIN') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tagline</label>
                    <input type="text" name="app_tagline" class="form-control" value="<?= esc($settings['app_tagline'] ?? '') ?>">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Biaya Admin Default (Rp)</label>
                        <input type="number" name="admin_fee" class="form-control" min="0" value="<?= esc($settings['admin_fee'] ?? '5000') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Batas Bayar Booking (Menit)</label>
                        <input type="number" name="booking_expiry_minutes" class="form-control" min="5" max="1440" value="<?= esc($settings['booking_expiry_minutes'] ?? '15') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email Dukungan</label>
                    <input type="email" name="support_email" class="form-control" value="<?= esc($settings['support_email'] ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold">Telepon Dukungan</label>
                    <input type="text" name="support_phone" class="form-control" value="<?= esc($settings['support_phone'] ?? '') ?>">
                </div>
                <button type="submit" class="btn btn-tkt-primary w-100">Simpan Pengaturan</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="tkt-card p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-journal-text text-primary me-2"></i>Audit Log Aktivitas Sistem (NFR-015)</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle datatable small">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aktivitas</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="text-nowrap"><?= indo_date($l['created_at'], true) ?></td>
                                <td class="fw-semibold"><?= esc($l['user_name'] ?: 'System') ?></td>
                                <td><code><?= esc($l['activity']) ?></code></td>
                                <td><?= esc($l['description']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
