<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Services\ActivityLogService;

class TicketController extends BaseController
{
    public function index()
    {
        $organizerId = $this->organizerScopeId();
        $eventId     = $this->request->getGet('event_id') ? (int) $this->request->getGet('event_id') : null;

        $tickets = (new TicketCategoryModel())->getManagedTickets($organizerId, $eventId);
        $events  = (new EventModel())->getManagedEvents($organizerId);

        return view('admin/tickets/index', [
            'title'           => 'Kategori Tiket & Kuota — TIKETIN',
            'tickets'         => $tickets,
            'events'          => $events,
            'selectedEventId' => $eventId,
        ]);
    }

    public function store()
    {
        $rules = [
            'event_id'      => 'required|integer',
            'ticket_name'   => 'required|min_length[2]|max_length[120]',
            'price'         => 'required|numeric|greater_than_equal_to[0]',
            'quota'         => 'required|integer|greater_than[0]',
            'max_per_order' => 'required|integer|greater_than[0]|less_than_equal_to[20]',
            'status'        => 'required|in_list[active,inactive]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $eventId = (int) $this->request->getPost('event_id');
        $event   = (new EventModel())->find($eventId);
        if (! $event || ($this->isOrganizer() && (int) $event['organizer_id'] !== $this->currentUserId())) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses ke acara tersebut.');
        }

        $saleStart = $this->request->getPost('sale_start') ? str_replace('T', ' ', (string) $this->request->getPost('sale_start')) : null;
        $saleEnd   = $this->request->getPost('sale_end') ? str_replace('T', ' ', (string) $this->request->getPost('sale_end')) : null;

        (new TicketCategoryModel())->insert([
            'event_id'      => $eventId,
            'ticket_name'   => trim((string) $this->request->getPost('ticket_name')),
            'description'   => trim((string) $this->request->getPost('description')),
            'price'         => (float) $this->request->getPost('price'),
            'quota'         => (int) $this->request->getPost('quota'),
            'reserved_qty'  => 0,
            'sold_qty'      => 0,
            'max_per_order' => (int) $this->request->getPost('max_per_order'),
            'sale_start'    => $saleStart,
            'sale_end'      => $saleEnd,
            'status'        => $this->request->getPost('status'),
        ]);

        ActivityLogService::log($this->currentUserId(), 'ticket_category.create', "Menambahkan kategori tiket '{$this->request->getPost('ticket_name')}' pada {$event['event_name']}");

        return redirect()->to('/admin/tickets?event_id=' . $eventId)->with('success', 'Kategori tiket berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $ticketModel = new TicketCategoryModel();
        $ticket      = $ticketModel->find($id);
        if (! $ticket) {
            return redirect()->back()->with('error', 'Kategori tiket tidak ditemukan.');
        }

        $event = (new EventModel())->find($ticket['event_id']);
        if ($this->isOrganizer() && (int) $event['organizer_id'] !== $this->currentUserId()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk mengubah tiket ini.');
        }

        $newQuota = (int) $this->request->getPost('quota');
        $minQuota = (int) $ticket['sold_qty'] + (int) $ticket['reserved_qty'];
        if ($newQuota < $minQuota) {
            return redirect()->back()->with('error', "Kuota tidak boleh kurang dari jumlah tiket terjual + reserved ({$minQuota}).");
        }

        $saleStart = $this->request->getPost('sale_start') ? str_replace('T', ' ', (string) $this->request->getPost('sale_start')) : null;
        $saleEnd   = $this->request->getPost('sale_end') ? str_replace('T', ' ', (string) $this->request->getPost('sale_end')) : null;

        $ticketModel->update($id, [
            'ticket_name'   => trim((string) $this->request->getPost('ticket_name')),
            'description'   => trim((string) $this->request->getPost('description')),
            'price'         => (float) $this->request->getPost('price'),
            'quota'         => $newQuota,
            'max_per_order' => max(1, (int) $this->request->getPost('max_per_order')),
            'sale_start'    => $saleStart,
            'sale_end'      => $saleEnd,
            'status'        => $this->request->getPost('status'),
        ]);

        ActivityLogService::log($this->currentUserId(), 'ticket_category.update', "Memperbarui kategori tiket #{$id}");

        return redirect()->back()->with('success', 'Kategori tiket berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $ticketModel = new TicketCategoryModel();
        $ticket      = $ticketModel->find($id);
        if (! $ticket) {
            return redirect()->back()->with('error', 'Kategori tiket tidak ditemukan.');
        }

        $event = (new EventModel())->find($ticket['event_id']);
        if ($this->isOrganizer() && (int) $event['organizer_id'] !== $this->currentUserId()) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        $ticketModel->delete($id);
        ActivityLogService::log($this->currentUserId(), 'ticket_category.delete', "Menghapus kategori tiket #{$id}");

        return redirect()->back()->with('success', 'Kategori tiket berhasil dihapus.');
    }
}
