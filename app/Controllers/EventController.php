<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\ActivityLogService;
use App\Services\BookingService;

class EventController extends BaseController
{
    /**
     * Public Event Catalog with search, category filter, and sort (PRD FR-016, FR-017)
     */
    public function index()
    {
        (new BookingService())->expireOverdueBookings();

        $search     = trim((string) $this->request->getGet('q'));
        $categoryId = $this->request->getGet('category') ? (int) $this->request->getGet('category') : null;
        $sort       = (string) ($this->request->getGet('sort') ?: 'upcoming');

        $eventModel    = new EventModel();
        $categoryModel = new EventCategoryModel();

        return view('events/index', [
            'title'            => 'Jelajah Acara — TIKETIN',
            'events'           => $eventModel->getPublishedEvents($search ?: null, $categoryId, $sort),
            'categories'       => $categoryModel->getWithEventCount(),
            'search'           => $search,
            'selectedCategory' => $categoryId,
            'sort'             => $sort,
        ]);
    }

    /**
     * Public Event Detail & Ticket Selection (PRD FR-026..FR-029)
     */
    public function show(string $slug)
    {
        (new BookingService())->expireOverdueBookings();

        $eventModel = new EventModel();
        $event      = $eventModel->findBySlugWithDetails($slug);

        if (! $event || ($event['status'] !== 'published' && ! in_array($this->currentRole(), ['super_admin', 'event_organizer'], true))) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        $tickets  = (new TicketCategoryModel())->getByEvent((int) $event['id'], true);
        $adminFee = (float) app_setting('admin_fee', env('tiketin.adminFee', 5000));

        return view('events/show', [
            'title'    => $event['event_name'] . ' — TIKETIN',
            'event'    => $event,
            'tickets'  => $tickets,
            'adminFee' => $adminFee,
        ]);
    }

    /**
     * Admin/Organizer Events Management Table (PRD FR-008..FR-015)
     */
    public function adminIndex()
    {
        $organizerId = $this->organizerScopeId();
        $events      = (new EventModel())->getManagedEvents($organizerId);
        $categories  = (new EventCategoryModel())->findAll();
        $organizers  = (new UserModel())->getAllWithRoles('event_organizer');
        $officers    = (new UserModel())->getAllWithRoles('ticket_officer');

        return view('admin/events/index', [
            'title'      => 'Kelola Acara — TIKETIN',
            'events'     => $events,
            'categories' => $categories,
            'organizers' => $organizers,
            'officers'   => $officers,
        ]);
    }

    public function create()
    {
        return view('admin/events/form', [
            'title'      => 'Tambah Acara Baru — TIKETIN',
            'event'      => null,
            'categories' => (new EventCategoryModel())->findAll(),
            'organizers' => (new UserModel())->getAllWithRoles('event_organizer'),
            'officers'   => (new UserModel())->getAllWithRoles('ticket_officer'),
            'assignedOfficerIds' => [],
        ]);
    }

