<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php $isEdit = ! empty($event); ?>

<div class="mb-3">
    <a href="<?= site_url('admin/events') ?>" class="small text-decoration-none text-muted">&larr; Kembali ke Daftar Acara</a>
</div>

<div class="tkt-card p-4">
    <form action="<?= $isEdit ? site_url('admin/events/' . $event['id']) : site_url('admin/events') ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Acara</label>
                    <input type="text" name="event_name" class="form-control" value="<?= esc(old('event_name', $event['event_name'] ?? '')) ?>" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori Acara</label>
                        <select name="category_id" class="form-select" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= (int) old('category_id', $event['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                                    <?= esc($c['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (session()->get('role_name') === 'super_admin'): ?>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Event Organizer</label>
                            <select name="organizer_id" class="form-select">
                                <?php foreach ($organizers as $org): ?>
                                    <option value="<?= $org['id'] ?>" <?= (int) old('organizer_id', $event['organizer_id'] ?? 0) === (int) $org['id'] ? 'selected' : '' ?>>
                                        <?= esc($org['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Acara</label>
                        <input type="date" name="event_date" class="form-control" value="<?= esc(old('event_date', $event['event_date'] ?? date('Y-m-d', strtotime('+14 days')))) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Waktu Mulai</label>
                        <input type="time" name="start_time" class="form-control" value="<?= esc(old('start_time', isset($event['start_time']) ? substr($event['start_time'], 0, 5) : '09:00')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Waktu Selesai</label>
                        <input type="time" name="end_time" class="form-control" value="<?= esc(old('end_time', isset($event['end_time']) ? substr($event['end_time'], 0, 5) : '17:00')) ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lokasi (Venue)</label>
                    <input type="text" name="venue" class="form-control" value="<?= esc(old('venue', $event['venue'] ?? '')) ?>" placeholder="Contoh: Graha Sepuluh Nopember ITS" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat Lengkap</label>
                    <textarea name="address" class="form-control" rows="2"><?= esc(old('address', $event['address'] ?? '')) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Acara</label>
                    <textarea name="description" class="form-control" rows="5"><?= esc(old('description', $event['description'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Poster Acara (JPG/PNG/WEBP, maks 4MB)</label>
                    <?php if ($isEdit && ! empty($event['poster'])): ?>
                        <div class="mb-2">
                            <img src="<?= base_url($event['poster']) ?>" class="img-fluid rounded-3 border" alt="Poster">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="poster" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status Publikasi</label>
                    <select name="status" class="form-select">
                        <option value="published" <?= old('status', $event['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published (Tampil di Publik)</option>
                        <option value="draft" <?= old('status', $event['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="archived" <?= old('status', $event['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
                    </select>
                </div>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="isFeatured"
                           <?= old('is_featured', $event['is_featured'] ?? 0) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="isFeatured">Tampilkan sebagai Event Unggulan</label>
                </div>

                <div class="border rounded-4 p-3 bg-light mb-4">
                    <label class="form-label small fw-bold mb-2"><i class="bi bi-person-check text-primary me-1"></i>Tugaskan Petugas Check-in (Ticket Officer)</label>
                    <?php if (empty($officers)): ?>
                        <div class="small text-muted">Belum ada akun Ticket Officer.</div>
                    <?php else: ?>
                        <?php foreach ($officers as $off): ?>
                            <div class="form-check small mb-1">
                                <input class="form-check-input" type="checkbox" name="officer_ids[]" value="<?= $off['id'] ?>" id="off_<?= $off['id'] ?>"
                                       <?= in_array((int) $off['id'], $assignedOfficerIds, true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="off_<?= $off['id'] ?>">
                                    <?= esc($off['name']) ?> <span class="text-muted">(<?= esc($off['email']) ?>)</span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-tkt-primary w-100 py-2">
                    <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Buat Acara' ?>
                </button>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
