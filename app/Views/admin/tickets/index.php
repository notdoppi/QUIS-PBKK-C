<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <form method="get" class="d-flex gap-2">
        <select name="event_id" class="form-select form-select-sm" style="min-width:240px;" onchange="this.form.submit()">
            <option value="">Semua Acara</option>
            <?php foreach ($events as $ev): ?>
                <option value="<?= $ev['id'] ?>" <?= (int) $selectedEventId === (int) $ev['id'] ? 'selected' : '' ?>>
                    <?= esc($ev['event_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <button class="btn btn-tkt-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTicketModal">
        <i class="bi bi-plus-lg me-1"></i>Tambah Kategori Tiket
    </button>
</div>

<div class="tkt-card p-3 p-md-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle datatable small">
            <thead class="table-light">
                <tr>
                    <th>Acara</th>
                    <th>Kategori Tiket</th>
                    <th>Harga</th>
                    <th>Kuota</th>
                    <th>Reserved</th>
                    <th>Terjual</th>
                    <th>Tersedia</th>
                    <th>Maks/Order</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td class="fw-medium"><?= esc($t['event_name']) ?></td>
                        <td>
                            <div class="fw-bold"><?= esc($t['ticket_name']) ?></div>
                            <div class="text-muted" style="font-size:.73rem;"><?= esc($t['description']) ?></div>
                        </td>
                        <td class="fw-semibold text-primary"><?= rupiah($t['price']) ?></td>
                        <td><?= (int) $t['quota'] ?></td>
                        <td><span class="badge bg-warning-subtle text-warning-emphasis"><?= (int) $t['reserved_qty'] ?></span></td>
                        <td><span class="badge bg-success-subtle text-success"><?= (int) $t['sold_qty'] ?></span></td>
                        <td><span class="badge bg-primary-subtle text-primary fw-bold"><?= (int) $t['available_qty'] ?></span></td>
                        <td><?= (int) $t['max_per_order'] ?></td>
                        <td><?= status_badge($t['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-primary rounded-3" onclick='openEditTicket(<?= json_encode($t) ?>)'><i class="bi bi-pencil"></i></button>
                            <form action="<?= site_url('admin/tickets/' . $t['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus kategori tiket ini?')">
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

<!-- Add Modal -->
<div class="modal fade" id="addTicketModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= site_url('admin/tickets') ?>" method="post" class="modal-content rounded-4 border-0">
            <?= csrf_field() ?>
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Tambah Kategori Tiket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Acara</label>
                    <select name="event_id" class="form-select" required>
                        <?php foreach ($events as $ev): ?>
                            <option value="<?= $ev['id'] ?>" <?= (int) $selectedEventId === (int) $ev['id'] ? 'selected' : '' ?>>
                                <?= esc($ev['event_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori (Contoh: Early Bird, Regular, VIP)</label>
                    <input type="text" name="ticket_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                    <input type="text" name="description" class="form-control" placeholder="Benefit atau fasilitas tiket">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Harga (Rp)</label>
                        <input type="number" name="price" class="form-control" min="0" value="100000" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Kuota</label>
                        <input type="number" name="quota" class="form-control" min="1" value="100" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Maks / Order</label>
                        <input type="number" name="max_per_order" class="form-control" min="1" max="20" value="5" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Mulai Penjualan</label>
                        <input type="datetime-local" name="sale_start" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Akhir Penjualan</label>
                        <input type="datetime-local" name="sale_end" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-tkt-primary">Simpan Tiket</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editTicketModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editTicketForm" method="post" class="modal-content rounded-4 border-0">
            <?= csrf_field() ?>
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Edit Kategori Tiket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori</label>
                    <input type="text" name="ticket_name" id="et_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <input type="text" name="description" id="et_desc" class="form-control">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Harga (Rp)</label>
                        <input type="number" name="price" id="et_price" class="form-control" min="0" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Kuota</label>
                        <input type="number" name="quota" id="et_quota" class="form-control" min="1" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Maks / Order</label>
                        <input type="number" name="max_per_order" id="et_max" class="form-control" min="1" max="20" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Mulai Penjualan</label>
                        <input type="datetime-local" name="sale_start" id="et_start" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Akhir Penjualan</label>
                        <input type="datetime-local" name="sale_end" id="et_end" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" id="et_status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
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
function openEditTicket(t) {
    document.getElementById('editTicketForm').action = '<?= site_url('admin/tickets') ?>/' + t.id;
    document.getElementById('et_name').value = t.ticket_name;
    document.getElementById('et_desc').value = t.description || '';
    document.getElementById('et_price').value = parseInt(t.price, 10);
    document.getElementById('et_quota').value = t.quota;
    document.getElementById('et_max').value = t.max_per_order;
    document.getElementById('et_status').value = t.status;
    document.getElementById('et_start').value = t.sale_start ? t.sale_start.replace(' ', 'T').slice(0, 16) : '';
    document.getElementById('et_end').value = t.sale_end ? t.sale_end.replace(' ', 'T').slice(0, 16) : '';
    new bootstrap.Modal(document.getElementById('editTicketModal')).show();
}
</script>
<?= $this->endSection() ?>
