<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="tkt-card p-4 p-md-5">
                <h4 class="fw-bold mb-1">Atur Ulang Kata Sandi</h4>
                <p class="text-muted small mb-4">Buat kata sandi baru untuk akun <strong><?= esc($email) ?></strong>.</p>

                <form action="<?= site_url('auth/reset-password/' . $token) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kata Sandi Baru</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="password_confirm" class="form-control" required minlength="6">
                    </div>
                    <button type="submit" class="btn btn-tkt-primary w-100 py-2">Simpan Kata Sandi Baru</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