    public function store()
    {
        $rules = [
            'event_name'  => 'required|min_length[3]|max_length[200]',
            'category_id' => 'required|integer',
            'event_date'  => 'required|valid_date',
            'start_time'  => 'required',
            'end_time'    => 'required',
            'venue'       => 'required|max_length[180]',
            'status'      => 'required|in_list[draft,published,archived]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $posterPath = $this->handlePosterUpload();
        if ($posterPath === false) {
            return redirect()->back()->withInput();
        }

        $name = trim((string) $this->request->getPost('event_name'));
        $slug = url_title($name, '-', true) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        $organizerId = $this->isSuperAdmin() && $this->request->getPost('organizer_id')
            ? (int) $this->request->getPost('organizer_id')
            : $this->currentUserId();

        $eventModel = new EventModel();
        $eventId = $eventModel->insert([
            'organizer_id' => $organizerId,
            'category_id'  => (int) $this->request->getPost('category_id'),
            'event_name'   => $name,
            'slug'         => $slug,
            'description'  => trim((string) $this->request->getPost('description')),
            'poster'       => $posterPath,
            'event_date'   => $this->request->getPost('event_date'),
            'start_time'   => $this->request->getPost('start_time'),
            'end_time'     => $this->request->getPost('end_time'),
            'venue'        => trim((string) $this->request->getPost('venue')),
            'address'      => trim((string) $this->request->getPost('address')),
            'is_featured'  => $this->request->getPost('is_featured') ? 1 : 0,
            'status'       => $this->request->getPost('status'),
        ]);

        $this->syncOfficers((int) $eventId, (array) $this->request->getPost('officer_ids'));

        ActivityLogService::log($this->currentUserId(), 'event.create', "Menambahkan acara baru: {$name}");

        return redirect()->to('/admin/events')->with('success', 'Acara berhasil ditambahkan! Anda dapat menambahkan kategori tiket untuk acara ini.');
    }

    public function edit(int $id)
    {
        $event = $this->findAuthorizedEvent($id);
        $assigned = (new EventOfficerModel())->where('event_id', $id)->findAll();
        $assignedIds = array_map(static fn($r) => (int) $r['officer_id'], $assigned);

        return view('admin/events/form', [
            'title'              => 'Edit Acara — TIKETIN',
            'event'              => $event,
            'categories'         => (new EventCategoryModel())->findAll(),
            'organizers'         => (new UserModel())->getAllWithRoles('event_organizer'),
            'officers'           => (new UserModel())->getAllWithRoles('ticket_officer'),
            'assignedOfficerIds' => $assignedIds,
        ]);
    }

    public function update(int $id)
    {
        $event = $this->findAuthorizedEvent($id);

        $rules = [
            'event_name'  => 'required|min_length[3]|max_length[200]',
            'category_id' => 'required|integer',
            'event_date'  => 'required|valid_date',
            'start_time'  => 'required',
            'end_time'    => 'required',
            'venue'       => 'required|max_length[180]',
            'status'      => 'required|in_list[draft,published,archived]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $posterPath = $this->handlePosterUpload();
        if ($posterPath === false) {
            return redirect()->back()->withInput();
        }

        $data = [
            'category_id' => (int) $this->request->getPost('category_id'),
            'event_name'  => trim((string) $this->request->getPost('event_name')),
            'description' => trim((string) $this->request->getPost('description')),
            'event_date'  => $this->request->getPost('event_date'),
            'start_time'  => $this->request->getPost('start_time'),
            'end_time'    => $this->request->getPost('end_time'),
            'venue'       => trim((string) $this->request->getPost('venue')),
            'address'     => trim((string) $this->request->getPost('address')),
            'is_featured' => $this->request->getPost('is_featured') ? 1 : 0,
            'status'      => $this->request->getPost('status'),
        ];

        if ($this->isSuperAdmin() && $this->request->getPost('organizer_id')) {
            $data['organizer_id'] = (int) $this->request->getPost('organizer_id');
        }
        if ($posterPath !== null) {
            $data['poster'] = $posterPath;
        }

        (new EventModel())->update($id, $data);
        $this->syncOfficers($id, (array) $this->request->getPost('officer_ids'));

        ActivityLogService::log($this->currentUserId(), 'event.update', "Memperbarui acara #{$id}: {$data['event_name']}");

        return redirect()->to('/admin/events')->with('success', 'Data acara berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $event = $this->findAuthorizedEvent($id);
        (new EventModel())->delete($id); // Soft delete preserves transaction history (PRD 8.3)

        ActivityLogService::log($this->currentUserId(), 'event.delete', "Mengarsipkan/menghapus acara #{$id}: {$event['event_name']}");

        return redirect()->to('/admin/events')->with('success', 'Acara berhasil dihapus (soft delete).');
    }

    protected function findAuthorizedEvent(int $id): array
    {
        $event = (new EventModel())->find($id);
        if (! $event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }
        if ($this->isOrganizer() && (int) $event['organizer_id'] !== $this->currentUserId()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Anda tidak berhak mengelola acara ini.');
        }
        return $event;
    }

    /**
     * Validate MIME type & save uploaded poster with random filename (PRD Section 7.3)
     *
     * @return string|null|false
     */
    protected function handlePosterUpload()
    {
        $file = $this->request->getFile('poster');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (! $file->isValid()) {
            session()->setFlashdata('error', 'Upload poster gagal: ' . $file->getErrorString());
            return false;
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (! in_array($file->getMimeType(), $allowedMimes, true)) {
            session()->setFlashdata('error', 'Format poster harus JPG, PNG, atau WEBP.');
            return false;
        }
        if ($file->getSizeByUnit('mb') > 4) {
            session()->setFlashdata('error', 'Ukuran poster maksimal 4 MB.');
            return false;
        }

        $targetDir = FCPATH . 'uploads/posters';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        $randomName = $file->getRandomName();
        $file->move($targetDir, $randomName);

        return 'uploads/posters/' . $randomName;
    }

    protected function syncOfficers(int $eventId, array $officerIds): void
    {
        $model = new EventOfficerModel();
        $model->where('event_id', $eventId)->delete();
        $now = date('Y-m-d H:i:s');
        foreach ($officerIds as $oid) {
            $oid = (int) $oid;
            if ($oid > 0) {
                $model->insert([
                    'event_id'    => $eventId,
                    'officer_id'  => $oid,
                    'assigned_at' => $now,
                ]);
            }
        }
    }
}
