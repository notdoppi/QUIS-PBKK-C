<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="tkt-card p-4">
            <h6 class="fw-bold mb-3">Tambah Kategori Acara</h6>
            <form action="<?= site_url('admin/categories') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori</label>
                    <input type="text" name="category_name" class="form-control" placeholder="Contoh: Olahraga & Esports" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Icon Bootstrap Icons</label>
                    <input type="text" name="icon" class="form-control" value="bi-calendar-event" placeholder="bi-music-note-beamed">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-tkt-primary w-100">Simpan Kategori</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="tkt-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">Daftar Kategori Acara</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Kategori</th>
                            <th>Deskripsi</th>
                            <th>Event Aktif</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $c): ?>
                            <tr>
                                <td class="fw-semibold">
                                    <i class="bi <?= esc($c['icon'] ?: 'bi-calendar-event') ?> text-primary me-2"></i>
                                    <?= esc($c['category_name']) ?>
                                </td>
                                <td class="text-muted"><?= esc($c['description']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= (int) $c['event_count'] ?></span></td>
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-sm btn-outline-primary rounded-3" onclick='editCat(<?= json_encode($c) ?>)'><i class="bi bi-pencil"></i></button>
                                    <form action="<?= site_url('admin/categories/' . $c['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editCatModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editCatForm" method="post" class="modal-content rounded-4 border-0">
            <?= csrf_field() ?>
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Edit Kategori Acara</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori</label>
                    <input type="text" name="category_name" id="ec_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Icon</label>
                    <input type="text" name="icon" id="ec_icon" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description" id="ec_desc" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-tkt-primary">Perbarui</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function editCat(c) {
    document.getElementById('editCatForm').action = '<?= site_url('admin/categories') ?>/' + c.id;
    document.getElementById('ec_name').value = c.category_name;
    document.getElementById('ec_icon').value = c.icon || '';
    document.getElementById('ec_desc').value = c.description || '';
    new bootstrap.Modal(document.getElementById('editCatModal')).show();
}
</script>
<?= $this->endSection() ?>
