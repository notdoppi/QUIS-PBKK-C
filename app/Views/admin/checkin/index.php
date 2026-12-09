<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<!-- Attendance Recap Strip -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="small text-muted">Total E-Ticket Diterbitkan</div>
            <div class="fs-3 fw-bold text-dark mt-1" id="recapTotal"><?= $recap['total_issued'] ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="small text-muted">Sudah Check-in (Used)</div>
            <div class="fs-3 fw-bold text-success mt-1" id="recapUsed"><?= $recap['checked_in'] ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="small text-muted">Belum Check-in (Valid)</div>
            <div class="fs-3 fw-bold text-primary mt-1" id="recapRemaining"><?= $recap['remaining'] ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left: Scanner & Manual Validation -->
    <div class="col-lg-5">
        <div class="tkt-card p-4">
            <h5 class="fw-bold mb-1"><i class="bi bi-qr-code-scan text-primary me-2"></i>Pemindai & Validasi QR Code</h5>
            <p class="small text-muted mb-3">Pilih acara (opsional), pindai QR Code dengan kamera, atau masukkan kode tiket / token QR secara manual.</p>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Filter Acara Aktif</label>
                <select id="scannerEventId" class="form-select">
                    <option value="">-- Semua Acara yang Ditugaskan --</option>
                    <?php foreach ($events as $ev): ?>
                        <option value="<?= $ev['id'] ?>" <?= (int) $selectedEventId === (int) $ev['id'] ? 'selected' : '' ?>>
                            <?= esc($ev['event_name']) ?> (<?= indo_date($ev['event_date']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Live Camera QR Reader Container -->
            <div class="border rounded-4 p-3 bg-light text-center mb-3">
                <div id="qrReader" style="width:100%;"></div>
                <div class="d-flex justify-content-center gap-2 mt-2">
                    <button type="button" id="startCamBtn" class="btn btn-sm btn-tkt-primary">
                        <i class="bi bi-camera-video me-1"></i>Aktifkan Kamera QR
                    </button>
                    <button type="button" id="stopCamBtn" class="btn btn-sm btn-outline-secondary d-none">
                        <i class="bi bi-stop-circle me-1"></i>Matikan Kamera
                    </button>
                </div>
            </div>

            <!-- Manual Code Input -->
            <form id="manualCheckinForm" class="mb-3">
                <label class="form-label small fw-semibold">Input Manual Kode Tiket / QR Token</label>
                <div class="input-group">
                    <input type="text" id="qrCodeInput" class="form-control" placeholder="Contoh: ETK-SW26-0001 atau qr_..." autocomplete="off" required>
                    <button type="submit" class="btn btn-tkt-accent px-3">
                        <i class="bi bi-check2-circle me-1"></i>Validasi
                    </button>
                </div>
                <div class="form-text">Contoh tiket valid dari seed data: <code>ETK-SW26-0001</code> (Valid) atau <code>ETK-SW26-0002</code> (Sudah Used).</div>
            </form>

            <!-- Instant Validation Result Panel -->
            <div id="scanResultBox" class="d-none rounded-4 p-3 border"></div>
        </div>
    </div>

    <!-- Right: Live Check-in History -->
    <div class="col-lg-7">
        <div class="tkt-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Riwayat Check-in Terbaru</h5>
                <button class="btn btn-sm btn-light border rounded-3" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise me-1"></i>Segarkan
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0" id="checkinHistoryTable">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Kode Tiket</th>
                            <th>Peserta & Acara</th>
                            <th>Petugas</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="text-nowrap"><?= indo_date($h['checkin_time'], true) ?></td>
                                <td><code class="fw-bold text-primary"><?= esc($h['ticket_code']) ?></code></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($h['attendee_name']) ?></div>
                                    <div class="text-muted" style="font-size:.73rem;"><?= esc($h['event_name']) ?> &middot; <?= esc($h['ticket_name_snap']) ?></div>
                                </td>
                                <td><?= esc($h['officer_name']) ?></td>
                                <td>
                                    <?= status_badge($h['status']) ?>
                                    <?php if (! empty($h['notes'])): ?>
                                        <div class="text-muted" style="font-size:.7rem;"><?= esc($h['notes']) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($history)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat check-in.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
let csrfName = '<?= csrf_token() ?>';
let csrfHash = '<?= csrf_hash() ?>';
let html5QrCode = null;
let lastScanned = '';
let lastScanTime = 0;

function showResult(data) {
    const box = document.getElementById('scanResultBox');
    box.classList.remove('d-none', 'alert-success', 'alert-danger', 'bg-success-subtle', 'bg-danger-subtle', 'border-success', 'border-danger');
    if (data.valid) {
        box.classList.add('bg-success-subtle', 'border-success', 'text-success-emphasis');
        const t = data.ticket || {};
        box.innerHTML = `
            <div class="d-flex align-items-center gap-2 fw-bold fs-6 mb-2">
                <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                <span>${data.message}</span>
            </div>
            <div class="small bg-white rounded-3 p-2 text-dark border">
                <div><strong>Kode Tiket:</strong> ${t.ticket_code || '-'}</div>
                <div><strong>Peserta:</strong> ${t.attendee_name || '-'} (${t.attendee_email || '-'})</div>
                <div><strong>Acara:</strong> ${t.event_name || '-'}</div>
                <div><strong>Kategori:</strong> ${t.ticket_name_snap || '-'}</div>
                <div><strong>Waktu Check-in:</strong> ${data.checkin_time || '-'}</div>
            </div>
        `;
        // Increment counters optimistically
        const usedEl = document.getElementById('recapUsed');
        const remEl = document.getElementById('recapRemaining');
        usedEl.textContent = parseInt(usedEl.textContent || '0', 10) + 1;
        remEl.textContent = Math.max(0, parseInt(remEl.textContent || '0', 10) - 1);
    } else {
        box.classList.add('bg-danger-subtle', 'border-danger', 'text-danger-emphasis');
        const t = data.ticket;
        box.innerHTML = `
            <div class="d-flex align-items-center gap-2 fw-bold fs-6 mb-1">
                <i class="bi bi-x-octagon-fill fs-4 text-danger"></i>
                <span>${data.message}</span>
            </div>
            ${t ? `<div class="small mt-2 bg-white rounded-3 p-2 text-dark border"><strong>Tiket:</strong> ${t.ticket_code} &middot; ${t.attendee_name} (${t.event_name})</div>` : ''}
        `;
    }
}

async function submitVerification(code) {
    const eventId = document.getElementById('scannerEventId').value;
    const formData = new FormData();
    formData.append(csrfName, csrfHash);
    formData.append('code', code);
    if (eventId) formData.append('event_id', eventId);

    try {
        const res = await fetch('<?= site_url('admin/checkin/verify') ?>', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: formData
        });
        const data = await res.json();
        if (data.csrf_hash) csrfHash = data.csrf_hash;
        showResult(data);
    } catch (err) {
        showResult({ valid: false, message: 'Gagal terhubung ke server validasi.' });
    }
}

document.getElementById('manualCheckinForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const inp = document.getElementById('qrCodeInput');
    if (inp.value.trim()) {
        submitVerification(inp.value.trim());
    }
});

document.getElementById('startCamBtn').addEventListener('click', function() {
    html5QrCode = new Html5Qrcode("qrReader");
    html5QrCode.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: { width: 220, height: 220 } },
        (decodedText) => {
            const now = Date.now();
            if (decodedText === lastScanned && now - lastScanTime < 3000) return;
            lastScanned = decodedText;
            lastScanTime = now;
            document.getElementById('qrCodeInput').value = decodedText;
            submitVerification(decodedText);
        }
    ).then(() => {
        document.getElementById('startCamBtn').classList.add('d-none');
        document.getElementById('stopCamBtn').classList.remove('d-none');
    }).catch(err => {
        showResult({ valid: false, message: 'Kamera tidak dapat diakses di perangkat ini. Gunakan input manual kode tiket/QR.' });
    });
});

document.getElementById('stopCamBtn').addEventListener('click', function() {
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            document.getElementById('stopCamBtn').classList.add('d-none');
            document.getElementById('startCamBtn').classList.remove('d-none');
        });
    }
});
</script>
<?= $this->endSection() ?>
