<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <form method="get" class="d-flex gap-2">
        <select name="role" class="form-select form-select-sm" style="width:180px;" onchange="this.form.submit()">
            <option value="">Semua Role</option>
            <?php foreach ($roles as $r): ?>
                <option value="<?= esc($r['role_name']) ?>" <?= $selectedRole === $r['role_name'] ? 'selected' : '' ?>>
                    <?= esc(role_label($r['role_name'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <button class="btn btn-tkt-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus-fill me-1"></i>Tambah Pengguna
    </button>
</div>

<div class="tkt-card p-3 p-md-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle datatable small">
            <thead class="table-light">
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($u['name']) ?></td>
                        <td><?= esc($u['email']) ?></td>
                        <td><?= esc($u['phone'] ?: '-') ?></td>
                        <td><span class="badge bg-primary-subtle text-primary rounded-pill px-3"><?= esc(role_label($u['role_name'])) ?></span></td>
                        <td><?= status_badge($u['status']) ?></td>
                        <td><?= indo_date($u['created_at']) ?></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-primary rounded-3"
                                    onclick='openEditUser(<?= json_encode($u) ?>)' title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-3" title="Aktif/Nonaktifkan">
                                    <i class="bi bi-power"></i>
                                </button>
                            </form>
                            <form action="<?= site_url('admin/users/' . $u['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= site_url('admin/users') ?>" method="post" class="modal-content rounded-4 border-0">
            <?= csrf_field() ?>
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Tambah Pengguna Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Telepon</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Role</label>
                        <select name="role_id" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= esc(role_label($r['role_name'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-tkt-primary">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editUserForm" method="post" class="modal-content rounded-4 border-0">
            <?= csrf_field() ?>
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Edit Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="name" id="eu_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" id="eu_email" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Telepon</label>
                        <input type="text" name="phone" id="eu_phone" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Role</label>
                        <select name="role_id" id="eu_role" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= esc(role_label($r['role_name'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Password Baru (Opsional)</label>
                        <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tetap">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="eu_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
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
function openEditUser(u) {
    document.getElementById('editUserForm').action = '<?= site_url('admin/users') ?>/' + u.id;
    document.getElementById('eu_name').value = u.name;
    document.getElementById('eu_email').value = u.email;
    document.getElementById('eu_phone').value = u.phone || '';
    document.getElementById('eu_role').value = u.role_id;
    document.getElementById('eu_status').value = u.status;
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}
</script>
<?= $this->endSection() ?>
