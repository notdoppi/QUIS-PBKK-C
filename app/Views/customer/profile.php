<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-4 py-md-5">
    <h3 class="fw-bold mb-4">Profil & Keamanan Akun</h3>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="tkt-card p-4 mb-4">
                <h5 class="fw-bold mb-3">Informasi Akun</h5>
                <form action="<?= site_url('customer/profile') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= esc($user['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control bg-light" value="<?= esc($user['email']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor Telepon</label>
                        <input type="text" name="phone" class="form-control" value="<?= esc($user['phone']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Role Akun</label>
                        <div><span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill"><?= esc(role_label($user['role_name'])) ?></span></div>
                    </div>
                    <button type="submit" class="btn btn-tkt-primary">Simpan Perubahan</button>
                </form>
            </div>

            <div class="tkt-card p-4">
                <h5 class="fw-bold mb-3">Ubah Kata Sandi</h5>
                <form action="<?= site_url('customer/profile/password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">Kata Sandi Baru</label>
                            <input type="password" name="new_password" class="form-control" minlength="6" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">Konfirmasi Sandi Baru</label>
                            <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-primary rounded-3 fw-semibold">Perbarui Kata Sandi</button>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="tkt-card p-4">
                <h5 class="fw-bold mb-3">Riwayat Aktivitas Terbaru</h5>
                <?php if (empty($logs)): ?>
                    <p class="text-muted small mb-0">Belum ada riwayat aktivitas.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($logs as $log): ?>
                            <div class="list-group-item px-0 py-3">
                                <div class="d-flex justify-content-between small">
                                    <span class="fw-semibold text-primary"><?= esc($log['activity']) ?></span>
                                    <span class="text-muted"><?= indo_date($log['created_at'], true) ?></span>
                                </div>
                                <div class="small text-secondary mt-1"><?= esc($log['description']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
